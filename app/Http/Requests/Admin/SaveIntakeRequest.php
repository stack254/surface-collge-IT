<?php

namespace App\Http\Requests\Admin;

use App\Models\Intake;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-admissions') ?? false;
    }

    public function rules(): array
    {
        $rules = ['course_id' => 'required|integer|exists:courses,id', 'name' => 'required|string|max:120', 'starts_on' => 'required|date', 'deadline_on' => 'required|date|before_or_equal:starts_on', 'schedule' => 'required|string|max:255', 'format' => ['required', Rule::in(['in_person', 'online', 'hybrid'])], 'capacity' => 'required|integer|min:1|max:10000', 'status' => ['required', Rule::in(Intake::STATUSES)], 'offer_deadline_on' => 'nullable|date|before_or_equal:starts_on', 'override_admissions' => 'nullable|boolean'];
        if ($this->boolean('override_admissions')) {
            $rules = [...$rules, ...SaveAdmissionsSettingsRequest::policyRules('policy.')];
        }

        return $rules;
    }
}
