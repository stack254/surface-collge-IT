<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admissions\ResolveAdmissionsSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveAdmissionsSettingsRequest;
use App\Models\AdminActivity;
use App\Models\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdmissionsSettingsController extends Controller
{
    public function edit(ResolveAdmissionsSettings $settings): View
    {
        return view('admin.admissions-settings', ['settings' => $settings->defaults()]);
    }

    public function update(SaveAdmissionsSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['applications_enabled'] = $request->boolean('applications_enabled');
        $data['require_approved_documents'] = $request->boolean('require_approved_documents');
        $data['required_documents'] = array_values($data['required_documents'] ?? []);
        DB::transaction(function () use ($request, $data): void {
            $settings = SiteContent::updateOrCreate(['key' => 'admissions'], ['payload' => $data]);
            AdminActivity::record($request->user(), $settings, 'Updated admissions settings');
        });

        return back()->with('success', 'Admissions defaults saved. Existing applications and issued offers keep their saved requirements and terms.');
    }
}
