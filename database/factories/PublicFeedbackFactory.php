<?php

namespace Database\Factories;

use App\Models\Hearing;
use App\Models\HearingRegistration;
use App\Models\PublicFeedback;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PublicFeedback>
 */
class PublicFeedbackFactory extends Factory
{
    protected $model = PublicFeedback::class;

    public function definition(): array
    {
        $user = User::factory()->create();

        $hearing = Hearing::create([
            'title'              => fake()->sentence(4),
            'description'        => fake()->paragraph(),
            'legislative_matter' => fake()->sentence(3),
            'hearing_date'       => now()->addDays(5)->format('Y-m-d'),
            'start_time'         => '09:00:00',
            'end_time'           => '11:00:00',
            'venue'              => 'City Hall',
            'agenda'             => fake()->sentence(6),
            'status'             => 'scheduled',
            'created_by'         => $user->id,
        ]);

        $registration = HearingRegistration::create([
            'hearing_id'          => $hearing->id,
            'participant_name'    => fake()->name(),
            'participant_email'   => fake()->safeEmail(),
            'participant_type'    => 'public',
            'registration_status' => 'approved',
            'registered_at'       => now(),
            'approved_at'         => now(),
        ]);

        return [
            'hearing_id'              => $hearing->id,
            'hearing_registration_id' => $registration->id,
            'feedback_type'           => 'comment',
            'feedback_title'          => fake()->sentence(4),
            'stance'                  => 'support',
            'feedback_details'        => fake()->paragraph(),
            'created_by'              => $user->id,
        ];
    }
}
