<?php

namespace Tests\Feature;

use App\Models\Hearing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestDebug extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_something(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $this->assertTrue(true);
    }
}
