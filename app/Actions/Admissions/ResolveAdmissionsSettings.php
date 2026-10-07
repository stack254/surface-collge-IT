<?php

namespace App\Actions\Admissions;

use App\Models\Intake;
use App\Models\SiteContent;

class ResolveAdmissionsSettings
{
    public function defaults(): array
    {
        return array_replace([
            'applications_enabled' => true,
            'required_documents' => [],
            'require_approved_documents' => false,
            'offer_valid_days' => 14,
            'offer_terms' => 'An offer is subject to the intake remaining open and a seat being available when you accept. Review the course, schedule, and fee before accepting. No payment is taken by accepting an offer.',
            'enrollment_instructions' => 'Admissions will confirm your student number, class arrangements, and payment instructions. Do not make a payment until the college has confirmed the details with you.',
        ], SiteContent::where('key', 'admissions')->first()?->payload ?? []);
    }

    public function handle(Intake $intake, ?array $defaults = null): array
    {
        $defaults ??= $this->defaults();
        $policy = array_replace($defaults, $intake->admissions_policy ?? []);
        $policy['applications_enabled'] = (bool) $defaults['applications_enabled'] && (bool) $policy['applications_enabled'];
        $policy['required_documents'] = array_values($policy['required_documents'] ?? []);

        return $policy;
    }

    public function fingerprint(array $policy): string
    {
        return hash('sha256', json_encode($policy, JSON_THROW_ON_ERROR));
    }
}
