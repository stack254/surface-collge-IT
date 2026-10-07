<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-content') ?? false;
    }

    public function rules(): array
    {
        return ['course_id' => 'required|integer|exists:courses,id', 'intake_id' => ['nullable', 'integer', Rule::exists('intakes', 'id')->where('course_id', $this->input('course_id'))], 'title' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('campaigns', 'slug')->ignore($this->route('campaign'))], 'headline' => 'required|string|max:500', 'body' => 'required|string|max:10000', 'is_published' => 'sometimes|boolean'];
    }
}
