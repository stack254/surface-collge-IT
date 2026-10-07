<?php

namespace App\Http\Controllers;

use App\Actions\Admissions\ResolveAdmissionsSettings;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'subject' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', 'in:title,fee,duration']]);
        $query = Course::published();
        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }
        if (! empty($filters['subject'])) {
            $query->where('subject', $filters['subject']);
        }

        return view('courses.index', [
            'courses' => $query->orderBy(match ($filters['sort'] ?? 'title') {
                'fee' => 'fee_kes',
                'duration' => 'duration_weeks',
                default => 'title',
            })->orderBy('id')->paginate(12)->withQueryString(),
            'subjects' => Course::published()->select('subject')->distinct()->orderBy('subject')->pluck('subject'),
            'filters' => $filters,
        ]);
    }

    public function show(Course $course, ResolveAdmissionsSettings $settings): View
    {
        abort_unless($course->is_published, 404);

        $defaults = $settings->defaults();
        $intakes = $course->intakes()->visibleToApplicants()->where('status', 'open')->whereDate('starts_on', '>=', today())->whereDate('deadline_on', '>=', today())->withCount(['applications as enrolled_count' => fn ($q) => $q->where('status', 'accepted')])->orderBy('starts_on')->get()->filter(fn ($intake) => $settings->handle($intake, $defaults)['applications_enabled']);

        return view('courses.show', [
            'course' => $course,
            'intakes' => $intakes,
            'relatedCourses' => Course::published()->where('id', '!=', $course->id)->orderBy('title')->limit(3)->get(),
        ]);
    }
}
