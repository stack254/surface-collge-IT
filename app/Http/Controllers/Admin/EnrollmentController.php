<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\SendApplicationMessage;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\CollegeApplication;
use App\Models\Enrollment;
use App\Models\Intake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnrollmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => 'nullable|string|max:120']);
        $query = Enrollment::with('application.intake.course')->withFeeTotals();
        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters): void {
                $query->where('student_number', 'like', '%'.$filters['q'].'%')->orWhereHas('application', fn ($query) => $query->where('name', 'like', '%'.$filters['q'].'%')->orWhere('email', 'like', '%'.$filters['q'].'%'));
            });
        }

        return view('admin.enrollments.index', ['enrollments' => $query->latest('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function store(Request $request, CollegeApplication $application, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $enrollment = DB::transaction(function () use ($application, $request, $sendMessage): Enrollment {
            Intake::whereKey($application->intake_id)->lockForUpdate()->firstOrFail();
            $application = CollegeApplication::with('intake.course')->whereKey($application->id)->lockForUpdate()->firstOrFail();
            if ($application->status !== 'accepted' || $application->enrollment()->exists()) {
                throw ValidationException::withMessages(['enrollment' => 'Only accepted applicants who are not already enrolled can be enrolled.']);
            }
            if (($application->admissions_snapshot['require_approved_documents'] ?? false) && $application->hasOutstandingRequiredDocuments()) {
                throw ValidationException::withMessages(['enrollment' => 'Required documents must be approved before enrollment.']);
            }
            $enrollment = new Enrollment(['college_application_id' => $application->id, 'user_id' => $request->user()->id, 'fee_kes' => $application->offer_fee_kes ?? $application->intake->course->fee_kes]);
            $enrollment->student_number = 'SC-'.now()->format('Y').'-'.Str::upper(Str::random(8));
            $enrollment->save();
            AdminActivity::record($request->user(), $enrollment, 'Enrolled student');
            $sendMessage->handle($application, 'Enrollment confirmed — '.$enrollment->student_number, 'Welcome to Surface School of IT. Your student number is '.$enrollment->student_number.'. Your course fee is KSh '.number_format($enrollment->fee_kes).'. Fee records and receipts are available in your portal. Admissions will confirm your class arrangements.'."\n\n".($application->offer_details['enrollment_instructions'] ?? $application->admissions_snapshot['enrollment_instructions'] ?? ''), 'enrollment', $request->user());

            return $enrollment;
        });

        return redirect()->route('admin.enrollments.show', $enrollment)->with('success', 'Student enrolled. The course fee has been saved for this enrollment.');
    }

    public function show(Enrollment $enrollment): View
    {
        $enrollment->load(['application.intake.course', 'payments.recorder', 'payments.refunds', 'discounts.recorder', 'refunds.payment', 'refunds.recorder']);

        return view('admin.enrollments.show', ['enrollment' => $enrollment, 'summary' => $enrollment->financialSummary()]);
    }
}
