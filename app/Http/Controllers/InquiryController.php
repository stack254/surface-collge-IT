<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryRequest;
use App\Models\Course;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function create(Request $request): View
    {
        $data = $request->validate(['course' => ['nullable', 'string', 'max:255']]);

        return view('admissions', [
            'courses' => Course::published()->orderBy('title')->get(['id', 'title', 'slug']),
            'selectedCourse' => $data['course'] ?? null,
        ]);
    }

    public function store(StoreInquiryRequest $request): RedirectResponse
    {
        Inquiry::create([...$request->safe()->only(['course_id', 'name', 'email', 'phone', 'message']), 'consented_at' => now()]);

        return redirect()->route('admissions.create')->with('success', 'Your inquiry has been saved. This does not reserve a seat or confirm admission.');
    }
}
