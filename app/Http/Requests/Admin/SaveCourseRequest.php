<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-courses') ?? false;
    }

    public function rules(): array
    {
        return ['title' => 'required|string|max:255', 'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('courses', 'slug')->ignore($this->route('course'))], 'subject' => 'required|string|max:100', 'summary' => 'required|string|max:500', 'description' => 'required|string|max:10000', 'duration_weeks' => 'required|integer|min:1|max:260', 'fee_kes' => 'required|integer|min:0|max:10000000', 'curriculum' => 'required|array|min:1|max:30', 'curriculum.*' => 'required|array:title,description', 'curriculum.*.title' => 'required|string|max:160', 'curriculum.*.description' => 'required|string|max:1000', 'requirements' => 'nullable|string|max:4000', 'is_published' => 'sometimes|boolean', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096', 'image_alt' => 'nullable|string|max:160'];
    }
}
