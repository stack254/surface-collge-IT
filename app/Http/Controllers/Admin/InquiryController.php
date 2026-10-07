<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Inquiry;
use App\Models\Intake;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(Inquiry::STATUSES)], 'q' => 'nullable|string|max:100', 'assigned' => 'nullable|in:mine']);
        $q = Inquiry::with(['course', 'assignee']);
        if (! empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }
        if (! empty($filters['q'])) {
            $q->where(function ($q) use ($filters): void {
                $q->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%');
            });
        }
        if (($filters['assigned'] ?? null) === 'mine') {
            $q->where('assigned_to', $request->user()->id);
        }

        return view('admin.inquiries.index', ['inquiries' => $q->latest('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function show(Inquiry $inquiry): View
    {
        return view('admin.inquiries.show', ['inquiry' => $inquiry->load(['course', 'assignee', 'notes.author', 'application']), 'staff' => User::where('is_active', true)->whereIn('role', ['owner', 'admissions'])->orderBy('name')->get(), 'intakes' => Intake::where('course_id', $inquiry->course_id)->where('status', 'open')->orderBy('starts_on')->get()]);
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Inquiry::STATUSES)], 'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)->whereIn('role', ['owner', 'admissions'])], 'follow_up_on' => 'nullable|date', 'note' => 'nullable|string|max:4000']);
        DB::transaction(function () use ($request, $inquiry, $data): void {
            $inquiry->status = $data['status'];
            $inquiry->assigned_to = $data['assigned_to'] ?? null;
            $inquiry->follow_up_on = $data['follow_up_on'] ?? null;
            $inquiry->save();
            if (! empty($data['note'])) {
                $inquiry->notes()->create(['body' => $data['note'], 'user_id' => $request->user()->id]);
            }
            AdminActivity::record($request->user(), $inquiry, 'Updated inquiry');
        });

        return back()->with('success', 'Inquiry updated.');
    }
}
