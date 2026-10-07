<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCampaignRequest;
use App\Models\AdminActivity;
use App\Models\Campaign;
use App\Models\Course;
use App\Models\Intake;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        return view('admin.campaigns.index', ['campaigns' => Campaign::with(['course', 'intake'])->latest('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('admin.campaigns.form', ['campaign' => new Campaign, 'courses' => Course::orderBy('title')->get(), 'intakes' => Intake::with('course')->orderByDesc('starts_on')->get()]);
    }

    public function edit(Campaign $campaign): View
    {
        return view('admin.campaigns.form', ['campaign' => $campaign, 'courses' => Course::orderBy('title')->get(), 'intakes' => Intake::with('course')->orderByDesc('starts_on')->get()]);
    }

    public function store(SaveCampaignRequest $request): RedirectResponse
    {
        return $this->save($request, new Campaign);
    }

    public function update(SaveCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        return $this->save($request, $campaign);
    }

    private function save(SaveCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        DB::transaction(function () use ($request, $campaign): void {
            $campaign->fill([...$request->validated(), 'is_published' => $request->boolean('is_published')])->save();
            AdminActivity::record($request->user(), $campaign, 'Saved campaign');
        });

        return redirect()->route('admin.campaigns.edit', $campaign)->with('success', 'Campaign saved.');
    }

    public function preview(Campaign $campaign): View
    {
        return view('campaigns.show', ['campaign' => $campaign->load(['course', 'intake']), 'staffPreview' => true]);
    }
}
