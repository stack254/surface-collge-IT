@props(['compact' => false])
<section class="testimonials-section"><div class="wrap section-space">
<div class="section-heading"><div><p class="eyebrow">STUDENT VOICES</p><h2>Small steps.<br><em>Personal progress.</em></h2></div><div><p>{{ $testimonialExamples ? 'Sample testimonials for this template presentation. Names and experiences are fictional.' : 'Personal reflections from learners who have given permission to share their feedback.' }}</p>@if($compact)<a class="text-link" href="{{ route('testimonials') }}">Explore student voices ↗</a>@endif</div></div>
<div class="testimonial-grid">
@forelse($testimonialEntries as $entry)
@php($initials = collect(preg_split('/\s+/', trim($entry['name'])))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word,0,1)))->implode(''))
<figure class="testimonial-card testimonial-card-visual">
    @if($testimonialExamples)
    <div class="testimonial-portrait"><img src="{{ asset('images/'.$entry['image']) }}" width="800" height="1000" loading="lazy" alt="AI-generated portrait illustrating the fictional {{ $entry['name'] }} learner profile"><span>Illustrative portrait</span></div>
    @endif
    <div class="testimonial-card-content">
    <div class="testimonial-card-top"><span class="testimonial-course">{{ ($entry['course'] ?? null) ?: 'Learning at Surface' }}</span><span class="testimonial-mark" aria-hidden="true">“</span></div>
    @if(!empty($entry['rating']))<x-star-rating :value="(int) $entry['rating']" :sample="$testimonialExamples" />@endif
    <blockquote><p>{{ $entry['quote'] }}</p></blockquote>
    <figcaption><span class="testimonial-avatar" aria-hidden="true">{{ $initials }}</span><div><strong>{{ $entry['name'] }}</strong><span>{{ $testimonialExamples ? 'Sample learner profile' : 'Surface learner' }}</span></div></figcaption>
    </div>
</figure>
@empty
<div class="testimonial-empty"><h3>Student stories are on their way.</h3><p>We’ll share verified feedback here as learners give permission to publish their experiences.</p></div>
@endforelse
</div>
</div></section>
