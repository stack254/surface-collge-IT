@props(['floating' => false, 'message' => 'Hello Surface School of IT, I would like to ask about your courses.'])
@php($number = preg_replace('/\D/', '', config('college.whatsapp') ?: config('college.contact_phone')))
@if($number)
<a {{ $attributes->merge(['class' => $floating ? 'whatsapp-floating' : 'whatsapp-link']) }} href="https://wa.me/{{ $number }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener noreferrer" aria-label="Chat with Surface School of IT on WhatsApp (opens in a new tab)" @if($floating) data-whatsapp-trigger @endif>
<x-contact-icon name="whatsapp" /><span>Chat on WhatsApp</span>
</a>
@if($floating)
<section class="whatsapp-panel" id="whatsapp-panel" role="dialog" aria-labelledby="whatsapp-panel-title" data-whatsapp-panel hidden>
    <header class="whatsapp-panel-header">
        <span class="whatsapp-panel-avatar"><x-contact-icon name="whatsapp" /></span>
        <div><strong>Surface School of IT</strong><span>Talk to admissions on WhatsApp</span></div>
        <button class="whatsapp-panel-close" type="button" aria-label="Close WhatsApp panel" data-whatsapp-close>×</button>
    </header>
    <div class="whatsapp-panel-body">
        <div class="whatsapp-greeting"><h2 id="whatsapp-panel-title">Hi! How can we help?</h2><p>Tell us a little about yourself and what you’d like to know.</p></div>
        <form action="https://wa.me/{{ $number }}" method="get" target="_blank" rel="noopener noreferrer" data-whatsapp-form>
            <div class="form-field"><label for="whatsapp-name">Your name *</label><input id="whatsapp-name" autocomplete="name" maxlength="80" required placeholder="What should we call you?" data-whatsapp-name></div>
            <div class="form-field"><label for="whatsapp-question">Your question *</label><textarea id="whatsapp-question" maxlength="1000" rows="4" required placeholder="I’d like to ask about…" data-whatsapp-question></textarea></div>
            <input type="hidden" name="text" data-whatsapp-message>
            <button class="whatsapp-continue" type="submit"><x-contact-icon name="whatsapp" /><span>Continue on WhatsApp ↗</span></button>
            <p class="whatsapp-panel-note">Opens WhatsApp with your message prepared. Review it and press Send there to start the conversation.</p>
            <p class="whatsapp-panel-status" role="status" data-whatsapp-status></p>
        </form>
    </div>
</section>
@endif
@endif
