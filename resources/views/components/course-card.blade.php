@props(['course'])
<article {{ $attributes->merge(['class' => 'course-card']) }}>
    <div class="card-top"><span class="eyebrow">{{ $course->subject }}</span><span class="card-symbol" aria-hidden="true">↗</span></div>
    <h3><a href="{{ route('courses.show', $course) }}">{{ $course->title }}</a></h3>
    <p class="card-summary">{{ $course->summary }}</p>
    <div class="card-meta"><span><span aria-hidden="true">◷</span> {{ $course->duration_weeks }} weeks</span><span>Practical learning</span></div>
    <div class="card-bottom"><div><strong>KSh {{ number_format($course->fee_kes) }}</strong><small>{{ config('college.demo') ? 'sample course fee' : 'course fee' }}</small></div><span class="card-detail" aria-hidden="true">Explore course <span>→</span></span></div>
</article>
