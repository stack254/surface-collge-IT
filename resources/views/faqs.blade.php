<x-layout title="Common questions">
    <section class="wrap catalog-intro"><nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Common questions</span></nav><p class="eyebrow">BEFORE YOUR NEXT STEP</p><h1>A little <em>clarity.</em></h1><p class="intro">Choosing what to learn is a big decision.<br>Here are the details to help you get started.</p></section>
    <section class="wrap faq-page"><div class="faq-page-note"><span aria-hidden="true">✳</span><h3>Still wondering about something?</h3><p>Ask your question in a course inquiry. You can share your goals and find out which details need to be confirmed.</p><a class="text-link" href="{{ route('admissions.create') }}">Ask us a question ↗</a></div><x-faq-list /></section>
    <x-help-banner />
</x-layout>
