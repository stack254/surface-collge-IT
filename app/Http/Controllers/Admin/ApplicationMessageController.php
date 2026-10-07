<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\SendApplicationMessage;
use App\Http\Controllers\Controller;
use App\Jobs\DeliverApplicationMessage;
use App\Models\AdminActivity;
use App\Models\ApplicationMessage;
use App\Models\CollegeApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicationMessageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(['queued', 'sent', 'failed'])]]);
        $query = ApplicationMessage::with('application');
        if (! empty($filters['status'])) {
            $query->where('delivery_status', $filters['status']);
        }

        return view('admin.messages', ['messages' => $query->latest('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function store(Request $request, CollegeApplication $application, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $data = $request->validate(['subject' => 'required|string|max:180', 'body' => 'required|string|max:6000']);
        DB::transaction(function () use ($application, $request, $data, $sendMessage): void {
            $sendMessage->handle($application, $data['subject'], $data['body'], 'message', $request->user());
            AdminActivity::record($request->user(), $application, 'Queued applicant message');
        });

        return back()->with('success', 'Message saved to the applicant portal and queued for email delivery.');
    }

    public function retry(Request $request, ApplicationMessage $message): RedirectResponse
    {
        DB::transaction(function () use ($request, $message): void {
            $message = ApplicationMessage::whereKey($message->id)->lockForUpdate()->firstOrFail();
            abort_unless($message->delivery_status === 'failed', 422);
            $message->delivery_status = 'queued';
            $message->save();
            DeliverApplicationMessage::dispatch($message->id)->afterCommit();
            AdminActivity::record($request->user(), $message->application, 'Retried applicant message');
        });

        return back()->with('success', 'Message queued again.');
    }
}
