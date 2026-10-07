@props(['values', 'prefix' => ''])
@php($field = fn ($key) => $prefix ? $prefix.'['.$key.']' : $key)
@php($oldPrefix = $prefix ? $prefix.'.' : '')
<input type="hidden" name="{{ $field('applications_enabled') }}" value="0"><label class="admin-checkbox"><input name="{{ $field('applications_enabled') }}" type="checkbox" value="1" @checked(old($oldPrefix.'applications_enabled',$values['applications_enabled']))>Accept new applications</label>
<p class="admin-hint">Turning off the college-wide switch pauses all online applications. Existing applicants retain access to their portals.</p>
<x-admin-field :name="$field('offer_valid_days')" label="Offer validity (days)" type="number" :value="$values['offer_valid_days']" required min="1" max="90" />
<p class="admin-hint">Offers expire after this many days or at the intake’s offer deadline, whichever comes first.</p>
<x-admin-field :name="$field('offer_terms')" label="Offer terms shown to the applicant" type="textarea" :value="$values['offer_terms']" required rows="5" maxlength="6000" />
<x-admin-field :name="$field('enrollment_instructions')" label="Enrollment instructions" type="textarea" :value="$values['enrollment_instructions']" required rows="4" maxlength="4000" />
<h3>Required documents</h3><p class="admin-hint">Up to five documents. Applicants may upload them with their application or later in the portal.</p>
<div data-repeat-list="required_documents" data-field-prefix="{{ $prefix }}">
@foreach(old($oldPrefix.'required_documents',$values['required_documents']) as $i=>$document)
    <div class="repeat-row"><x-admin-field :name="$field('required_documents').'['.$i.'][label]'" label="Document name" :value="$document['label']" required maxlength="120" /><x-admin-field :name="$field('required_documents').'['.$i.'][instructions]'" label="Instructions for the applicant" type="textarea" :value="$document['instructions']" required maxlength="1000" rows="3" /><button type="button" class="admin-link" data-remove-row>Remove requirement</button></div>
@endforeach
</div><button type="button" class="admin-button secondary" data-add-row="required_documents" hidden>Add required document +</button>
<input type="hidden" name="{{ $field('require_approved_documents') }}" value="0"><label class="admin-checkbox"><input name="{{ $field('require_approved_documents') }}" type="checkbox" value="1" @checked(old($oldPrefix.'require_approved_documents',$values['require_approved_documents']))>Require document approval before issuing an offer and confirming enrollment</label>
<p class="admin-hint">Requirements are saved when the application is created. Changing these defaults does not add new documents to existing applications.</p>
