<x-layout title="Ask about a course">
    <div class="wrap detail-page admissions-page">
        <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Course inquiries</span></nav>
        <div class="detail-grid">
            <div class="admissions-copy">
                <p class="eyebrow">A GOOD PLACE TO BEGIN</p><h1>Big plans.<br><em>Start here.</em></h1>
                <p class="intro">A new skill, a new direction, or just a few questions. Tell us what’s on your mind.</p>
                <div class="admission-steps"><div><span>01</span><p>Choose the course that interests you.</p></div><div><span>02</span><p>Share your goals and a way to reach you.</p></div><div><span>03</span><p>Confirm the details before enrolling.</p></div></div>
                <figure class="admissions-photo"><img src="{{ asset('images/practical-workspace.webp') }}" width="1536" height="1024" loading="lazy" alt="Illustrative workspace with a laptop and notebook"></figure>
                @if(config('college.demo'))<div class="preview-note"><strong>A note about this preview</strong><p>Use fictional contact details to try the form. Inquiries are saved for testing; no admissions email is sent.</p></div>@endif
            </div>
            <div class="form-card">
                @if(session('success'))
                    <div class="inquiry-confirmation" role="status" tabindex="-1" data-focus-target>
                        <span class="confirmation-icon" aria-hidden="true">✓</span><p class="eyebrow">FIRST STEP TAKEN</p><h2>Inquiry received.</h2><p>{{ session('success') }}</p><div class="confirmation-next"><h3>What happens next?</h3><p>{{ config('college.demo') ? 'Your sample inquiry is stored for testing. No email will be sent from this preview.' : 'Admissions can review your inquiry and contact you using the details you provided.' }}</p></div><a class="button" href="{{ route('courses.index') }}">Continue exploring <span aria-hidden="true">↗</span></a><a class="text-link" href="{{ route('admissions.create') }}">Send another inquiry</a>
                    </div>
                @else
                    <div class="form-heading"><p class="eyebrow">LET’S START A CONVERSATION</p><h2>Your course inquiry</h2><p>Fields marked <span aria-hidden="true">*</span> are required.</p></div>
                    @if($errors->any())<div class="error-summary" role="alert" tabindex="-1" data-focus-target><strong>Please check your details.</strong><ul>@foreach($errors->getMessages() as $field => $messages)<li><a href="#{{ $field }}">{{ $messages[0] }}</a></li>@endforeach</ul></div>@endif
                    @if($courses->isEmpty())
                        <div class="empty-state"><h3>Courses are being prepared.</h3><p>The inquiry form will be available once courses are published.</p><a class="text-link" href="{{ route('home') }}">Back to home →</a></div>
                    @else
                        <form method="post" action="{{ route('admissions.store') }}" data-inquiry-form>
                            @csrf
                            <div class="form-field"><label for="course_id">Course of interest *</label><select id="course_id" name="course_id" required @error('course_id') aria-invalid="true" aria-describedby="course_id-error" @enderror><option value="">Choose a course</option>@foreach($courses as $course)<option value="{{ $course->id }}" @selected((string) old('course_id', $selectedCourse === $course->slug ? $course->id : '') === (string) $course->id)>{{ $course->title }}</option>@endforeach</select>@error('course_id')<p class="field-error" id="course_id-error">{{ $message }}</p>@enderror</div>
                            <div class="form-field"><label for="name">Full name *</label><input id="name" name="name" autocomplete="name" maxlength="120" required placeholder="Your name" value="{{ old('name') }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>@error('name')<p class="field-error" id="name-error">{{ $message }}</p>@enderror</div>
                            <div class="form-field"><label for="email">Email address *</label><input id="email" type="email" name="email" autocomplete="email" maxlength="254" required placeholder="you@example.com" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<p class="field-error" id="email-error">{{ $message }}</p>@enderror</div>
                            <div class="form-field"><label for="phone">Phone number <span class="optional">(optional)</span></label><input id="phone" type="tel" name="phone" autocomplete="tel" maxlength="30" placeholder="e.g. +254 7XX XXX XXX" value="{{ old('phone') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>@error('phone')<p class="field-error" id="phone-error">{{ $message }}</p>@enderror</div>
                            <div class="form-field"><label for="message">What would you like to know? <span class="optional">(optional)</span></label><textarea id="message" name="message" maxlength="2000" rows="4" placeholder="Your goals, preferred schedule, or any questions…" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea><div class="field-hint"><span>A little context helps us understand your goals.</span><span data-character-count aria-hidden="true">0 / 2,000</span></div>@error('message')<p class="field-error" id="message-error">{{ $message }}</p>@enderror</div>
                            <div class="honeypot" aria-hidden="true"><label for="website">Leave this field empty</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
                            <label class="checkbox" for="consent"><input id="consent" type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-invalid="true" aria-describedby="consent-error" @enderror><span>I agree to have my details used to respond to this inquiry, as described in the <a href="{{ route('privacy') }}">privacy notice</a>.</span></label>@error('consent')<p class="field-error" id="consent-error">{{ $message }}</p>@enderror
                            <button class="button" type="submit"><span data-submit-label>{{ config('college.demo') ? 'Send sample inquiry' : 'Send inquiry' }}</span><span aria-hidden="true">↗</span></button>
                            <p class="form-reassurance">No payment. No commitment. Just a first step.</p>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-layout>
