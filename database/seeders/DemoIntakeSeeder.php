<?php

namespace Database\Seeders;

use App\Actions\Admissions\ResolveAdmissionsSettings;
use App\Models\Course;
use App\Models\Intake;
use App\Models\SiteContent;
use Illuminate\Database\Seeder;

class DemoIntakeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! config('college.demo')) {
            $this->command?->warn('Sample intakes are only seeded in the local college preview.');

            return;
        }
        $starts = today()->addMonthNoOverflow()->startOfMonth()->next('Monday');
        foreach (Course::published()->get() as $course) {
            $name = 'Sample '.$starts->format('F Y').' intake';
            if (Intake::where('course_id', $course->id)->where('is_demo', true)->where('name', $name)->exists()) {
                continue;
            }
            $intake = new Intake(['course_id' => $course->id, 'name' => $name,
                'starts_on' => $starts, 'deadline_on' => $starts->copy()->subDays(7),
                'offer_deadline_on' => $starts->copy()->subDay(),
                'schedule' => 'Sample schedule · Mon, Wed, Fri · 17:00–19:00 EAT',
                'format' => 'online', 'capacity' => 20, 'status' => 'open',
            ]);
            $intake->is_demo = true;
            $intake->save();
        }
        $defaults = app(ResolveAdmissionsSettings::class)->defaults();
        SiteContent::firstOrCreate(['key' => 'admissions'], ['payload' => [
            ...$defaults,
            'required_documents' => [['label' => 'Education certificate (sample)', 'instructions' => 'For this local preview, provide a fictional PDF or image. You may upload it now or later in your applicant portal. Do not use real personal documents.']],
            'require_approved_documents' => true,
            'offer_terms' => 'Sample offer terms for the college preview. Review the course, sample timetable, and stated fee. Acceptance reserves a seat only while the intake is open, the offer has not expired, and a seat remains. Admissions confirms enrollment separately. No payment is taken when you accept.',
            'enrollment_instructions' => 'Sample enrollment instructions: check your student number and fee balance in the portal. Admissions would confirm the class link, learning materials, and verified payment instructions before classes begin. Do not make a real payment in this preview.',
        ]]);
        $this->command?->info('Clearly labeled sample intakes are ready. Existing intake and admissions settings records were preserved.');
    }
}
