<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\CollegeApplication;
use App\Models\Course;
use App\Models\Inquiry;
use App\Models\Intake;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $admissions = $request->user()->can('manage-admissions');

        return view('admin.dashboard', [
            'courseCount' => Course::count(), 'publishedCount' => Course::published()->count(),
            'newInquiries' => $admissions ? Inquiry::where('status', 'new')->count() : null,
            'pendingApplications' => $admissions ? CollegeApplication::whereIn('status', ['submitted', 'reviewed', 'offered'])->count() : null,
            'upcomingIntakes' => $admissions ? Intake::with('course')->where('starts_on', '>=', today())->orderBy('starts_on')->limit(5)->get() : collect(),
            'followUps' => $admissions ? Inquiry::with(['course', 'assignee'])->whereNotIn('status', ['closed'])->whereDate('follow_up_on', '<=', today())->orderBy('follow_up_on')->limit(8)->get() : collect(),
            'activities' => $request->user()->can('manage-staff') ? AdminActivity::with('actor')->latest('id')->limit(20)->get() : collect(),
        ]);
    }
}
