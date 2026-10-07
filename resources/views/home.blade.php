<x-layout>
    <section class="hero wrap">
        <div class="hero-copy">
            <p class="eyebrow"><span class="gold-line"></span> EVERY NEXT CHAPTER STARTS SOMEWHERE</p>
            <h1>@if(!empty($siteContent['homepage_heading'])){{ $siteContent['homepage_heading'] }}@else Your next chapter.<br><em>One skill at a time.</em>@endif</h1>
            <p class="intro">{{ $siteContent['homepage_intro'] ?? 'Maybe it’s a business idea. A different career. Or simply feeling more confident at a computer. Start with what matters to you. We’ll help you explore the skills to take it further.' }}</p>
            <div class="actions"><a class="button" href="{{ route('courses.index') }}">Explore the courses <span aria-hidden="true">↗</span></a><a class="text-link" href="#your-start">Find my starting point <span aria-hidden="true">↓</span></a></div>
            <div class="hero-notes"><span>Practical skills</span><span>Clear learning paths</span><span>Room to grow</span></div>
        </div>
        <figure class="hero-photograph">
            <img src="{{ asset('images/'.($siteContent['hero_image'] ?? 'students-collaborating.webp')) }}" width="1536" height="1024" fetchpriority="high" alt="Illustrative learning scene selected for the college homepage">
            <figcaption><span class="photo-index">01 / THE LEARNING JOURNEY</span><strong>It starts with a question.<br>What could I do next?</strong><span class="photo-disclosure">Illustrative learning scene</span></figcaption>
            <span class="photo-corner" aria-hidden="true">↗</span>
        </figure>
    </section>
    <div class="learning-strip"><div class="wrap"><span>FROM YOUR FIRST SPREADSHEET</span><span aria-hidden="true">✳</span><span>TO YOUR FIRST LINE OF CODE</span><span aria-hidden="true">✳</span><span>MAKE SOMETHING OF YOUR CURIOSITY</span></div></div>
    <section class="wrap starting-section" id="your-start" aria-labelledby="starting-heading">
        <div class="starting-intro">
            <p class="eyebrow">COME AS YOU ARE</p>
            <h2 id="starting-heading">You bring the curiosity.<br><em>Let’s find the direction.</em></h2>
            <p>You don’t need a perfect plan. Just a place to begin.</p>
        </div>
        <div class="starting-paths">
            <a href="{{ route('courses.index', ['subject' => 'Computer Packages']) }}"><span class="path-number">01 / FIND MY CONFIDENCE</span><h3>I want to feel at home<br>with a computer.</h3><p>Documents, spreadsheets, presentations.<br>Everyday tools, a little less intimidating.</p><span class="path-action">Start with computer essentials <span aria-hidden="true">↗</span></span></a>
            <a href="{{ route('courses.index', ['subject' => 'Graphics & Design']) }}"><span class="path-number">02 / BRING AN IDEA TO LIFE</span><h3>I have something<br>I want to create.</h3><p>A visual identity. A campaign. A new idea.<br>Give your imagination some useful tools.</p><span class="path-action">Explore creative skills <span aria-hidden="true">↗</span></span></a>
            <a href="{{ route('courses.index', ['subject' => 'Web Development']) }}"><span class="path-number">03 / BUILD SOMETHING NEW</span><h3>I want to understand<br>how technology works.</h3><p>From the first line of code to a working page.<br>Take a closer look behind the screen.</p><span class="path-action">Discover web development <span aria-hidden="true">↗</span></span></a>
        </div>
    </section>
    <section class="wrap section-space" id="courses">
        <div class="section-heading"><div><p class="eyebrow">FIND YOUR STARTING POINT</p><h2>Small beginnings.<br>Meaningful next steps.</h2></div><div><p>{{ $courseCount }} courses. Different directions.<br>Find the one that speaks to you.</p><a class="text-link" href="{{ route('courses.index') }}">View all courses <span aria-hidden="true">↗</span></a></div></div>
        <div class="course-grid">@forelse($courses as $course)<x-course-card :course="$course" />@empty<p>New courses will appear here when they are available.</p>@endforelse</div>
        <div class="subject-discovery"><span class="eyebrow">OR EXPLORE A SUBJECT</span><div class="subject-links">@foreach($subjects as $subject)<a href="{{ route('courses.index', ['subject' => $subject]) }}">{{ $subject }} <span aria-hidden="true">↗</span></a>@endforeach</div></div>
    </section>
    <section class="possibility-stories" aria-labelledby="stories-heading">
        <div class="wrap section-space">
            <div class="section-heading stories-heading">
                <div><p class="eyebrow">PICTURE YOUR POSSIBILITIES</p><h2 id="stories-heading">A skill is never<br><em>just a skill.</em></h2></div>
                <div><p>It’s what you can do with it that matters.<br>Two imagined journeys to help you see your own.</p><span class="story-disclosure">Illustrative stories · Not alumni testimonials</span></div>
            </div>
            <article class="learning-story">
                <figure class="story-photograph"><img src="{{ asset('images/business-idea.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative scene of a small business owner working on packaging and a laptop"><figcaption><span>01 / AN IDEA TAKES SHAPE</span><span aria-hidden="true">↗</span></figcaption></figure>
                <div class="story-copy"><p class="eyebrow">THE SMALL BUSINESS IDEA</p><h3>@if(!empty($siteContent['story_one_title'])){{ $siteContent['story_one_title'] }}@else You know your product.<br>Now help people<br><em>see its potential.</em>@endif</h3><p>{{ ($siteContent['story_one_intro'] ?? '') ?: 'Imagine a maker with a good product and a notebook full of ideas. The next challenge isn’t making more. It’s presenting the work with the same care that went into creating it.' }}</p><p>{{ ($siteContent['story_one_body'] ?? '') ?: 'Learning a few design principles could turn scattered ideas into a simple visual identity. Marketing skills could help shape a clearer story for the people who need to hear it.' }}</p><details class="story-project"><summary><span><small>A POSSIBLE PRACTICE PROJECT</small>{{ ($siteContent['story_one_project'] ?? '') ?: 'Create a small-business launch pack' }}</span><span aria-hidden="true">+</span></summary><p>{{ ($siteContent['story_one_project_body'] ?? '') ?: 'A moodboard, a consistent set of social posts, and a simple content plan. A practical way to connect design decisions to a business goal.' }}</p></details><a class="text-link" href="{{ route('courses.index', ['subject' => 'Graphics & Design']) }}">Explore Graphics & Design <span aria-hidden="true">↗</span></a><a class="story-secondary" href="{{ route('courses.index', ['subject' => 'Digital Marketing']) }}">Also explore Digital Marketing →</a></div>
            </article>
            <article class="learning-story story-reverse">
                <figure class="story-photograph"><img src="{{ asset('images/first-website.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative scene of two learners discussing a first website on a laptop"><figcaption><span>02 / SOMETHING YOU BUILT YOURSELF</span><span aria-hidden="true">↗</span></figcaption></figure>
                <div class="story-copy"><p class="eyebrow">THE FIRST WEBSITE</p><h3>@if(!empty($siteContent['story_two_title'])){{ $siteContent['story_two_title'] }}@else Yesterday, it was<br>an idea. Today,<br><em>it’s in your browser.</em>@endif</h3><p>{{ ($siteContent['story_two_intro'] ?? '') ?: 'Imagine someone who has always wondered how websites work. At first, it’s unfamiliar tags and a page that doesn’t quite look right. Then one small change makes something click.' }}</p><p>{{ ($siteContent['story_two_body'] ?? '') ?: 'Structure becomes a page. Styling gives it a personality. A little interaction brings it to life. Each step is a chance to understand a little more—and make something your own.' }}</p><details class="story-project"><summary><span><small>A POSSIBLE PRACTICE PROJECT</small>{{ ($siteContent['story_two_project'] ?? '') ?: 'Build a personal portfolio website' }}</span><span aria-hidden="true">+</span></summary><p>{{ ($siteContent['story_two_project_body'] ?? '') ?: 'A responsive home for your interests and work, with clear navigation and an accessible contact form. Start small, test it, and improve it as your skills grow.' }}</p></details><a class="text-link" href="{{ route('courses.index', ['subject' => 'Web Development']) }}">Explore Web Development <span aria-hidden="true">↗</span></a><a class="story-secondary" href="{{ route('admissions.create') }}">Ask about your starting level →</a></div>
            </article>
        </div>
    </section>
    <section class="approach-section"><div class="wrap approach-grid">
        <figure class="approach-photo"><img src="{{ asset('images/practical-workspace.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative close-up of a learner’s laptop, notebook and study workspace"><figcaption>Space to think. Tools to build.</figcaption></figure>
        <div class="approach-copy"><p class="eyebrow">THE SURFACE APPROACH</p><h2>Less wondering.<br><em>More doing.</em></h2><p class="intro">Understanding comes alive when you try it for yourself. Our planned courses connect the foundations to practical exercises and projects.</p><div class="approach-point"><span>01</span><div><h3>Start with the foundations</h3><p>Build understanding one clear step at a time.</p></div></div><div class="approach-point"><span>02</span><div><h3>Put ideas into practice</h3><p>Work on tasks that turn theory into experience.</p></div></div><div class="approach-point"><span>03</span><div><h3>Make something your own</h3><p>Bring what you’ve learned together in a project.</p></div></div><a class="text-link" href="{{ route('about') }}">Get to know Surface ↗</a></div>
    </div></section>
    <section class="learning-journal" aria-labelledby="journal-heading">
        <div class="wrap section-space">
            <div class="section-heading"><div><p class="eyebrow">THE MOMENTS IN BETWEEN</p><h2 id="journal-heading">Progress doesn’t always<br>look like a big leap.</h2></div><p>Sometimes it’s a question asked.<br>A mistake understood. A small thing that works.</p></div>
            <div class="journal-grid">
                <figure><img src="{{ asset('images/students-collaborating.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative scene of learners sharing ideas around a laptop"><figcaption><span>01</span><div><h3>A question shared.</h3><p>You don’t have to figure it all out alone.</p></div></figcaption></figure>
                <figure><img src="{{ asset('images/practical-workspace.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative study desk with notes beside a laptop"><figcaption><span>02</span><div><h3>A little practice.</h3><p>Try it. Change it. See what happens.</p></div></figcaption></figure>
                <figure><img src="{{ asset('images/business-idea.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative maker exploring a visual idea for her business"><figcaption><span>03</span><div><h3>An idea made visible.</h3><p>Something that used to live only in your head.</p></div></figcaption></figure>
                <figure><img src="{{ asset('images/first-website.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative learners reviewing a website project"><figcaption><span>04</span><div><h3>A reason to keep going.</h3><p>That small moment of: I made this.</p></div></figcaption></figure>
            </div>
            <p class="journal-note">An imagined learning journey, shown through illustrative scenes.</p>
        </div>
    </section>
    <section class="homepage-manifesto"><div class="wrap"><p class="eyebrow">THERE’S ROOM FOR YOUR NEXT CHAPTER</p><h2>For the first-time learner.<br>The person changing direction.<br>The one with an idea<br><em>that won’t leave them alone.</em></h2><p>Whatever brought you here, start with one question:<br>What would you like to be able to do?</p><a class="button" href="{{ route('admissions.create') }}">Let’s talk about it <span aria-hidden="true">↗</span></a></div></section>
    <section class="wrap section-space faq-section"><div><p class="eyebrow">A LITTLE CLARITY</p><h2>Good questions.<br>Clear answers.</h2><p>Before you take the next step,<br>here are a few things to know.</p><a class="text-link" href="{{ route('faqs') }}">All common questions ↗</a></div><x-faq-list /></section>
    <x-testimonials compact />
</x-layout>
