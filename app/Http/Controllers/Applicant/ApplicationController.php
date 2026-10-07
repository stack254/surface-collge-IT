<?php

namespace App\Http\Controllers\Applicant;

use App\Actions\Admissions\ResolveAdmissionsSettings;
use App\Actions\Admissions\SendApplicationMessage;
use App\Actions\Admissions\StoreApplicationDocument;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitApplicationRequest;
use App\Models\CollegeApplication;
use App\Models\Intake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ApplicationController extends Controller
{
    public function create(Request $request, ResolveAdmissionsSettings $settings): View
    {
        $intakes = Intake::visibleToApplicants()->with('course')->whereHas('course', fn ($query) => $query->published())->where('status', 'open')->whereDate('starts_on', '>=', today())->whereDate('deadline_on', '>=', today())->orderBy('starts_on')->get();

        $defaults = $settings->defaults();
        $intakes = $intakes->filter(fn (Intake $intake): bool => $settings->handle($intake, $defaults)['applications_enabled']);
        $selectedId = $request->old('intake_id', $request->query('intake'));
        $selected = $selectedId ? $intakes->firstWhere('id', (int) $selectedId) : $intakes->first(fn (Intake $intake): bool => $intake->course->slug === $request->query('course'));
        $policy = $selected ? $settings->handle($selected, $defaults) : $defaults;

        return view('applications.create', ['intakes' => $intakes, 'selected' => $selected, 'admissionsPolicy' => $policy, 'policyFingerprint' => $settings->fingerprint($policy)]);
    }

    public function store(SubmitApplicationRequest $request, StoreApplicationDocument $storeDocument, SendApplicationMessage $sendMessage, ResolveAdmissionsSettings $settings): RedirectResponse
    {
        $paths = [];
        try {
            $application = DB::transaction(function () use ($request, $storeDocument, $sendMessage, $settings, &$paths): CollegeApplication {
                $intake = Intake::visibleToApplicants()->with('course')->whereKey($request->integer('intake_id'))->lockForUpdate()->firstOrFail();
                $policy = $settings->handle($intake);
                if (! $policy['applications_enabled']) {
                    throw ValidationException::withMessages(['intake_id' => 'New applications are paused for this intake.']);
                }
                if (! hash_equals($settings->fingerprint($policy), $request->validated('policy_fingerprint'))) {
                    throw ValidationException::withMessages(['intake_id' => 'Admissions requirements have changed. Reload the application page before submitting.']);
                }
                if (! $intake->course->is_published || $intake->status !== 'open' || $intake->starts_on->lt(today()) || $intake->deadline_on->lt(today())) {
                    throw ValidationException::withMessages(['intake_id' => 'Applications for this intake are no longer open.']);
                }
                if (CollegeApplication::where('intake_id', $intake->id)->where('email', $request->validated('email'))->whereNotIn('status', ['declined', 'withdrawn'])->exists()) {
                    throw ValidationException::withMessages(['email' => 'An application already exists for this intake. Use the applicant portal to follow its progress.']);
                }
                $application = new CollegeApplication($request->safe()->only(['intake_id', 'name', 'email', 'phone', 'education', 'statement']));
                $application->applicant_id = Auth::guard('applicant')->id();
                $application->source = 'online';
                $application->consented_at = now();
                $application->admissions_snapshot = $policy;
                $application->save();
                foreach ($policy['required_documents'] as $index => $requirement) {
                    $document = $application->documents()->create([...$requirement, 'is_required' => true]);
                    if ($request->hasFile('required_uploads.'.$index)) {
                        $storeDocument->handle($document, $request->file('required_uploads.'.$index));
                        $paths[] = $document->path;
                    }
                }
                foreach ($request->file('documents', []) as $index => $file) {
                    $document = $application->documents()->create(['label' => 'Supporting document '.($index + 1)]);
                    $storeDocument->handle($document, $file);
                    $paths[] = $document->path;
                }
                $sendMessage->handle($application, 'Application received — '.$application->reference, 'Thank you for applying to '.$intake->course->title.'. Your reference is '.$application->reference.'. Admissions will review your details and contact you if anything else is needed. This application does not reserve a seat or require a payment.', 'confirmation');

                return $application;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        return redirect()->route('applications.create')->with('application_reference', $application->reference);
    }

    public function index(Request $request): View
    {
        return view('applicant.dashboard', ['applications' => $request->user('applicant')->applications()->with(['intake.course', 'enrollment'])->latest('id')->get()]);
    }

    public function show(Request $request, CollegeApplication $application): View
    {
        $this->authorizeApplicant($request, $application);

        return view('applicant.application', ['application' => $application->load(['intake.course', 'documents', 'messages', 'enrollment.payments', 'enrollment.discounts', 'enrollment.refunds.payment'])]);
    }

    public function accept(Request $request, CollegeApplication $application, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $this->authorizeApplicant($request, $application);
        $request->validate(['consent' => 'accepted', 'offer_version' => 'required|string|size:64']);
        DB::transaction(function () use ($application, $sendMessage, $request): void {
            $intake = Intake::whereKey($application->intake_id)->lockForUpdate()->firstOrFail();
            $application = CollegeApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== 'offered' || $intake->status !== 'open' || $intake->starts_on->lt(today()) || $intake->applications()->where('status', 'accepted')->count() >= $intake->capacity) {
                throw ValidationException::withMessages(['consent' => 'This offer cannot be accepted right now. Please contact admissions.']);
            }
            if ($application->offer_expires_at?->isPast()) {
                throw ValidationException::withMessages(['consent' => 'This offer has expired. Please contact admissions.']);
            }
            if (($application->admissions_snapshot['require_approved_documents'] ?? false) && $application->hasOutstandingRequiredDocuments()) {
                throw ValidationException::withMessages(['consent' => 'Required documents still need approval. Please contact admissions.']);
            }
            if (! hash_equals($application->offerFingerprint(), $request->input('offer_version'))) {
                throw ValidationException::withMessages(['consent' => 'Your offer has been updated. Reload this page and review the new terms before accepting.']);
            }
            $application->status = 'accepted';
            $application->offer_accepted_at = now();
            $application->save();
            $sendMessage->handle($application, 'Offer accepted — '.$application->reference, 'Your acceptance has been received. Admissions will confirm enrollment and explain the fee arrangements. You can follow progress in your applicant portal.', 'acceptance');
        });

        return back()->with('success', 'Offer accepted. Admissions will confirm your enrollment next.');
    }

    private function authorizeApplicant(Request $request, CollegeApplication $application): void
    {
        abort_unless($application->applicant_id === $request->user('applicant')->id, 404);
    }
}
