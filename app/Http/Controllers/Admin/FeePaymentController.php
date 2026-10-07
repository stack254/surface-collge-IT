<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Enrollment;
use App\Models\FeePayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeePaymentController extends Controller
{
    public function store(Request $request, Enrollment $enrollment): RedirectResponse
    {
        if (is_string($request->input('reference'))) {
            $request->merge(['reference' => Str::upper(trim($request->input('reference')))]);
        }
        $data = $request->validate(['amount_kes' => 'required|integer|min:1|max:10000000', 'method' => ['required', Rule::in(['cash', 'bank', 'mpesa'])], 'reference' => ['required', 'string', 'max:100', Rule::unique('fee_payments')->where('enrollment_id', $enrollment->id)->whereNull('voided_at')], 'paid_on' => 'required|date|before_or_equal:today']);
        DB::transaction(function () use ($request, $enrollment, $data): void {
            $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if ($enrollment->status !== 'active' || $data['amount_kes'] > $enrollment->balance()) {
                throw ValidationException::withMessages(['amount_kes' => 'Payment must not exceed the balance of an active enrollment.']);
            }
            $payment = $enrollment->payments()->make([...$data, 'user_id' => $request->user()->id]);
            $referenceHash = hash('sha256', $enrollment->id.'|'.$data['reference']);
            if (FeePayment::where('active_reference_hash', $referenceHash)->exists()) {
                throw ValidationException::withMessages(['reference' => 'This transaction is already recorded for the student.']);
            }
            $payment->active_reference_hash = $referenceHash;
            $payment->receipt_number = 'RCT-'.now()->format('Y').'-'.Str::upper(Str::random(10));
            $payment->save();
            AdminActivity::record($request->user(), $payment, 'Recorded fee payment');
        });

        return back()->with('success', 'Payment recorded. A printable receipt is available below.');
    }

    public function void(Request $request, FeePayment $payment): RedirectResponse
    {
        $data = $request->validate(['void_reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($request, $payment, $data): void {
            Enrollment::whereKey($payment->enrollment_id)->lockForUpdate()->firstOrFail();
            $payment = FeePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            abort_if($payment->voided_at, 422);
            if ($payment->refunds()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['void_reason' => 'A payment with valid refund records cannot be voided. Correct any erroneous refund records first.']);
            }
            $payment->active_reference_hash = null;
            $payment->voided_at = now();
            $payment->voided_by = $request->user()->id;
            $payment->void_reason = $data['void_reason'];
            $payment->save();
            AdminActivity::record($request->user(), $payment, 'Voided fee payment');
        });

        return back()->with('success', 'Payment voided. The original receipt remains in the history.');
    }

    public function receipt(FeePayment $payment): View
    {
        $payment->load('enrollment.application.intake.course');
        $owns = Auth::guard('applicant')->check() && $payment->enrollment->application->applicant_id === Auth::guard('applicant')->id();
        abort_unless($owns || Auth::guard('web')->user()?->can('manage-admissions'), 404);

        return view('receipts.show', ['payment' => $payment]);
    }
}
