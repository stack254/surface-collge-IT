<x-layout title="Student testimonials" description="Explore learning stories, student feedback, and practical IT skills at Surface School of IT.">
<section class="wrap testimonials-hero">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Testimonials</span></nav>
    <div class="testimonials-hero-grid">
        <div class="testimonials-hero-copy"><p class="eyebrow">THE PEOPLE BEHIND THE PROGRESS</p><h1>Confidence looks<br><em>good on you.</em></h1><p class="intro">The first spreadsheet that makes sense. The first website you build. The first idea you turn into something you can share.</p><p>Learning is personal. These are the moments that give a new skill meaning.</p><a class="button" href="{{ route('courses.index') }}">Find your own starting point ↗</a><div class="testimonials-hero-note"><span aria-hidden="true">✳</span><p>{{ $testimonialExamples ? 'Template showcase · Fictional learner stories, sample ratings, and AI-generated portraits.' : 'Shared with permission · Personal feedback from Surface learners.' }}</p></div></div>
        <figure class="testimonials-hero-photo">
            <img src="{{ asset('images/'.($testimonialExamples ? 'testimonial-grace.webp' : 'students-collaborating.webp')) }}" width="800" height="1000" fetchpriority="high" alt="{{ $testimonialExamples ? 'AI-generated portrait of a fictional adult learner in a bright IT classroom' : 'Illustrative scene of adult learners collaborating' }}">
            <figcaption><span class="eyebrow">{{ $testimonialExamples ? 'SAMPLE LEARNER SPOTLIGHT' : 'A SPACE TO LEARN' }}</span><strong>{{ $testimonialExamples ? '“Now I know where to start.”' : 'Every new skill starts somewhere.' }}</strong><span>{{ $testimonialExamples ? 'Grace M. · Computer packages · Illustrative portrait' : 'AI-generated learning scene' }}</span></figcaption>
        </figure>
    </div>
</section>
@if(!empty($testimonialEntries))
@php($featured = $testimonialEntries[0])
<section class="testimonial-feature"><div class="wrap testimonial-feature-inner"><div><p class="eyebrow">{{ $testimonialExamples ? 'SAMPLE LEARNING STORY' : 'IN THEIR OWN WORDS' }}</p><p class="testimonial-feature-caption">The small moments<br>make a difference.</p></div><figure>@if(!empty($featured['rating']))<x-star-rating :value="(int) $featured['rating']" :sample="$testimonialExamples" />@endif<blockquote>“{{ $featured['quote'] }}”</blockquote><figcaption>{{ $featured['name'] }} <span> / {{ $featured['course'] ?? 'Surface learner' }}</span></figcaption></figure></div></section>
@endif
<x-testimonials />
<section class="wrap section-space testimonial-paths"><div class="section-heading"><div><p class="eyebrow">FIND THE MOMENT THAT’S YOURS</p><h2>What would you<br><em>love to be able to do?</em></h2></div><p>Start with a practical goal.<br>Build your confidence one step at a time.</p></div><div class="testimonial-path-grid"><article><span>01 / EVERYDAY CONFIDENCE</span><h3>Make technology feel familiar.</h3><p>Get comfortable with documents, spreadsheets, presentations, and the tools you use every day.</p></article><article><span>02 / SOMETHING YOU BUILT</span><h3>Turn an idea into a project.</h3><p>Explore development and design through the satisfaction of making something you can explain.</p></article><article><span>03 / YOUR NEXT DIRECTION</span><h3>Make room for possibility.</h3><p>Compare course outlines and talk to admissions about the skills that fit your goals.</p></article></div></section>
<x-help-banner />
</x-layout>
