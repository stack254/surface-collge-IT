<x-mail::message>
# {{ $update->subject }}

@foreach(explode("\n", $update->body) as $line)
{{ $line }}

@endforeach
Application reference: **{{ $update->application->reference }}**

<x-mail::button :url="route('applicant.login')">Open my applicant portal</x-mail::button>

Surface School of IT
</x-mail::message>
