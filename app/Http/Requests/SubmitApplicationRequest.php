<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubmitApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = Auth::guard('applicant')->user()?->email ?? $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }

    public function rules(): array
    {
        return [
            'policy_fingerprint' => 'required|string|size:64',
            'required_uploads' => 'nullable|array|max:5', 'required_uploads.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:5120',
            'intake_id' => ['required', 'integer', Rule::exists('intakes', 'id')->where('status', 'open')],
            'name' => 'required|string|max:120', 'email' => 'required|email|max:254',
            'phone' => 'required|string|max:30', 'education' => ['required', Rule::in(['Secondary school', 'Certificate', 'Diploma', 'Degree', 'Other'])],
            'statement' => 'nullable|string|max:2000', 'consent' => 'accepted',
            'documents' => 'nullable|array|max:5', 'documents.*' => 'file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:5120',
            'website' => 'nullable|string|max:0',
        ];
    }
}
