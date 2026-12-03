<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Issue>
 */
class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        return [
            'issue_reference' => 'ISS-' . strtoupper(fake()->unique()->bothify('####-????')),
            'status'          => 'open',
            'source'          => 'public_feedback',
            'created_by'      => User::factory(),
        ];
    }
}
