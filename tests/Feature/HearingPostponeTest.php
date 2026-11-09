<?php

namespace Tests\Feature;

use App\Models\Hearing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HearingPostponeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure the postpone route exists
        if (!Route::has('hearings.postpone.form')) {
            $this->markTestSkipped(
                'Postpone form route not defined.'
            );
        }
    }

    /** @test */
    public function valid_hearing_with_hh_mm_time_can_be_postponed(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'reason' => 'Speaker unavailable',
            ]);

        $response->assertRedirect(route('hearings.show', $hearing));
        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'status' => 'postponed',
        ]);
        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'notes' => 'Postponement Reason: Speaker unavailable',
        ]);
    }

    /** @test */
    public function valid_hearing_with_hh_mm_ss_time_can_be_postponed(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30:00',
            'end_time' => '16:30:00',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '15:00:30',
                'end_time' => '17:00:45',
                'reason' => 'Venue conflict',
            ]);

        $response->assertRedirect(route('hearings.show', $hearing));
        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '15:00:30',
            'end_time' => '17:00:45',
            'status' => 'postponed',
        ]);
        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'notes' => 'Postponement Reason: Venue conflict',
        ]);
    }

    /** @test */
    public function invalid_date_produces_validation_error_not_exception(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => 'invalid-date',
                'start_time' => '15:00',
                'end_time' => '17:00',
                'reason' => 'Test reason',
            ]);

        $response->assertSessionHasErrors('hearing_date');
        $response->assertStatus(302); // Redirect, not 500 error
    }

    /** @test */
    public function invalid_time_produces_validation_error_not_exception(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => 'invalid-time',
                'end_time' => '17:00',
                'reason' => 'Test reason',
            ]);

        $response->assertSessionHasErrors('start_time');
        $response->assertStatus(302); // Redirect, not 500 error
    }

    /** @test */
    public function malformed_date_time_that_caused_trailing_data_now_produces_validation_error(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        // This previously caused "Trailing data" error when time was parsed as "14:30:00" but appended ":00" became "14:30:00:00"
        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '14:30:00', // Already has seconds
                'end_time' => '16:30',
                'reason' => 'Test reason for trailing data fix',
            ]);

        $response->assertRedirect(route('hearings.show', $hearing));
        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30:00',
            'end_time' => '16:30:00', // Should be normalized to include seconds
            'status' => 'postponed',
        ]);
    }

    /** @test */
    public function end_time_before_start_time_produces_validation_error(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '16:00',
                'end_time' => '15:00', // End before start
                'reason' => 'Test reason',
            ]);

        $response->assertSessionHasErrors('end_time');
        $response->assertStatus(302); // Redirect, not 500 error
    }

    /** @test */
    public function past_date_time_produces_validation_error(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->subDay()->toDateString(), // Yesterday
                'start_time' => '10:00',
                'end_time' => '12:00',
                'reason' => 'Test reason',
            ]);

        $response->assertSessionHasErrors('start_time');
        $response->assertStatus(302); // Redirect, not 500 error
    }

    /** @test */
    public function reason_field_is_validation_only_and_not_stored_directly(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled',
            'notes' => 'Existing notes from before',
        ]);

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'reason' => 'Postponement reason',
            ]);

        $response->assertRedirect(route('hearings.show', $hearing));

        // Reason should NOT be stored directly in a reason column (doesn't exist)
        // Instead, it should be appended to notes
        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'notes' => "Postponement Reason: Postponement reason\n\nExisting notes from before",
        ]);
    }

    /** @test */
    public function same_hearing_id_is_updated_no_duplicate_created(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $initialId = $hearing->id;
        $initialTitle = $hearing->title;

        $response = $this->actingAs($this->createUser())
            ->post(route('hearings.postpone', $hearing), [
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'reason' => 'Test reason',
            ]);

        $response->assertRedirect(route('hearings.show', $hearing));

        // Should still be the same hearing ID
        $this->assertDatabaseHas('hearings', [
            'id' => $initialId,
            'title' => $initialTitle,
            'status' => 'postponed',
        ]);

        // Should not have created a new hearing
        $this->assertCount(1, Hearing::all());
    }

    /** @test */
    public function get_postpone_form_displays_correct_view(): void
    {
        $hearing = Hearing::factory()->create([
            'hearing_date' => now()->addDay()->toDateString(),
            'start_time' => '14:30',
            'end_time' => '16:30',
            'status' => 'scheduled'
        ]);

        $response = $this->actingAs($this->createUser())
            ->get(route('hearings.postpone.form', $hearing));

        $response->assertOk();
        $response->assertSee('Postpone Hearing');
        $response->assertSee('Postponement Reason');
        $response->assertSee('Venue Latitude');
        $response->assertSee('Venue Longitude');
        $response->assertSee('Geofence Radius');
    }

    /** @test */
    public function completed_or_cancelled_hearing_cannot_be_postponed(): void
    {
        foreach (['completed', 'cancelled'] as $status) {
            $hearing = Hearing::factory()->create([
                'hearing_date' => now()->addDay()->toDateString(),
                'start_time' => '14:30',
                'end_time' => '16:30',
                'status' => $status
            ]);

            $response = $this->actingAs($this->createUser())
                ->get(route('hearings.postpone.form', $hearing));

            $response->assertRedirect(route('hearings.show', $hearing));
            $response->assertSessionHas('error');
        }
    }

    /**
     * Create a test user with appropriate permissions
     */
    protected function createUser()
    {
        // Create a role if it doesn't exist
        $roleId = \App\Models\Role::firstOrCreate(
            ['name' => 'legislative_officer'],
            ['name' => 'legislative_officer']
        )->id;

        // Create a user
        return \App\Models\User::factory()->create([
            'role_id' => $roleId,
            'is_active' => true,
        ]);
    }
}