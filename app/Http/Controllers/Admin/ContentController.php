<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Course;
use App\Models\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function edit(): View
    {
        return view('admin.content', ['content' => array_replace(['contact_email' => config('college.contact_email'), 'contact_phone' => config('college.contact_phone')], SiteContent::where('key', 'website')->first()?->payload ?? []), 'courses' => Course::orderBy('title')->get()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['story_one_title' => 'nullable|string|max:160', 'story_one_intro' => 'nullable|string|max:1000', 'story_one_body' => 'nullable|string|max:1000', 'story_one_project' => 'nullable|string|max:160', 'story_one_project_body' => 'nullable|string|max:1000', 'story_two_title' => 'nullable|string|max:160', 'story_two_intro' => 'nullable|string|max:1000', 'story_two_body' => 'nullable|string|max:1000', 'story_two_project' => 'nullable|string|max:160', 'story_two_project_body' => 'nullable|string|max:1000', 'homepage_heading' => 'nullable|string|max:160', 'homepage_intro' => 'nullable|string|max:600', 'about_intro' => 'nullable|string|max:800', 'contact_email' => 'nullable|email|max:254', 'contact_phone' => 'nullable|string|max:30', 'contact_address' => 'nullable|string|max:300', 'hero_image' => ['nullable', Rule::in(['students-collaborating.webp', 'practical-workspace.webp', 'business-idea.webp', 'first-website.webp'])], 'featured_courses' => 'nullable|array|max:3', 'featured_courses.*' => 'integer|distinct|exists:courses,id', 'testimonials' => 'nullable|array|max:3', 'testimonials.*.name' => 'nullable|required_with:testimonials.*.quote|string|max:120', 'testimonials.*.course' => 'nullable|string|max:160', 'testimonials.*.quote' => 'nullable|required_with:testimonials.*.name|string|max:1000', 'testimonials.*.rating' => 'nullable|integer|between:1,5', 'testimonials.*.verified' => 'nullable|required_with:testimonials.*.quote|accepted', 'faqs' => 'nullable|array|max:20', 'faqs.*.question' => 'required|string|max:200', 'faqs.*.answer' => 'required|string|max:2000']);
        $data['testimonials'] = array_values(array_filter($data['testimonials'] ?? [], fn (array $testimonial): bool => ! empty($testimonial['quote'])));
        DB::transaction(function () use ($request, $data): void {
            $content = SiteContent::updateOrCreate(['key' => 'website'], ['payload' => $data]);
            AdminActivity::record($request->user(), $content, 'Updated website content');
        });

        return back()->with('success', 'Website content saved.');
    }
}
