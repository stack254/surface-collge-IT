<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\ResolveAdmissionsSettings;
use App\Actions\Admissions\SendApplicationMessage;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Applicant;
use App\Models\CollegeApplication;
use App\Models\Inquiry;
use App\Models\Intake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => ['nullable', Rule::in(array_keys(CollegeApplication::TRANSITIONS))], 'q' => 'nullable|string|max:120']);
        $q = CollegeApplication::with('intake.course');
        if (! empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $q->where(function ($query) use ($filters): void {
                $query->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%')->orWhere('reference', 'like', '%'.$filters['q'].'%');
            });
        }

        return view('admin.applications.index', ['applications' => $q->latest('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.applications.form', ['intakes' => Intake::with('course')->where('status', 'open')->orderBy('starts_on')->get()]);
    }

    public function store(Request $request, SendApplicationMessage $sendMessage, ResolveAdmissionsSettings $settings): RedirectResponse
    {
        $data = $request->validate(['intake_id' => ['required', 'integer', Rule::exists('intakes', 'id')->where('status', 'open')], 'inquiry_id' => ['nullable', 'integer', Rule::exists('inquiries', 'id'), Rule::unique('college_applications', 'inquiry_id')], 'name' => 'required_without:inquiry_id|nullable|string|max:120', 'email' => 'required_without:inquiry_id|nullable|email|max:254', 'phone' => 'nullable|string|max:30']);
        $application = DB::transaction(function () use ($request, $data, $sendMessage, $settings): CollegeApplication {
            $intake = Intake::whereKey($data['intake_id'])->lockForUpdate()->firstOrFail();
            if ($intake->status !== 'open') {
                throw ValidationException::withMessages(['intake_id' => 'This intake is no longer open.']);
            }
            if (! empty($data['inquiry_id'])) {
                $inquiry = Inquiry::whereKey($data['inquiry_id'])->lockForUpdate()->firstOrFail();
                if ($inquiry->course_id !== $intake->course_id) {
                    throw ValidationException::withMessages(['intake_id' => 'Choose an intake for the inquiry’s course.']);
                }
                if ($inquiry->application()->exists()) {
                    throw ValidationException::withMessages(['inquiry_id' => 'This inquiry already has an application.']);
                }
                $data['name'] = $inquiry->name;
                $data['email'] = $inquiry->email;
                $data['phone'] = $inquiry->phone;
            }
            $data['email'] = Str::lower(trim($data['email']));
            if (CollegeApplication::where('intake_id', $intake->id)->where('email', $data['email'])->whereNotIn('status', ['declined', 'withdrawn'])->exists()) {
                throw ValidationException::withMessages(['email' => 'An active application already exists for this email and intake.']);
            }
            $app = new CollegeApplication($data);
            $app->applicant_id = Applicant::where('email', $data['email'])->value('id');
            $app->admissions_snapshot = $settings->handle($intake);
            $app->save();
            foreach ($app->admissions_snapshot['required_documents'] as $requirement) {
                $app->documents()->create([...$requirement, 'is_required' => true]);
            }
            $sendMessage->handle($app, 'Application received — '.$app->reference, 'Admissions has created your application for '.$intake->course->title.'. Your reference is '.$app->reference.'. Sign in to your applicant portal using this email address to follow your application.', 'confirmation', $request->user());
            AdminActivity::record($request->user(), $app, 'Created application');

            return $app;
        });

        return redirect()->route('admin.applications.show', $application)->with('success', 'Application created. No seat is reserved until acceptance.');
    }

    public function show(CollegeApplication $application): View
    {
        return view('admin.applications.show', ['application' => $application->load(['intake.course', 'notes.author', 'inquiry', 'documents', 'messages.author', 'enrollment'])]);
    }

    public function update(Request $request, CollegeApplication $application, SendApplicationMessage $sendMessage, ResolveAdmissionsSettings $settings): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(CollegeApplication::TRANSITIONS))], 'note' => 'nullable|string|max:4000', 'renew_offer' => 'nullable|boolean']);
        DB::transaction(function () use ($request, $application, $data, $sendMessage, $settings): void {
            $intake = Intake::whereKey($application->intake_id)->lockForUpdate()->firstOrFail();
            $app = CollegeApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($request->boolean('renew_offer') && ($app->status !== 'offered' || $data['status'] !== 'offered')) {
                throw ValidationException::withMessages(['status' => 'Keep the application status as offered to renew an offer.']);
            }
            if ($data['status'] !== $app->status && ! in_array($data['status'], CollegeApplication::TRANSITIONS[$app->status], true)) {
                throw ValidationException::withMessages(['status' => 'This status transition is not allowed.']);
            }
            if ($data['status'] === 'accepted' && $app->status !== 'accepted') {
                if ($intake->status !== 'open' || $intake->starts_on->lt(today()) || $intake->applications()->where('status', 'accepted')->count() >= $intake->capacity) {
                    throw ValidationException::withMessages(['status' => 'This intake is closed or has no remaining seats.']);
                }
            }
            if (($data['status'] !== $app->status || $request->boolean('renew_offer')) && in_array($data['status'], ['offered', 'accepted'], true) && ($app->admissions_snapshot['require_approved_documents'] ?? false) && $app->hasOutstandingRequiredDocuments()) {
                throw ValidationException::withMessages(['status' => 'Approve all required documents before offering or accepting a place.']);
            }
            if ($data['status'] === 'accepted' && $app->status !== 'accepted' && $app->offer_expires_at?->isPast()) {
                throw ValidationException::withMessages(['status' => 'This offer has expired. Issue a renewed offer before acceptance.']);
            }
            $previousStatus = $app->status;
            $app->status = $data['status'];
            if ($app->status === 'offered' && ($previousStatus !== 'offered' || $request->boolean('renew_offer'))) {
                $policy = $settings->handle($intake);
                $deadline = ($intake->offer_deadline_on ?? $intake->starts_on)->copy()->endOfDay();
                if ($intake->status !== 'open' || $deadline->isPast()) {
                    throw ValidationException::withMessages(['status' => 'This intake is closed or its offer deadline has passed.']);
                }
                $expires = now()->addDays((int) $policy['offer_valid_days']);
                $app->offer_expires_at = $expires->min($deadline);
                $app->offer_details = ['terms' => $policy['offer_terms'], 'enrollment_instructions' => $policy['enrollment_instructions']];
                $app->offer_fee_kes ??= $intake->course->fee_kes;
                $app->offered_at = now();
            }
            if ($app->status === 'accepted' && $previousStatus !== 'accepted') {
                $app->offer_accepted_at = now();
            }
            $app->save();
            if (! empty($data['note'])) {
                $app->notes()->create(['body' => $data['note'], 'user_id' => $request->user()->id]);
            }
            if ($app->status === 'withdrawn') {
                $app->enrollment()->update(['status' => 'withdrawn']);
            }
            if ($previousStatus !== $app->status || $request->boolean('renew_offer')) {
                $body = match ($app->status) {
                    'reviewed' => 'Admissions has reviewed your application. We will contact you about the next step.',
                    'offered' => 'You have received an offer for '.$intake->course->title.' with a course fee of KSh '.number_format($app->offer_fee_kes).'. Sign in to your applicant portal to review the intake and accept the offer. Acceptance is subject to the remaining intake capacity. This offer expires on '.$app->offer_expires_at->format('d M Y H:i').' UTC.'."\n\n".$app->offer_details['terms'],
                    'accepted' => 'Your acceptance is recorded. Admissions will confirm enrollment and fee arrangements next.',
                    'declined' => 'Your application has been declined. Please contact admissions if you would like to discuss other courses or a future intake.',
                    'withdrawn' => 'Your application has been withdrawn. Any existing enrollment has been marked as withdrawn; payment history has been retained.',
                    default => 'Your application status has been updated.',
                };
                $sendMessage->handle($app, 'Application '.$app->status.' — '.$app->reference, $body, 'decision', $request->user());
            }
            AdminActivity::record($request->user(), $app, $request->boolean('renew_offer') ? 'Renewed application offer' : 'Updated application');
        });

        return back()->with('success', 'Application updated.');
    }
}
