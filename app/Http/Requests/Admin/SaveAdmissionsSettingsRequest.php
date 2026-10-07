<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveAdmissionsSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-staff') ?? false;
    }

    public function rules(): array
    {
        return self::policyRules();
    }

    public static function policyRules(string $prefix = ''): array
    {
        return [
            $prefix.'applications_enabled' => 'required|boolean',
            $prefix.'require_approved_documents' => 'required|boolean',
            $prefix.'offer_valid_days' => 'required|integer|min:1|max:90',
            $prefix.'offer_terms' => 'required|string|max:6000',
            $prefix.'enrollment_instructions' => 'required|string|max:4000',
            $prefix.'required_documents' => 'nullable|array|max:5',
            $prefix.'required_documents.*' => 'array:label,instructions',
            $prefix.'required_documents.*.label' => 'required|string|max:120|distinct:ignore_case',
            $prefix.'required_documents.*.instructions' => 'required|string|max:1000',
        ];
    }
}
