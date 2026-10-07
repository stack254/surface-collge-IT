<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCourseRequest;
use App\Models\AdminActivity;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:published,draft']);
        $query = Course::query();
        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }
        if (! empty($filters['status'])) {
            $query->where('is_published', $filters['status'] === 'published');
        }

        return view('admin.courses.index', ['courses' => $query->orderBy('title')->paginate(15)->withQueryString(), 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.courses.form', ['course' => new Course]);
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.form', compact('course'));
    }

    public function store(SaveCourseRequest $request): RedirectResponse
    {
        return $this->save($request, new Course);
    }

    public function update(SaveCourseRequest $request, Course $course): RedirectResponse
    {
        return $this->save($request, $course);
    }

    private function save(SaveCourseRequest $request, Course $course): RedirectResponse
    {
        $data = $request->safe()->except(['image']);
        $data['is_published'] = $request->boolean('is_published');
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('courses', 'public');
        }
        DB::transaction(function () use ($request, $course, $data): void {
            $course->fill($data)->save();
            AdminActivity::record($request->user(), $course, 'Saved course');
        });

        return redirect()->route('admin.courses.edit', $course)->with('success', 'Course saved.');
    }

    public function preview(Course $course): View
    {
        return view('courses.show', ['course' => $course, 'relatedCourses' => collect(), 'intakes' => $course->intakes()->where('status', 'open')->withCount(['applications as enrolled_count' => fn ($q) => $q->where('status', 'accepted')])->get(), 'staffPreview' => true]);
    }
}
