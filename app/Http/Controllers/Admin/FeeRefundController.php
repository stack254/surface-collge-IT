<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\SendApplicationMessage;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Enrollment;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeeRefundController extends Controller
{
    public function store(Request $request, FeePayment $payment, SendApplicationMessage $sendMessage): RedirectResponse
    {
        if (is_string($request->input('reference'))) {
            $request->merge(['reference' => Str::upper(trim($request->input('reference')))]);
        }
        $data = $request->validate(['amount_kes' => 'required|integer|min:1|max:10000000', 'method' => ['required', Rule::in(['cash', 'bank', 'mpesa'])], 'reference' => 'required|string|max:100', 'refunded_on' => 'required|date|before_or_equal:today', 'reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($request, $payment, $data, $sendMessage): void {
            $enrollment = Enrollment::whereKey($payment->enrollment_id)->lockForUpdate()->firstOrFail();
            $payment = FeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->voided_at || $data['amount_kes'] > $payment->refundableAmount()) {
                throw ValidationException::withMessages(['amount_kes' => 'Refund cannot exceed the amount remaining on a valid payment.']);
            }
            if (Carbon::parse($data['refunded_on'])->lt($payment->paid_on)) {
                throw ValidationException::withMessages(['refunded_on' => 'The refund date cannot be before the original payment date.']);
            }
            $hash = hash('sha256', $enrollment->id.'|'.$data['reference']);
            if (FeeRefund::where('active_reference_hash', $hash)->exists()) {
                throw ValidationException::withMessages(['reference' => 'This refund transaction is already recorded for the student.']);
            }
            $refund = $payment->refunds()->make([...$data, 'user_id' => $request->user()->id]);
            $refund->active_reference_hash = $hash;
            $refund->receipt_number = 'RFND-'.now()->format('Y').'-'.Str::upper(Str::random(10));
            $refund->save();
            AdminActivity::record($request->user(), $refund, 'Recorded fee refund');
            $sendMessage->handle($enrollment->application, 'Refund recorded — '.$refund->receipt_number, 'A refund of KSh '.number_format($refund->amount_kes).' has been recorded against payment '.$payment->receipt_number.'. Reason: '.$refund->reason.'. The refund receipt and updated fee balance are available in your portal.', 'fees', $request->user());
        });

        return back()->with('success', 'Refund recorded. It reduces net payments; the course charge is unchanged.');
    }

    public function void(Request $request, FeeRefund $refund, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $data = $request->validate(['void_reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($request, $refund, $data, $sendMessage): void {
            $payment = $refund->payment;
            $enrollment = Enrollment::whereKey($payment->enrollment_id)->lockForUpdate()->firstOrFail();
            $refund = FeeRefund::whereKey($refund->id)->lockForUpdate()->firstOrFail();
            if ($refund->voided_at) {
                throw ValidationException::withMessages(['void_reason' => 'This refund is already voided.']);
            }
            $refund->active_reference_hash = null;
            $refund->voided_at = now();
            $refund->voided_by = $request->user()->id;
            $refund->void_reason = $data['void_reason'];
            $refund->save();
            AdminActivity::record($request->user(), $refund, 'Voided fee refund');
            $sendMessage->handle($enrollment->application, 'Refund record corrected — '.$refund->receipt_number, 'Refund receipt '.$refund->receipt_number.' has been voided as a record correction. It no longer reduces the payments shown on your statement. This correction does not transfer money. Contact admissions if you need clarification.', 'fees', $request->user());
        });

        return back()->with('success', 'Refund record voided. This corrects the record; it does not move money.');
    }

    public function receipt(FeeRefund $refund): View
    {
        $refund->load('payment.enrollment.application.intake.course');
        $owns = Auth::guard('applicant')->check() && $refund->payment->enrollment->application->applicant_id === Auth::guard('applicant')->id();
        abort_unless($owns || Auth::guard('web')->user()?->can('manage-admissions'), 404);

        return view('receipts.refund', ['refund' => $refund]);
    }
}
