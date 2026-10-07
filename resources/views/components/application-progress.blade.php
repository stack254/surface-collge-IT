@props(['application'])
@php($steps = ['submitted'=>'Submitted','reviewed'=>'Reviewed','offered'=>'Offer received','accepted'=>'Accepted'])
@if(in_array($application->status, ['declined', 'withdrawn']))<div class="portal-notice"><strong>{{ ucfirst($application->status) }}</strong><p>This application is closed. Contact admissions to discuss your next options.</p></div>@else
<ol class="application-progress" aria-label="Application progress">@foreach($steps as $status=>$label)<li class="{{ array_search($status,array_keys($steps)) <= array_search($application->status,array_keys($steps)) ? 'completed' : '' }}" @if($application->status===$status) aria-current="step" @endif><span>{{ $loop->iteration }}</span>{{ $label }}</li>@endforeach</ol>
@endif
