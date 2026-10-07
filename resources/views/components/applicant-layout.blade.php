@props(['title' => 'Applicant portal'])
<x-layout :title="$title">
    <div class="wrap portal-page">
        <div class="portal-topline"><a href="{{ route('courses.index') }}" class="text-link">← Explore courses</a><div class="portal-actions">@auth('applicant')<a href="{{ route('applicant.dashboard') }}">My applications</a><form method="post" action="{{ route('applicant.logout') }}">@csrf<button class="text-link" type="submit">Sign out</button></form>@else<a href="{{ route('applicant.login') }}">Applicant sign in ↗</a>@endauth</div></div>
        @if(session('success'))<div class="portal-notice" role="status">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="error-summary" role="alert" tabindex="-1" data-focus-target><strong>Please check these details.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        {{ $slot }}
    </div>
</x-layout>
