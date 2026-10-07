<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\ResolveAdmissionsSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveIntakeRequest;
use App\Models\AdminActivity;
use App\Models\Campaign;
use App\Models\Course;
use App\Models\Intake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IntakeController extends Controller
{
    public function index(): View
    {
        return view('admin.intakes.index', ['intakes' => Intake::with('course')->withCount(['applications as enrolled_count' => fn ($q) => $q->where('status', 'accepted')])->orderByDesc('starts_on')->paginate(15)]);
    }

    public function create(ResolveAdmissionsSettings $settings): View
    {
        return view('admin.intakes.form', ['admissionsSettings' => $settings->defaults(), 'intake' => new Intake, 'courses' => Course::orderBy('title')->get()]);
    }

    public function edit(Intake $intake, ResolveAdmissionsSettings $settings): View
    {
        return view('admin.intakes.form', ['admissionsSettings' => array_replace($settings->defaults(), $intake->admissions_policy ?? []), 'intake' => $intake, 'courses' => Course::orderBy('title')->get()]);
    }

    public function store(SaveIntakeRequest $request): RedirectResponse
    {
        return $this->save($request, new Intake);
    }

    public function update(SaveIntakeRequest $request, Intake $intake): RedirectResponse
    {
        return $this->save($request, $intake);
    }

    private function save(SaveIntakeRequest $request, Intake $intake): RedirectResponse
    {
        DB::transaction(function () use ($request, $intake): void {
            if ($intake->exists) {
                $intake = Intake::whereKey($intake->id)->lockForUpdate()->firstOrFail();
                if (($intake->applications()->exists() || Campaign::where('intake_id', $intake->id)->exists()) && (int) $request->input('course_id') !== $intake->course_id) {
                    throw ValidationException::withMessages(['course_id' => 'An intake linked to applications or campaigns cannot be moved to another course.']);
                }
                if ($request->integer('capacity') < $intake->applications()->where('status', 'accepted')->count()) {
                    throw ValidationException::withMessages(['capacity' => 'Capacity cannot be lower than the number of accepted students.']);
                }
            }
            $intake->fill($request->safe()->except(['override_admissions', 'policy']));
            $policy = $request->validated('policy');
            if ($request->boolean('override_admissions')) {
                $policy['required_documents'] = array_values($policy['required_documents'] ?? []);
                $policy['applications_enabled'] = $request->boolean('policy.applications_enabled');
                $policy['require_approved_documents'] = $request->boolean('policy.require_approved_documents');
            } else {
                $policy = null;
            }
            $intake->admissions_policy = $policy;
            $intake->save();
            AdminActivity::record($request->user(), $intake, 'Saved intake');
        });

        return redirect()->route('admin.intakes.index')->with('success', 'Intake saved.');
    }
}
