<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\SendApplicationMessage;
use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Enrollment;
use App\Models\FeeDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FeeDiscountController extends Controller
{
    public function store(Request $request, Enrollment $enrollment, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $data = $request->validate(['discount_request_key' => 'required|uuid', 'label' => 'required|string|max:120', 'type' => ['required', Rule::in(['fixed', 'percentage'])], 'value' => 'required|integer|min:1|max:10000000', 'reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($request, $enrollment, $data, $sendMessage): void {
            $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            if (FeeDiscount::where('request_key', $data['discount_request_key'])->exists()) {
                throw ValidationException::withMessages(['value' => 'This discount has already been recorded. Reload the page before adding another.']);
            }
            if ($data['type'] === 'percentage' && $data['value'] > 100) {
                throw ValidationException::withMessages(['value' => 'A percentage discount cannot exceed 100%.']);
            }
            $amount = $data['type'] === 'percentage' ? intdiv($enrollment->fee_kes * (int) $data['value'], 100) : (int) $data['value'];
            if ($amount < 1 || $amount > $enrollment->payableAmount()) {
                throw ValidationException::withMessages(['value' => 'The discount must be at least KSh 1 and must not exceed the remaining course charge.']);
            }
            $discount = $enrollment->discounts()->make(['label' => $data['label'], 'type' => $data['type'], 'value' => $data['value'], 'reason' => $data['reason'], 'user_id' => $request->user()->id]);
            $discount->amount_kes = $amount;
            $discount->request_key = $data['discount_request_key'];
            $discount->reference_number = 'DISC-'.now()->format('Y').'-'.Str::upper(Str::random(10));
            $discount->save();
            AdminActivity::record($request->user(), $discount, 'Applied fee discount');
            $sendMessage->handle($enrollment->application, 'Fee discount recorded — '.$enrollment->student_number, $data['label'].': KSh '.number_format($amount).' has been deducted from your course charge. Your revised course charge is KSh '.number_format($enrollment->payableAmount()).'. Check your portal for the full fee statement.', 'fees', $request->user());
        });

        return back()->with('success', 'Discount applied. Any excess net payments now appear as a credit for review.');
    }

    public function void(Request $request, FeeDiscount $discount, SendApplicationMessage $sendMessage): RedirectResponse
    {
        $data = $request->validate(['void_reason' => 'required|string|max:1000']);
        DB::transaction(function () use ($request, $discount, $data, $sendMessage): void {
            $enrollment = Enrollment::whereKey($discount->enrollment_id)->lockForUpdate()->firstOrFail();
            $discount = FeeDiscount::whereKey($discount->id)->lockForUpdate()->firstOrFail();
            if ($discount->voided_at) {
                throw ValidationException::withMessages(['void_reason' => 'This discount is already voided.']);
            }
            $discount->voided_at = now();
            $discount->voided_by = $request->user()->id;
            $discount->void_reason = $data['void_reason'];
            $discount->save();
            AdminActivity::record($request->user(), $discount, 'Voided fee discount');
            $sendMessage->handle($enrollment->application, 'Fee discount corrected — '.$enrollment->student_number, 'The discount labeled '.$discount->label.' has been voided. Your updated course charge is KSh '.number_format($enrollment->payableAmount()).'. Check the fee statement in your portal or contact admissions for clarification.', 'fees', $request->user());
        });

        return back()->with('success', 'Discount voided. The original entry remains in the history.');
    }
}
