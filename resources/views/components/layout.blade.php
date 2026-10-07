@props(['title' => 'Practical skills. New possibilities.', 'description' => 'Explore practical IT courses at Surface School of IT, from computer packages to web development and cybersecurity.'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#121826">
    @if(config('college.demo'))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:title" content="{{ $title }} | {{ config('app.name') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:image" content="{{ asset('images/students-collaborating.webp') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    @if(config('college.demo'))
        <div class="demo-bar">COLLEGE PREVIEW <span>Sample courses & fees · Admissions opening details to be confirmed</span></div>
    @endif
    <header class="site-header">
        <div class="wrap header-inner">
            <a class="brand" href="{{ route('home') }}" aria-label="Surface School of IT home">
                <img class="header-logo" src="{{ asset('images/brand/surface-light.png') }}" width="1448" height="1086" alt="Surface School of IT">
            </a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-navigation" aria-label="Open navigation" hidden>
                <span class="menu-icon" aria-hidden="true"><span></span><span></span></span>
                <span>Menu</span>
            </button>
            <nav id="main-navigation" class="main-navigation" aria-label="Main navigation">
                <div class="navigation-links">
                    <a href="{{ route('courses.index') }}" @if(request()->routeIs('courses.*')) aria-current="page" @endif>Courses</a>
                    <a href="{{ route('faqs') }}" @if(request()->routeIs('faqs')) aria-current="page" @endif>FAQs</a>
                    <a href="{{ route('contact') }}" @if(request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
                    <a href="{{ route('about') }}" @if(request()->routeIs('about')) aria-current="page" @endif>About us</a>
                    <a href="{{ route('testimonials') }}" @if(request()->routeIs('testimonials')) aria-current="page" @endif>Testimonials</a>
                </div>
                <div class="navigation-actions">
                    <a class="navigation-portal" href="{{ auth('applicant')->check() ? route('applicant.dashboard') : route('applicant.login') }}" @if(request()->routeIs('applicant.*')) aria-current="page" @endif>Applicant portal</a>
                    <a class="button small" href="{{ route('applications.create') }}" @if(request()->routeIs('applications.*')) aria-current="page" @endif>Apply now <span aria-hidden="true">↗</span></a>
                </div>
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1">{{ $slot }}</main>
    <footer class="site-footer">
        <div class="wrap footer-grid">
            <div class="footer-identity">
                <a class="footer-brand" href="{{ route('home') }}"><img class="footer-logo" src="{{ asset('images/brand/surface-dark.png') }}" width="1448" height="1086" alt="Surface School of IT" loading="lazy"></a>
                <p>A little curiosity.<br>A world of possibilities.</p>
            </div>
            <div class="footer-links"><p class="footer-label">EXPLORE</p><a href="{{ route('courses.index') }}">Our courses</a><a href="{{ route('about') }}">About us</a><a href="{{ route('faqs') }}">Common questions</a><a href="{{ route('testimonials') }}">Testimonials</a><a href="{{ route('contact') }}">Contact us</a></div>
            <div class="footer-links"><p class="footer-label">YOUR NEXT STEP</p><a href="{{ route('applications.create') }}">Apply to a course</a><a href="{{ auth('applicant')->check() ? route('applicant.dashboard') : route('applicant.login') }}">Applicant portal</a><a href="{{ route('admissions.create') }}">Course inquiries</a><a href="{{ route('privacy') }}">Privacy notice</a>@if(!empty($siteContent['contact_email']))<a href="mailto:{{ $siteContent['contact_email'] }}">{{ $siteContent['contact_email'] }}</a>@endif @if(!empty($siteContent['contact_phone']))<a href="tel:{{ preg_replace('/[^+0-9]/','',$siteContent['contact_phone']) }}">{{ $siteContent['contact_phone'] }}</a>@endif @if(!empty($siteContent['contact_address']))<p class="footer-note">{{ $siteContent['contact_address'] }}</p>@else<p class="footer-note">Intake and campus details<br>will be confirmed before enrollment.</p>@endif</div>
        </div>
        <div class="wrap footer-bottom"><span>© {{ date('Y') }} Surface School of IT</span><span>Learning scenes are AI-generated illustrations.</span></div>
    </footer>
    <x-whatsapp-link floating />
</body>
</html>
