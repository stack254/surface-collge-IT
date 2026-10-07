@if(!empty($siteContent['faqs']))
<div class="faq-list">@foreach($siteContent['faqs'] as $faq)<details><summary>{{ $faq['question'] }}<span aria-hidden="true">+</span></summary><p>{{ $faq['answer'] }}</p></details>@endforeach</div>
@else
<div class="faq-list">
    <details><summary>Do I need previous experience?<span aria-hidden="true">+</span></summary><p>The catalog includes introductory and more technical courses. Tell us your current experience in your inquiry so the entry requirements can be checked before you enroll.</p></details>
    <details><summary>When is the next intake?<span aria-hidden="true">+</span></summary><p>Dates and class schedules are still being confirmed for this college preview. Ask about your preferred course to find out what information is available. No seats can be reserved through this preview.</p></details>
    <details><summary>Are the course fees final?<span aria-hidden="true">+</span></summary><p>The fees shown are sample one-time course fees from the website plan. Confirm the final fee, included materials and any additional charges with admissions before making a payment.</p></details>
    <details><summary>Will I receive a certificate?<span aria-hidden="true">+</span></summary><p>Certificate arrangements and completion requirements will be confirmed before enrollment. This preview does not claim accreditation or recognition by an awarding body.</p></details>
    <details><summary>Can I learn online or attend in person?<span aria-hidden="true">+</span></summary><p>Delivery format and campus details are still to be confirmed. Include your preference in your inquiry so you can check that the course will work for you.</p></details>
    <details><summary>What happens when I send an inquiry?<span aria-hidden="true">+</span></summary><p>Your course choice and contact details are saved for review. An inquiry does not confirm admission or require payment. For this preview, use fictional details; no admissions email is sent.</p></details>
</div>

@endif
