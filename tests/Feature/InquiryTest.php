<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Inquiry;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InquiryTest extends TestCase
{
    public function test_valid_inquiry_is_saved_without_accepting_an_injected_status(): void
    {
        $this->freezeTime();
        $course = Course::factory()->create();
        $this->post('/admissions', ['course_id' => $course->id, 'name' => 'Sample Learner', 'email' => 'learner@example.test', 'phone' => '+254 700 000000', 'message' => 'When is the next intake?', 'consent' => '1', 'status' => 'approved'])
            ->assertRedirectToRoute('admissions.create')->assertSessionHas('success');
        $this->assertDatabaseHas('inquiries', ['course_id' => $course->id, 'name' => 'Sample Learner', 'email' => 'learner@example.test', 'phone' => '+254 700 000000', 'message' => 'When is the next intake?', 'status' => 'new', 'consented_at' => now()->toDateTimeString()]);
    }

    public function test_required_fields_are_validated_without_saving(): void
    {
        $this->post('/admissions', [])->assertSessionHasErrors(['course_id', 'name', 'email', 'consent']);
        $this->assertDatabaseCount('inquiries', 0);
    }

    #[TestWith(['email', 'not-an-email'])]
    #[TestWith(['consent', '0'])]
    #[TestWith(['phone', 'not-a-number'])]
    #[TestWith(['website', 'spam.example'])]
    #[TestWith(['course_id', 99999])]
    #[TestWith(['name', ['unexpected']])]
    public function test_invalid_inquiry_values_are_rejected(string $field, mixed $value): void
    {
        $course = Course::factory()->create();
        $payload = ['course_id' => $course->id, 'name' => 'Sample Learner', 'email' => 'learner@example.test', 'consent' => '1'];
        $payload[$field] = $value;
        $this->post('/admissions', $payload)->assertSessionHasErrors($field);
        $this->assertDatabaseCount('inquiries', 0);
    }

    #[TestWith(['name', 121])]
    #[TestWith(['message', 2001])]
    #[TestWith(['phone', 31])]
    public function test_oversized_fields_are_rejected(string $field, int $length): void
    {
        $course = Course::factory()->create();
        $payload = ['course_id' => $course->id, 'name' => 'Sample Learner', 'email' => 'learner@example.test', 'consent' => '1'];
        $payload[$field] = str_repeat('a', $length);
        $this->post('/admissions', $payload)->assertSessionHasErrors($field);
        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_draft_courses_cannot_receive_inquiries(): void
    {
        $course = Course::factory()->draft()->create();
        $this->post('/admissions', ['course_id' => $course->id, 'name' => 'Sample Learner', 'email' => 'learner@example.test', 'consent' => '1'])->assertSessionHasErrors('course_id');
        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_optional_fields_can_be_omitted(): void
    {
        $course = Course::factory()->create();
        $this->post('/admissions', ['course_id' => $course->id, 'name' => 'Sample Learner', 'email' => 'learner@example.test', 'consent' => '1'])->assertSessionHasNoErrors()->assertRedirectToRoute('admissions.create');
        $this->assertDatabaseHas('inquiries', ['email' => 'learner@example.test', 'phone' => null, 'message' => null]);
    }

    public function test_repeated_submissions_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admissions', []);
        }
        $this->post('/admissions', [])->assertTooManyRequests();
        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_personal_details_are_not_in_model_serialization(): void
    {
        $inquiry = Inquiry::factory()->create();
        $this->assertArrayNotHasKey('email', $inquiry->toArray());
        $this->assertArrayNotHasKey('phone', $inquiry->toArray());
        $this->assertArrayNotHasKey('name', $inquiry->toArray());
        $this->assertArrayNotHasKey('message', $inquiry->toArray());
    }
}
