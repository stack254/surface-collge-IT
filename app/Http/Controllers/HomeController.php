<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\SiteContent;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = SiteContent::where('key', 'website')->first()?->payload['featured_courses'] ?? [];
        $query = Course::published();
        if ($featured !== []) {
            $query->whereIn('id', $featured);
        }

        return view('home', [
            'courses' => $query->orderBy('id')->limit(3)->get(),
            'subjects' => Course::published()->select('subject')->distinct()->orderBy('subject')->pluck('subject'),
            'courseCount' => Course::published()->count(),
        ]);
    }
}
