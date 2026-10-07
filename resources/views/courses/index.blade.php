<x-layout title="Explore our courses">
    <section class="wrap catalog-intro">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Courses</span></nav>
        <div class="section-heading"><div><p class="eyebrow">YOUR NEXT CHAPTER</p><h1>Find your <em>direction.</em></h1></div><p>From everyday digital confidence<br>to the skills to build something new.</p></div>
    </section>
    <section class="catalog-section" id="course-results"><div class="wrap">
        <form class="course-filters" action="{{ route('courses.index') }}#course-results" method="get">
            <div class="search-field"><label for="q">Search courses</label><input id="q" name="q" type="search" placeholder="What would you like to learn?" maxlength="100" value="{{ $filters['q'] ?? '' }}"></div>
            <div><label for="subject">Subject area</label><select id="subject" name="subject"><option value="">All subjects</option>@foreach($subjects as $subject)<option @selected(($filters['subject'] ?? '') === $subject)>{{ $subject }}</option>@endforeach</select></div>
            <div><label for="sort">Sort by</label><select id="sort" name="sort"><option value="title" @selected(($filters['sort'] ?? 'title') === 'title')>Course name</option><option value="fee" @selected(($filters['sort'] ?? '') === 'fee')>Lowest fee</option><option value="duration" @selected(($filters['sort'] ?? '') === 'duration')>Shortest duration</option></select></div>
            <button class="button" type="submit">Find courses <span aria-hidden="true">→</span></button>
        </form>
        @if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
        <div class="results-heading"><p><strong>{{ $courses->total() }}</strong> {{ Str::plural('course', $courses->total()) }} to explore @if(!empty($filters['subject']))<span class="filter-chip">{{ $filters['subject'] }}</span>@endif @if(!empty($filters['q']))<span class="filter-chip">“{{ $filters['q'] }}”</span>@endif</p>@if(!empty($filters['q']) || !empty($filters['subject']) || !empty($filters['sort']))<a class="text-link" href="{{ route('courses.index') }}#course-results">Clear filters ×</a>@endif</div>
        <div class="course-grid catalog-grid">@forelse($courses as $course)<x-course-card :course="$course" />@empty<div class="empty-state"><span class="empty-symbol" aria-hidden="true">⌕</span><h2>No courses found.</h2><p>Try a broader search, choose another subject, or explore the full catalog.</p><a class="button" href="{{ route('courses.index') }}">View all courses <span aria-hidden="true">↗</span></a></div>@endforelse</div>
        @if($courses->hasPages())<nav class="pagination" aria-label="Course pages">@if($courses->previousPageUrl())<a href="{{ $courses->previousPageUrl() }}">← Previous</a>@endif<span>Page {{ $courses->currentPage() }} of {{ $courses->lastPage() }}</span>@if($courses->nextPageUrl())<a href="{{ $courses->nextPageUrl() }}">Next →</a>@endif</nav>@endif
        <p class="catalog-note">Not sure which course fits? <a href="{{ route('admissions.create') }}">Start a conversation with us.</a></p>
    </div></section>
    <x-help-banner />
</x-layout>
