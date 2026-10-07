<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function __invoke(Campaign $campaign): View
    {
        abort_unless($campaign->is_published && $campaign->course->is_published, 404);

        return view('campaigns.show', ['campaign' => $campaign->load(['course', 'intake'])]);
    }
}
