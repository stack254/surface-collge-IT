<x-admin-layout title="Student enrollment">
<a class="admin-link" href="{{ route('admin.enrollments.index') }}">← Enrollments</a>
<div class="admin-columns">
<section class="admin-panel"><h2>{{ $enrollment->application->name }}</h2>
<dl class="admin-details"><dt>Student number</dt><dd>{{ $enrollment->student_number }}</dd><dt>Email</dt><dd>{{ $enrollment->application->email }}</dd><dt>Course</dt><dd>{{ $enrollment->application->intake->course->title }}</dd><dt>Intake</dt><dd>{{ $enrollment->application->intake->name }}</dd><dt>Status</dt><dd>{{ ucfirst($enrollment->status) }}</dd>
@foreach(['fee'=>'Original course fee','discounts'=>'Discounts','payable'=>'Revised course fee','received'=>'Payments received','refunded'=>'Refunds recorded','net_paid'=>'Net paid','balance'=>'Balance due','credit'=>'Credit held'] as $key=>$label)
<dt>{{ $label }}</dt><dd>KSh {{ number_format($summary[$key]) }}</dd>
@endforeach
</dl><p class="admin-hint">The original fee is saved at enrollment. Discounts change the charge; refunds change the money held. A credit needs review and is not refunded automatically.</p>
<p><a class="admin-link" href="{{ route('admin.statements.show',$enrollment) }}" target="_blank" rel="noopener">Print fee statement ↗</a></p><a class="admin-link" href="{{ route('admin.applications.show',$enrollment->application) }}">View application →</a></section>
@can('manage-finance')
<section class="admin-panel"><h2>Record a payment</h2>
@if($enrollment->status==='active' && $summary['balance']>0)
<p class="admin-hint">Record money already received. This screen does not charge a student.</p><form method="post" action="{{ route('admin.payments.store',$enrollment) }}">@csrf
<x-admin-field name="amount_kes" label="Amount received (KSh)" type="number" required min="1" :max="$summary['balance']" />
<div class="admin-field"><label for="method">Payment method</label><select name="method" id="method">@foreach(['cash'=>'Cash','bank'=>'Bank transfer','mpesa'=>'M-Pesa'] as $value=>$label)<option value="{{ $value }}" @selected(old('method')===$value)>{{ $label }}</option>@endforeach</select></div>
<x-admin-field name="reference" label="Transaction / cash reference" required maxlength="100" /><x-admin-field name="paid_on" label="Date received" type="date" :value="today()->toDateString()" :max="today()->toDateString()" required /><button class="admin-button">Record payment</button></form>
@else
<p class="admin-empty">{{ $enrollment->status==='active' ? 'There is no outstanding balance.' : 'This enrollment is withdrawn. New payments cannot be recorded.' }}</p>
@endif
<h2>Apply a discount</h2>
@if($summary['payable']>0)
<p class="admin-hint">Percentages apply to the original course fee and round down to whole KSh. The total discount cannot exceed that fee.</p>
<form method="post" action="{{ route('admin.discounts.store',$enrollment) }}">@csrf
<input type="hidden" name="discount_request_key" value="{{ old('discount_request_key', (string) Illuminate\Support\Str::uuid()) }}">
<x-admin-field name="label" label="Discount label (visible to student)" required maxlength="120" />
<div class="admin-field"><label for="discount-type">Discount type</label><select id="discount-type" name="type"><option value="fixed" @selected(old('type')==='fixed')>Fixed amount (KSh)</option><option value="percentage" @selected(old('type')==='percentage')>Percentage (%)</option></select></div>
<x-admin-field name="value" label="Amount or percentage" type="number" required min="1" max="10000000" />
<x-admin-field name="reason" id="discount-reason" label="Internal authorization / reason" type="textarea" required maxlength="1000" />
<button class="admin-button">Apply discount</button></form>
@else
<p class="admin-empty">The course charge has already been fully discounted.</p>
@endif
</section>
@endcan
</div>
<section class="admin-panel"><h2>Discount history</h2>
@forelse($enrollment->discounts->sortByDesc('id') as $discount)
<article class="payment-record"><div><strong>{{ $discount->label }} · KSh {{ number_format($discount->amount_kes) }}</strong><p>{{ $discount->reference_number }} · {{ $discount->created_at->format('d M Y') }}{{ $discount->type==='percentage' ? ' · '.$discount->value.'%' : '' }}</p>
@can('manage-finance')<p class="admin-hint">Internal reason: {{ $discount->reason }} · Recorded by {{ $discount->recorder->name }}</p>@endcan
</div><div>
@if($discount->voided_at)<span class="badge">Voided</span>@can('manage-finance')<p class="admin-hint">{{ $discount->void_reason }}</p>@endcan
@else
@can('manage-finance')<details><summary class="admin-link">Void discount</summary><form method="post" action="{{ route('admin.discounts.void',$discount) }}">@csrf<x-admin-field name="void_reason" :id="'discount-void-'.$discount->id" label="Internal correction reason" type="textarea" required maxlength="1000" /><button class="admin-button secondary">Void discount</button></form></details>@endcan
@endif
</div></article>
@empty<p class="admin-empty">No discounts recorded.</p>@endforelse
</section>
<section class="admin-panel"><h2>Payment history</h2>
@forelse($enrollment->payments->sortByDesc('id') as $payment)
<article class="payment-record"><div><strong>{{ $payment->receipt_number }}</strong><p>KSh {{ number_format($payment->amount_kes) }} · {{ ucfirst($payment->method) }} · {{ $payment->paid_on->format('d M Y') }}</p><p class="admin-hint">Reference: {{ $payment->reference }} · Recorded by {{ $payment->recorder->name }}</p><a class="admin-link" href="{{ route('admin.receipts.show',$payment) }}" target="_blank" rel="noopener">Print receipt ↗</a></div><div>
@if($payment->voided_at)<span class="badge">Voided</span>@can('manage-finance')<p class="admin-hint">{{ $payment->void_reason }}</p>@endcan
@else
@can('manage-finance')
@if($payment->refundableAmount()>0)
<details><summary class="admin-link">Record a refund</summary><p class="admin-hint">Record money already returned. This does not send money or reduce the agreed fee. Available: KSh {{ number_format($payment->refundableAmount()) }}.</p><form method="post" action="{{ route('admin.refunds.store',$payment) }}">@csrf
<x-admin-field name="amount_kes" :id="'refund-amount-'.$payment->id" label="Amount returned (KSh)" type="number" min="1" :max="$payment->refundableAmount()" required />
<div class="admin-field"><label for="refund-method-{{ $payment->id }}">Refund method</label><select name="method" id="refund-method-{{ $payment->id }}">@foreach(['cash'=>'Cash','bank'=>'Bank transfer','mpesa'=>'M-Pesa'] as $value=>$label)<option value="{{ $value }}" @selected(old('method')===$value)>{{ $label }}</option>@endforeach</select></div>
<x-admin-field name="reference" :id="'refund-reference-'.$payment->id" label="Refund transaction / cash reference" required maxlength="100" />
<x-admin-field name="refunded_on" :id="'refund-date-'.$payment->id" label="Date returned" type="date" :value="today()->toDateString()" :min="$payment->paid_on->toDateString()" :max="today()->toDateString()" required />
<x-admin-field name="reason" :id="'refund-reason-'.$payment->id" label="Refund reason (visible to student)" type="textarea" required maxlength="1000" /><button class="admin-button secondary">Record refund</button></form></details>
@endif
@if(!$payment->refunds->contains(fn ($refund) => !$refund->voided_at))
<details><summary class="admin-link">Void payment</summary><form method="post" action="{{ route('admin.payments.void',$payment) }}">@csrf<x-admin-field name="void_reason" :id="'payment-void-'.$payment->id" label="Internal correction reason" type="textarea" required maxlength="1000" /><button class="admin-button secondary">Void payment</button></form></details>
@else<p class="admin-hint">Correct the linked refund records before voiding this payment.</p>@endif
@endcan
@endif
</div></article>
@empty<p class="admin-empty">No payments recorded.</p>@endforelse
</section>
<section class="admin-panel"><h2>Refund history</h2>
@forelse($enrollment->refunds->sortByDesc('id') as $refund)
<article class="payment-record"><div><strong>{{ $refund->receipt_number }} · KSh {{ number_format($refund->amount_kes) }}</strong><p>{{ $refund->refunded_on->format('d M Y') }} · {{ ucfirst($refund->method) }} · Reference: {{ $refund->reference }}</p><p>From {{ $refund->payment->receipt_number }} · {{ $refund->reason }}</p><p class="admin-hint">Recorded by {{ $refund->recorder->name }}</p><a class="admin-link" href="{{ route('admin.refunds.receipt',$refund) }}" target="_blank" rel="noopener">Print refund receipt ↗</a></div><div>
@if($refund->voided_at)<span class="badge">Voided</span>@can('manage-finance')<p class="admin-hint">{{ $refund->void_reason }}</p>@endcan
@else
@can('manage-finance')<details><summary class="admin-link">Void refund</summary><p class="admin-hint">Corrects this record only. No money is transferred.</p><form method="post" action="{{ route('admin.refunds.void',$refund) }}">@csrf<x-admin-field name="void_reason" :id="'refund-void-'.$refund->id" label="Internal correction reason" type="textarea" required maxlength="1000" /><button class="admin-button secondary">Void refund</button></form></details>@endcan
@endif
</div></article>
@empty<p class="admin-empty">No refunds recorded.</p>@endforelse
</section>
</x-admin-layout>
