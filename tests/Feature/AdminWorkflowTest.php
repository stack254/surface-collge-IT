<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CollegeApplication;
use App\Models\Course;
use App\Models\Inquiry;
use App\Models\Intake;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    private function coursePayload(): array
    {
        return ['title' => 'Practical Networks', 'slug' => 'practical-networks', 'subject' => 'Networking', 'summary' => 'Build useful network skills.', 'description' => 'A practical introduction to networks.', 'duration_weeks' => 6, 'fee_kes' => 9000, 'curriculum' => [['title' => 'Network basics', 'description' => 'Understand network foundations.']], 'is_published' => 0];
    }

    #[TestWith(['/admin/courses'])]
    #[TestWith(['/admin/courses/create'])]
    #[TestWith(['/admin/inquiries'])]
    #[TestWith(['/admin/intakes'])]
    #[TestWith(['/admin/intakes/create'])]
    #[TestWith(['/admin/applications'])]
    #[TestWith(['/admin/applications/create'])]
    #[TestWith(['/admin/content'])]
    #[TestWith(['/admin/campaigns'])]
    #[TestWith(['/admin/campaigns/create'])]
    #[TestWith(['/admin/staff'])]
    #[TestWith(['/admin/account'])]
    public function test_owner_screens_render(string $path): void
    {
        $owner = User::factory()->staff()->create();

        $this->actingAs($owner)->get($path)->assertOk();
    }

    public function test_course_changes_are_saved_audited_and_previewable(): void
    {
        $owner = User::factory()->staff()->create();

        $this->actingAs($owner)->post('/admin/courses', $this->coursePayload())->assertRedirect('/admin/courses/practical-networks/edit');
        $this->assertDatabaseHas('courses', ['slug' => 'practical-networks', 'is_published' => false]);
        $this->assertDatabaseHas('admin_activities', ['user_id' => $owner->id, 'action' => 'Saved course']);
        $this->get('/courses/practical-networks')->assertNotFound();
        $this->get('/admin/courses/practical-networks/preview')->assertSee('Staff preview')->assertSee('Network basics');
    }

    public function test_invalid_courses_do_not_save_or_create_activity(): void
    {
        $owner = User::factory()->staff()->create();
        $payload = $this->coursePayload();
        $payload['fee_kes'] = -1;
        $payload['curriculum'] = [];

        $this->actingAs($owner)->post('/admin/courses', $payload)->assertSessionHasErrors(['fee_kes', 'curriculum']);
        $this->assertDatabaseCount('courses', 0);
        $this->assertDatabaseCount('admin_activities', 0);
    }

    public function test_course_images_are_stored_with_generated_names(): void
    {
        Storage::fake('public');
        $owner = User::factory()->staff()->create();
        $payload = $this->coursePayload();
        $payload['image'] = UploadedFile::fake()->image('lesson.jpg');
        $payload['image_path'] = 'untrusted.php';

        $this->actingAs($owner)->post('/admin/courses', $payload)->assertSessionHasNoErrors();
        $course = Course::firstOrFail();
        $this->assertNotSame('untrusted.php', $course->image_path);
        Storage::disk('public')->assertExists($course->image_path);
    }

    public function test_inquiry_notes_and_assignment_are_private_and_audited(): void
    {
        $staff = User::factory()->staff('admissions')->create();
        $inquiry = Inquiry::factory()->create();

        $this->actingAs($staff)->put('/admin/inquiries/'.$inquiry->id, ['status' => 'contacted', 'assigned_to' => $staff->id, 'follow_up_on' => '2027-01-15', 'note' => '<script>private note</script>'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'status' => 'contacted', 'assigned_to' => $staff->id]);
        $this->assertDatabaseHas('staff_notes', ['user_id' => $staff->id, 'body' => '<script>private note</script>']);
        $this->get('/admin/inquiries/'.$inquiry->id)->assertSee('<script>private note</script>')->assertDontSee('<script>private note</script>', false);
        $this->get('/')->assertDontSee('private note');
    }

    public function test_only_admissions_staff_can_be_assigned_inquiries(): void
    {
        $owner = User::factory()->staff()->create();
        $editor = User::factory()->staff('editor')->create();
        $inquiry = Inquiry::factory()->create();

        $this->actingAs($owner)->put('/admin/inquiries/'.$inquiry->id, ['status' => 'contacted', 'assigned_to' => $editor->id])->assertSessionHasErrors('assigned_to');
        $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'status' => 'new']);
    }

    public function test_inquiry_conversion_keeps_the_learners_details_and_does_not_reserve_a_seat(): void
    {
        $staff = User::factory()->staff('admissions')->create();
        $inquiry = Inquiry::factory()->create();
        $intake = Intake::factory()->for($inquiry->course)->create();

        $this->actingAs($staff)->post('/admin/applications', ['inquiry_id' => $inquiry->id, 'intake_id' => $intake->id, 'name' => 'Injected name', 'status' => 'accepted'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('college_applications', ['inquiry_id' => $inquiry->id, 'name' => $inquiry->name, 'status' => 'submitted']);
        $this->assertSame(0, $intake->applications()->where('status', 'accepted')->count());
    }

    public function test_an_inquiry_cannot_be_converted_to_another_courses_intake(): void
    {
        $staff = User::factory()->staff()->create();
        $inquiry = Inquiry::factory()->create();
        $intake = Intake::factory()->create();

        $this->actingAs($staff)->post('/admin/applications', ['inquiry_id' => $inquiry->id, 'intake_id' => $intake->id])->assertSessionHasErrors('intake_id');
        $this->assertDatabaseCount('college_applications', 0);
    }

    public function test_application_review_steps_cannot_be_skipped(): void
    {
        $owner = User::factory()->staff()->create();
        $application = CollegeApplication::factory()->create();

        $this->actingAs($owner)->put('/admin/applications/'.$application->id, ['status' => 'accepted'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('college_applications', ['id' => $application->id, 'status' => 'submitted']);
        $this->assertDatabaseCount('admin_activities', 0);
    }

    public function test_acceptance_is_refused_when_an_intake_is_full(): void
    {
        $owner = User::factory()->staff()->create();
        $intake = Intake::factory()->create(['capacity' => 1]);
        CollegeApplication::factory()->for($intake)->create(['status' => 'accepted']);
        $application = CollegeApplication::factory()->for($intake)->create(['status' => 'offered']);

        $this->actingAs($owner)->put('/admin/applications/'.$application->id, ['status' => 'accepted', 'note' => 'Should not be saved'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('college_applications', ['id' => $application->id, 'status' => 'offered']);
        $this->assertDatabaseCount('staff_notes', 0);
    }

    public function test_acceptance_is_refused_for_a_closed_intake(): void
    {
        $owner = User::factory()->staff()->create();
        $intake = Intake::factory()->create(['status' => 'closed']);
        $application = CollegeApplication::factory()->for($intake)->create(['status' => 'offered']);

        $this->actingAs($owner)->put('/admin/applications/'.$application->id, ['status' => 'accepted'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('college_applications', ['id' => $application->id, 'status' => 'offered']);
    }

    public function test_acceptance_and_withdrawal_update_the_seat_count(): void
    {
        $owner = User::factory()->staff()->create();
        $application = CollegeApplication::factory()->create(['status' => 'offered']);

        $this->actingAs($owner)->put('/admin/applications/'.$application->id, ['status' => 'accepted'])->assertSessionHasNoErrors();
        $this->assertSame(1, $application->intake->applications()->where('status', 'accepted')->count());
        $this->put('/admin/applications/'.$application->id, ['status' => 'withdrawn'])->assertSessionHasNoErrors();
        $this->assertSame(0, $application->intake->applications()->where('status', 'accepted')->count());
    }

    public function test_intake_capacity_cannot_be_lowered_below_accepted_students(): void
    {
        $owner = User::factory()->staff()->create();
        $intake = Intake::factory()->create(['capacity' => 2]);
        CollegeApplication::factory()->count(2)->for($intake)->create(['status' => 'accepted']);
        $data = $intake->toArray();
        $data['starts_on'] = $intake->starts_on->toDateString();
        $data['deadline_on'] = $intake->deadline_on->toDateString();
        $data['capacity'] = 1;

        $this->actingAs($owner)->put('/admin/intakes/'.$intake->id, $data)->assertSessionHasErrors('capacity');
        $this->assertDatabaseHas('intakes', ['id' => $intake->id, 'capacity' => 2]);
    }

    public function test_public_intakes_exclude_drafts_closed_and_expired_dates(): void
    {
        $this->freezeTime();
        $course = Course::factory()->create();
        Intake::factory()->for($course)->create(['name' => 'Visible intake']);
        Intake::factory()->for($course)->create(['name' => 'Private draft intake', 'status' => 'draft']);
        Intake::factory()->for($course)->create(['name' => 'Closed intake', 'status' => 'closed']);
        Intake::factory()->for($course)->create(['name' => 'Expired intake', 'deadline_on' => today()->subDay()]);

        $this->get(route('courses.show', $course))->assertSee('Visible intake')->assertDontSee('Private draft intake')->assertDontSee('Closed intake')->assertDontSee('Expired intake');
    }

    public function test_website_content_changes_are_visible_and_escaped(): void
    {
        $editor = User::factory()->staff('editor')->create();

        $this->actingAs($editor)->put('/admin/content', ['homepage_heading' => '<script>New heading</script>', 'homepage_intro' => 'A new opening paragraph.', 'faqs' => [['question' => 'A custom question?', 'answer' => 'A custom answer.']]])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('<script>New heading</script>')->assertDontSee('<script>New heading</script>', false)->assertSee('A new opening paragraph.');
        $this->get('/faqs')->assertSee('A custom question?')->assertSee('A custom answer.');
        $this->assertDatabaseHas('admin_activities', ['action' => 'Updated website content']);
    }

    public function test_featured_courses_never_expose_drafts(): void
    {
        $published = Course::factory()->create(['title' => 'Visible featured course']);
        $draft = Course::factory()->draft()->create(['title' => 'Private featured course']);
        SiteContent::create(['key' => 'website', 'payload' => ['featured_courses' => [$published->id, $draft->id]]]);

        $this->get('/')->assertSee('Visible featured course')->assertDontSee('Private featured course');
    }

    public function test_campaigns_require_both_campaign_and_course_publication(): void
    {
        $campaign = Campaign::factory()->create();

        $this->get(route('campaigns.show', $campaign))->assertNotFound();
        $campaign->update(['is_published' => true]);
        $this->get(route('campaigns.show', $campaign))->assertSee('Build your next skill');
        $campaign->course->update(['is_published' => false]);
        $this->get(route('campaigns.show', $campaign))->assertNotFound();
    }

    public function test_campaign_intake_must_match_its_course(): void
    {
        $owner = User::factory()->staff()->create();
        $course = Course::factory()->create();
        $intake = Intake::factory()->create();

        $this->actingAs($owner)->post('/admin/campaigns', ['course_id' => $course->id, 'intake_id' => $intake->id, 'title' => 'Campaign', 'slug' => 'campaign', 'headline' => 'New course', 'body' => 'Course details.'])->assertSessionHasErrors('intake_id');
        $this->assertDatabaseCount('campaigns', 0);
    }

    public function test_an_intake_used_by_a_campaign_cannot_move_to_another_course(): void
    {
        $owner = User::factory()->staff()->create();
        $intake = Intake::factory()->create();
        Campaign::factory()->create(['course_id' => $intake->course_id, 'intake_id' => $intake->id]);
        $otherCourse = Course::factory()->create();
        $data = $intake->toArray();
        $data['starts_on'] = $intake->starts_on->toDateString();
        $data['deadline_on'] = $intake->deadline_on->toDateString();
        $data['course_id'] = $otherCourse->id;

        $this->actingAs($owner)->put('/admin/intakes/'.$intake->id, $data)->assertSessionHasErrors('course_id');
        $this->assertDatabaseHas('intakes', ['id' => $intake->id, 'course_id' => $intake->course_id]);
    }
}
