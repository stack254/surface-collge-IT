<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class FeeStatementController extends Controller
{
    public function __invoke(Enrollment $enrollment): View
    {
        $enrollment->load('application.intake.course');
        $owns = Auth::guard('applicant')->check() && $enrollment->application->applicant_id === Auth::guard('applicant')->id();
        abort_unless($owns || Auth::guard('web')->user()?->can('manage-admissions'), 404);
        $enrollment->load(['payments', 'discounts', 'refunds.payment']);

        return view('receipts.statement', ['enrollment' => $enrollment, 'summary' => $enrollment->financialSummary()]);
    }
}
