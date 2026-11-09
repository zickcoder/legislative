<?php

namespace Tests\Feature;

use App\Models\Hearing;
use App\Models\HearingRegistration;
use App\Models\Issue;
use App\Models\PublicFeedback;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicFeedbackModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_feedback_uses_correct_table(): void
    {
        $feedback = new PublicFeedback();

        $this->assertSame(
            'public_feedbacks',
            $feedback->getTable()
        );
    }

    public function test_issue_feedback_relationship_works(): void
    {
        $issue = Issue::factory()->create();

        $feedback = PublicFeedback::factory()->create();

        $issue->feedbacks()->attach($feedback->id);

        $this->assertTrue(
            $issue->feedbacks->contains($feedback)
        );
    }

    public function test_feedback_issue_reverse_relationship_works(): void
    {
        $issue = Issue::factory()->create();

        $feedback = PublicFeedback::factory()->create();

        $feedback->issues()->attach($issue->id);

        $this->assertTrue(
            $feedback->issues->contains($issue)
        );
    }

    public function test_view_all_page_loads(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/public-feedback/view-all');

        $response->assertStatus(200);
    }
}