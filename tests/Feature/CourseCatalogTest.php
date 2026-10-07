<?php

namespace Tests\Feature;

use App\Models\Course;
use Database\Seeders\CourseSeeder;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CourseCatalogTest extends TestCase
{
    public function test_catalog_only_lists_published_courses(): void
    {
        Course::factory()->create(['title' => 'Web Foundations']);
        Course::factory()->draft()->create(['title' => 'Secret Draft']);
        $this->get('/courses')->assertSee('Web Foundations')->assertDontSee('Secret Draft');
    }

    public function test_filters_combine_search_and_subject(): void
    {
        Course::factory()->create(['title' => 'Web Foundations', 'subject' => 'Development']);
        Course::factory()->create(['title' => 'Web Design', 'subject' => 'Design']);
        Course::factory()->create(['title' => 'PHP Basics', 'subject' => 'Development']);
        $this->get('/courses?q=Web&subject=Development')->assertSee('Web Foundations')->assertDontSee('Web Design')->assertDontSee('PHP Basics');
    }

    public function test_empty_results_offer_a_way_back(): void
    {
        $this->get('/courses?q=NoMatch')->assertSee('No courses found.')->assertSee('View all courses');
    }

    public function test_course_page_shows_fee_and_curriculum(): void
    {
        $course = Course::factory()->create(['fee_kes' => 12000]);
        $this->get(route('courses.show', $course))->assertSee('KSh 12,000')->assertSee('Foundations')->assertSee(route('admissions.create', ['course' => $course->slug]), false);
    }

    public function test_draft_course_cannot_be_opened_directly(): void
    {
        $course = Course::factory()->draft()->create();
        $this->get(route('courses.show', $course))->assertNotFound();
    }

    public function test_course_content_is_html_escaped(): void
    {
        $course = Course::factory()->create(['title' => '<script>alert(1)</script>']);
        $this->get(route('courses.show', $course))->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_search_input_cannot_bypass_publication_filter(): void
    {
        Course::factory()->draft()->create(['title' => 'Hidden course']);
        $this->get('/courses?q='.urlencode("' OR 1=1 --"))->assertDontSee('Hidden course')->assertSee('No courses found.');
    }

    #[TestWith(['/courses?q[]=invalid'])]
    #[TestWith(['/courses?subject[]=invalid'])]
    public function test_invalid_filter_types_are_rejected(string $url): void
    {
        $this->getJson($url)->assertUnprocessable();
    }

    #[TestWith(['/about'])]
    #[TestWith(['/privacy'])]
    #[TestWith(['/admissions'])]
    public function test_public_information_pages_render(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public function test_demo_seed_is_repeatable_without_overwriting_edits(): void
    {
        config(['college.demo' => true]);
        $this->seed(CourseSeeder::class);
        Course::where('slug', 'cybersecurity-fundamentals')->update(['fee_kes' => 13000]);
        $this->seed(CourseSeeder::class);
        $this->assertDatabaseCount('courses', 7);
        $this->assertDatabaseHas('courses', ['slug' => 'cybersecurity-fundamentals', 'fee_kes' => 13000]);
    }

    public function test_demo_seed_is_refused_when_demo_mode_is_disabled(): void
    {
        config(['college.demo' => false]);
        $this->expectException(\LogicException::class);
        $this->seed(CourseSeeder::class);
    }

    public function test_homepage_shows_published_courses_and_subject_links(): void
    {
        Course::factory()->create(['title' => 'Visible Course', 'subject' => 'Design']);
        Course::factory()->draft()->create(['title' => 'Unpublished Course', 'subject' => 'Secret Subject']);

        $this->get('/')->assertSee('Visible Course')->assertDontSee('Unpublished Course')->assertDontSee('Secret Subject')->assertSee('students-collaborating.webp', false);
    }

    #[TestWith(['fee', ['Budget Course', 'Premium Course']])]
    #[TestWith(['duration', ['Premium Course', 'Budget Course']])]
    public function test_courses_sort_by_the_selected_measure(string $sort, array $expectedOrder): void
    {
        Course::factory()->create(['title' => 'Budget Course', 'fee_kes' => 5000, 'duration_weeks' => 12]);
        Course::factory()->create(['title' => 'Premium Course', 'fee_kes' => 25000, 'duration_weeks' => 4]);

        $this->get('/courses?sort='.$sort)->assertSeeInOrder($expectedOrder);
    }

    public function test_invalid_sort_is_rejected(): void
    {
        $this->getJson('/courses?sort=untrusted-column')->assertUnprocessable()->assertJsonValidationErrors('sort');
    }

    public function test_course_recommendations_do_not_expose_drafts(): void
    {
        $course = Course::factory()->create();
        Course::factory()->draft()->create(['title' => 'Private Course']);

        $this->get(route('courses.show', $course))->assertDontSee('Private Course');
    }

    public function test_faq_page_answers_common_admissions_questions(): void
    {
        $this->get('/faqs')->assertSee('When is the next intake?')->assertSee('Are the course fees final?');
    }

    public function test_missing_course_has_a_useful_recovery_page(): void
    {
        $this->get('/courses/does-not-exist')->assertNotFound()->assertSee('Explore courses')->assertSee('Back to home');
    }
}
