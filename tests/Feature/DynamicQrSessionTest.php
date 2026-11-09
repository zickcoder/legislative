<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\HearingRegistration;
use App\Services\DynamicQrSessionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DynamicQrSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('hearings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('legislative_matter')->nullable();
            $table->date('hearing_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('venue')->nullable();
            $table->string('status')->default('scheduled');
            $table->decimal('venue_latitude', 10, 8)->nullable();
            $table->decimal('venue_longitude', 11, 8)->nullable();
            $table->integer('geofence_radius')->nullable();
            $table->text('agenda')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('stakeholders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('organization')->nullable();
            $table->string('status')->default('active');
        });

        Schema::create('hearing_registrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hearing_id');
            $table->unsignedBigInteger('stakeholder_id')->nullable();
            $table->string('participant_name');
            $table->string('participant_email');
            $table->string('participant_phone')->nullable();
            $table->string('organization')->nullable();
            $table->string('participant_type');
            $table->string('registration_status');
            $table->timestamp('registered_at');
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('hearing_invitations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hearing_id');
            $table->unsignedBigInteger('stakeholder_id');
            $table->string('token_hash');
            $table->timestamp('token_expires_at');
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->string('invitation_status');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('dynamic_qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hearing_id');
            $table->string('session_type');
            $table->string('token', 64)->unique();
            $table->boolean('is_active')->default(false);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['hearing_id', 'session_type']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hearing_id');
            $table->unsignedBigInteger('hearing_registration_id');
            $table->string('status')->nullable();
            $table->string('attendance_timing')->nullable();
            $table->timestamp('check_in_at')->nullable();
            $table->timestamp('check_out_at')->nullable();
            $table->string('check_in_type')->nullable();
            $table->string('check_out_type')->nullable();
            $table->string('checkout_state')->nullable();
            $table->timestamp('checkout_authorized_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('dynamic_qr_sessions');
        Schema::dropIfExists('hearing_invitations');
        Schema::dropIfExists('hearing_registrations');
        Schema::dropIfExists('stakeholders');
        Schema::dropIfExists('hearings');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');

        parent::tearDown();
    }

    public function test_authorized_staff_can_start_a_hearing_check_in_session(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));

        $response = $this->post(route('hearings.check-in-qr.start', $hearingId));

        $response->assertRedirect(route('hearings.show', $hearingId));
        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_user_cannot_start_a_check_in_session(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('public_participant'));

        $this->post(route('hearings.check-in-qr.start', $hearingId))
            ->assertForbidden();

        $this->assertDatabaseCount('dynamic_qr_sessions', 0);
    }

    public function test_authorized_staff_can_start_an_independent_check_out_session(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));

        $this->post(route('hearings.check-out-qr.start', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $session = DB::table('dynamic_qr_sessions')->first();
        $this->assertSame($hearingId, (int) $session->hearing_id);
        $this->assertSame('check_out', $session->session_type);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $session->token);
        $this->assertTrue((bool) $session->is_active);
        $this->assertGreaterThan(now()->timestamp, strtotime($session->expires_at));
        $this->assertDatabaseCount('dynamic_qr_sessions', 1);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_unauthorized_user_cannot_start_check_out_session(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('public_participant'));

        $this->post(route('hearings.check-out-qr.start', $hearingId))
            ->assertForbidden();

        $this->assertDatabaseCount('dynamic_qr_sessions', 0);
    }

    public function test_check_out_session_state_is_scoped_to_hearing_and_session_type(): void
    {
        $hearingId = $this->createHearing();
        $otherHearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('legislative_officer'));
        $this->post(route('hearings.check-out-qr.start', $hearingId));

        $session = DB::table('dynamic_qr_sessions')->first();
        $this->getJson(route('hearings.check-out-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('session.session_type', 'check_out')
            ->assertJsonPath('session.token', $session->token);
        $this->getJson(route('hearings.check-out-qr.show', $otherHearingId))
            ->assertOk()
            ->assertJsonPath('is_active', false)
            ->assertJsonPath('session', null);
        $this->getJson(route('hearings.check-in-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', false)
            ->assertJsonPath('session', null);
        $this->assertDatabaseMissing('dynamic_qr_sessions', [
            'hearing_id' => $otherHearingId,
            'session_type' => 'check_out',
        ]);
    }

    public function test_check_in_and_check_out_sessions_can_be_active_independently(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));

        $this->post(route('hearings.check-in-qr.start', $hearingId));
        $checkInToken = DB::table('dynamic_qr_sessions')
            ->where('session_type', 'check_in')
            ->value('token');
        $this->post(route('hearings.check-out-qr.start', $hearingId));
        $checkOutToken = DB::table('dynamic_qr_sessions')
            ->where('session_type', 'check_out')
            ->value('token');

        $this->assertDatabaseCount('dynamic_qr_sessions', 2);
        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'token' => $checkInToken,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_out',
            'token' => $checkOutToken,
            'is_active' => true,
        ]);

        $this->post(route('hearings.check-out-qr.end', $hearingId));
        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'token' => $checkInToken,
            'is_active' => true,
        ]);
    }

    public function test_check_out_session_expires_after_its_short_lifetime(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-out-qr.start', $hearingId));

        Carbon::setTestNow(now()->addMinutes(
            DynamicQrSessionService::TOKEN_LIFETIME_MINUTES + 1
        ));

        $this->getJson(route('hearings.check-out-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', false)
            ->assertJsonPath('session', null);
    }

    public function test_check_out_refresh_replaces_token_and_keeps_session_scope(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-out-qr.start', $hearingId));
        $oldToken = DB::table('dynamic_qr_sessions')->value('token');

        $this->post(route('hearings.check-out-qr.refresh', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $session = DB::table('dynamic_qr_sessions')->first();
        $this->assertNotSame($oldToken, $session->token);
        $this->assertSame($hearingId, (int) $session->hearing_id);
        $this->assertSame('check_out', $session->session_type);
        $this->assertTrue((bool) $session->is_active);
        $this->assertGreaterThan(now()->timestamp, strtotime($session->expires_at));

        $this->getJson(route('hearings.check-out-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('session.token', $session->token)
            ->assertJsonPath('session.session_type', 'check_out');
        $this->assertDatabaseCount('dynamic_qr_sessions', 1);
    }

    public function test_ending_check_out_only_deactivates_its_session(): void
    {
        $hearingId = $this->createHearing();
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $this->insertAttendance($registrationId, $hearingId, 'late', 'manual', now());
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-out-qr.start', $hearingId));
        $checkOutToken = DB::table('dynamic_qr_sessions')->value('token');

        $this->post(route('hearings.check-out-qr.end', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_out',
            'token' => $checkOutToken,
            'is_active' => false,
        ]);
        $this->assertDatabaseCount('dynamic_qr_sessions', 1);
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => 'present',
            'attendance_timing' => 'late',
            'check_in_type' => 'manual',
            'checkout_state' => 'pending',
        ]);
    }

    public function test_repeated_check_out_start_keeps_only_one_active_session_for_hearing(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));

        $this->post(route('hearings.check-out-qr.start', $hearingId));
        $firstToken = DB::table('dynamic_qr_sessions')->value('token');
        $this->post(route('hearings.check-out-qr.start', $hearingId));

        $this->assertDatabaseCount('dynamic_qr_sessions', 1);
        $this->assertSame(1, DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_out')
            ->where('is_active', true)
            ->count());
        $this->assertNotSame($firstToken, DB::table('dynamic_qr_sessions')->value('token'));
    }

    public function test_hearing_page_displays_check_out_qr_scan_url_not_participant_identity(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-out-qr.start', $hearingId));
        $session = DB::table('dynamic_qr_sessions')->first();

        $this->get(route('hearings.show', $hearingId))
            ->assertOk()
            ->assertSee('Check-Out QR')
            ->assertSee('End Check-Out')
            ->assertSee('Refresh QR')
            ->assertSee('Check-Out')
            ->assertSee(url('/attendance/check-out/scan/' . $session->token), false)
            ->assertDontSee('attendance_hearing_registration_ids');
    }

    public function test_valid_check_out_qr_and_checked_in_participant_is_ready_without_writing_attendance(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckOutScanContext();
        $before = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->first();

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertOk()
            ->assertSee('Ready for Check-Out')
            ->assertSee('Check-Out Hearing')
            ->assertSee('Checkout Participant')
            ->assertSee('Check-in time')
            ->assertSee('Not recorded')
            ->assertSee('Check Out')
            ->assertDontSee('Complete Check-Out');

        $after = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->first();
        $this->assertEquals($before, $after);
        $this->assertSame($hearingId, (int) $after->hearing_id);
        $this->assertNull($after->check_out_at);
        $this->assertNull($after->check_out_type);
        $this->assertSame('pending', $after->checkout_state);
    }

    public function test_check_out_scan_is_not_ready_before_normal_opening(): void
    {
        [$token, , $registrationId] = $this->createQrCheckOutContext(1);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertStatus(409)
            ->assertSee('Checkout Not Yet Open');

        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_check_out_scan_is_ready_exactly_at_normal_opening(): void
    {
        [$token, , $registrationId] = $this->createQrCheckOutContext(0);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertOk()
            ->assertSee('Ready for Check-Out');

        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_check_out_scan_is_ready_after_normal_opening(): void
    {
        [$token] = $this->createQrCheckOutContext(-1);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertOk()
            ->assertSee('Ready for Check-Out');
    }

    public function test_check_out_scan_respects_early_authorization_boundaries(): void
    {
        $this->freezeCheckInTime();
        [$beforeToken] = $this->createQrCheckOutContext(
            30,
            now()->addSecond()
        );
        $this->get(route('attendance.check-out-qr.scan', $beforeToken))
            ->assertStatus(409)
            ->assertSee('Checkout Not Yet Open');

        [$exactToken] = $this->createQrCheckOutContext(
            30,
            now()
        );
        $this->get(route('attendance.check-out-qr.scan', $exactToken))
            ->assertOk()
            ->assertSee('Ready for Check-Out');

        [$afterToken] = $this->createQrCheckOutContext(
            30,
            now()->subSecond()
        );
        $this->get(route('attendance.check-out-qr.scan', $afterToken))
            ->assertOk()
            ->assertSee('Ready for Check-Out');
    }

    public function test_check_out_scan_reports_final_cutoff_without_writing_missing_state(): void
    {
        [$exactCutoffToken, , $exactCutoffRegistrationId] = $this->createQrCheckOutContext(-60);
        $this->get(route('attendance.check-out-qr.scan', $exactCutoffToken))
            ->assertStatus(409)
            ->assertSee('Checkout Period Ended / Missing');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $exactCutoffRegistrationId,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);

        [$afterCutoffToken, , $afterCutoffRegistrationId] = $this->createQrCheckOutContext(-61);
        $this->get(route('attendance.check-out-qr.scan', $afterCutoffToken))
            ->assertStatus(409)
            ->assertSee('Checkout Period Ended / Missing');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $afterCutoffRegistrationId,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_check_out_scan_rejects_missing_attendance(): void
    {
        [$token, , $registrationId] = $this->createCheckOutScanContext(withAttendance: false);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertStatus(409)
            ->assertSee('Check-in record not found');
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $registrationId,
        ]);
    }

    public function test_check_out_scan_rejects_attendance_without_check_in(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckOutScanContext(
            checkedIn: false
        );

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertStatus(409)
            ->assertSee('Check-in required');
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => null,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_check_out_scan_rejects_attendance_already_checked_out(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckOutScanContext(
            checkOutAt: now()->subMinute()
        );
        $before = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->first();

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertStatus(409)
            ->assertSee('Already checked out');

        $this->assertEquals(
            $before,
            DB::table('attendances')->where('hearing_registration_id', $registrationId)->first()
        );
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_out_type' => 'manual',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_check_out_scan_rejects_inactive_and_expired_tokens(): void
    {
        $hearingId = $this->createHearing();
        $inactiveToken = $this->createQrSession($hearingId, 'check_out', false);
        $expiredToken = $this->createQrSession(
            $this->createHearing(),
            'check_out',
            true,
            now()->subSecond()
        );

        $this->get(route('attendance.check-out-qr.scan', $inactiveToken))
            ->assertNotFound()
            ->assertSee('QR Expired or Inactive');
        $this->get(route('attendance.check-out-qr.scan', $expiredToken))
            ->assertNotFound()
            ->assertSee('QR Expired or Inactive');
    }

    public function test_nonexistent_token_is_rejected_by_check_out_scan_route(): void
    {
        $this->get(route('attendance.check-out-qr.scan', str_repeat('a', 64)))
            ->assertNotFound()
            ->assertSee('QR Expired or Inactive');
    }

    public function test_check_in_token_is_rejected_by_check_out_scan_route(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in');

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertNotFound()
            ->assertSee('QR Expired or Inactive');
    }

    public function test_refreshed_old_check_out_token_is_rejected_and_new_token_resolves(): void
    {
        [$oldToken, $hearingId, $registrationId] = $this->createCheckOutScanContext();
        $this->actingAs($this->createUserWithRole('staff_member'));

        $this->post(route('hearings.check-out-qr.refresh', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $newToken = DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_out')
            ->value('token');
        $this->assertNotSame($oldToken, $newToken);
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-out-qr.scan', $oldToken))
            ->assertNotFound();
        $this->get(route('attendance.check-out-qr.scan', $newToken))
            ->assertOk()
            ->assertSee('Ready for Check-Out');
    }

    public function test_check_out_scan_uses_the_qr_hearing_and_cannot_take_a_client_hearing(): void
    {
        [$token, $hearingId] = $this->createCheckOutScanContext();
        $otherHearingId = $this->createHearing('Client-selected Hearing');

        $this->get(route('attendance.check-out-qr.scan', [
            'token' => $token,
            'hearing_id' => $otherHearingId,
        ]))
            ->assertOk()
            ->assertSee('Check-Out Hearing')
            ->assertDontSee('Client-selected Hearing');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'check_out_at' => null,
        ]);
    }

    public function test_check_out_scan_rejects_registration_from_another_hearing(): void
    {
        $hearingId = $this->createHearing('QR Hearing');
        $otherHearingId = $this->createHearing('Participant Hearing');
        $token = $this->createQrSession($hearingId, 'check_out');
        $registrationId = $this->createRegistration($otherHearingId, 'approved');
        $this->insertAttendance($registrationId, $otherHearingId, 'on_time', 'manual', now());
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertForbidden()
            ->assertSee('No approved registration found');
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $registrationId,
            'check_out_at' => null,
        ]);
    }

    public function test_check_out_scan_rejects_pending_registration(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_out');
        $registrationId = $this->createRegistration($hearingId, 'pending');
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertForbidden()
            ->assertSee('No approved registration found');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_out_scan_rejects_missing_participant_session(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_out');

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertForbidden()
            ->assertSee('No approved registration found');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_client_supplied_attendance_and_registration_ids_are_ignored(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckOutScanContext();
        $otherHearingId = $this->createHearing('Client-selected Hearing');
        $otherRegistrationId = $this->createRegistration(
            $otherHearingId,
            'approved',
            'Different Participant'
        );
        $this->insertAttendance(
            $otherRegistrationId,
            $otherHearingId,
            'late',
            'manual',
            now()
        );

        $this->get(route('attendance.check-out-qr.scan', [
            'token' => $token,
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $otherRegistrationId,
            'attendance_id' => 999,
        ]))
            ->assertOk()
            ->assertSee('Checkout Participant')
            ->assertDontSee('Different Participant')
            ->assertDontSee('Client-selected Hearing');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $otherRegistrationId,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_stakeholder_participant_can_validate_check_out(): void
    {
        $hearingId = $this->createHearing();
        DB::table('hearings')->where('id', $hearingId)
            ->update(['end_time' => now()->subMinute()->format('H:i:s')]);
        $token = $this->createQrSession($hearingId, 'check_out');
        $stakeholderId = (int) DB::table('stakeholders')->insertGetId([
            'name' => 'Stakeholder Participant',
            'email' => 'stakeholder@example.test',
            'phone' => null,
            'organization' => 'Civic Organization',
            'status' => 'active',
        ]);
        $registrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Stakeholder Participant',
            $stakeholderId
        );
        $this->insertAttendance($registrationId, $hearingId, 'on_time', 'manual', now());
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-out-qr.scan', $token))
            ->assertOk()
            ->assertSee('Ready for Check-Out')
            ->assertSee('Stakeholder Participant');
    }

    public function test_valid_normal_qr_check_out_is_saved_with_qr_type_and_preserved_check_in(): void
    {
        [$token, $hearingId, $registrationId, $checkInAt] = $this->createQrCheckOutContext(0);

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Check-Out Successful');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => now()->toDateTimeString(),
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_authorized_early_qr_check_out_is_allowed_before_hearing_end(): void
    {
        $this->freezeCheckInTime();
        [$token, $hearingId, $registrationId, $checkInAt] = $this->createQrCheckOutContext(
            30,
            now()
        );

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => now()->toDateTimeString(),
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_qr_check_out_before_scheduled_end_is_rejected_without_early_authorization(): void
    {
        [$token, $hearingId, $registrationId, $checkInAt] = $this->createQrCheckOutContext(15);

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'checkout_not_open')
            ->assertJsonPath('message', 'Checkout Not Yet Open. Wait until the scheduled or authorized check-out time.');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_qr_check_out_at_early_authorized_opening_time_is_accepted(): void
    {
        $this->freezeCheckInTime();
        [$token, , $registrationId, $checkInAt] = $this->createQrCheckOutContext(
            30,
            now()
        );

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => now()->toDateTimeString(),
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_qr_check_out_at_final_cutoff_marks_missing_without_checkout_timestamp(): void
    {
        [$token, $hearingId, $registrationId, $checkInAt] = $this->createQrCheckOutContext(-60);

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'checkout_missing')
            ->assertJsonPath('message', 'Checkout Period Ended / Missing. Your check-out is marked as missing.');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'missing',
        ]);
    }

    public function test_qr_check_out_after_final_cutoff_marks_missing_without_checkout_timestamp(): void
    {
        [$token, , $registrationId, $checkInAt] = $this->createQrCheckOutContext(-61);

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'checkout_missing');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => null,
            'check_out_type' => null,
            'checkout_state' => 'missing',
        ]);
    }

    public function test_qr_check_out_rejects_participant_who_never_checked_in(): void
    {
        [$token, $hearingId, $registrationId] = $this->createQrCheckOutContext(
            0,
            checkedIn: false
        );

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'not_checked_in');
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => null,
            'check_out_at' => null,
            'checkout_state' => 'pending',
        ]);
    }

    public function test_qr_check_out_rejects_missing_attendance_without_creating_a_record(): void
    {
        [$token, , $registrationId] = $this->createQrCheckOutContext(
            0,
            withAttendance: false
        );

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'attendance_unavailable');
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $registrationId,
        ]);
    }

    public function test_qr_check_out_rejects_registration_from_a_different_hearing(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing('QR Hearing');
        DB::table('hearings')->where('id', $hearingId)
            ->update(['end_time' => now()->format('H:i:s')]);
        $otherHearingId = $this->createHearing('Registration Hearing');
        $token = $this->createQrSession($hearingId, 'check_out');
        $registrationId = $this->createRegistration($otherHearingId, 'approved');
        $this->insertAttendance($registrationId, $otherHearingId, 'on_time', 'qr', now()->subHour());
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertForbidden()
            ->assertJsonPath('status', 'registration_unavailable');
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $registrationId,
            'check_out_at' => null,
            'check_out_type' => null,
        ]);
    }

    public function test_second_qr_check_out_is_rejected_without_overwriting_original_timestamp(): void
    {
        [$token, , $registrationId] = $this->createQrCheckOutContext(0);
        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $originalCheckOutAt = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->value('check_out_at');

        Carbon::setTestNow(now()->addSeconds(30));
        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_out')
            ->assertJsonPath('message', 'A check-out has already been recorded for this hearing.');

        $this->assertSame(
            $originalCheckOutAt,
            DB::table('attendances')
                ->where('hearing_registration_id', $registrationId)
                ->value('check_out_at')
        );
    }

    public function test_manual_checkout_cannot_overwrite_a_completed_qr_checkout(): void
    {
        [$token, , $registrationId, $checkInAt] = $this->createQrCheckOutContext(0);
        $this->withSession([
            'public_registration_hearing_registration_id' => $registrationId,
        ]);
        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $qrCheckOutAt = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->value('check_out_at');

        $this->post(route('attendance.checkout', $registrationId))
            ->assertRedirect()
            ->assertSessionHas('error', 'Already Checked Out. The existing check-out was not changed.');

        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => $qrCheckOutAt,
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_qr_checkout_cannot_overwrite_a_completed_manual_checkout(): void
    {
        [$token, , $registrationId, $checkInAt] = $this->createQrCheckOutContext(0);
        $this->withSession([
            'public_registration_hearing_registration_id' => $registrationId,
        ]);
        $this->post(route('attendance.checkout', $registrationId))
            ->assertRedirect()
            ->assertSessionHas('success', 'Checked out successfully.');
        $manualCheckOutAt = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->value('check_out_at');

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_out');

        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => $manualCheckOutAt,
            'check_out_type' => 'manual',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_check_in_token_is_rejected_by_qr_check_out_completion(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in');

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_out_completion_distinguishes_inactive_and_expired_qr(): void
    {
        $inactiveToken = $this->createQrSession(
            $this->createHearing(),
            'check_out',
            false
        );
        $expiredToken = $this->createQrSession(
            $this->createHearing(),
            'check_out',
            true,
            now()->subSecond()
        );

        $this->postJson(route('attendance.check-out-qr.complete', $inactiveToken))
            ->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr')
            ->assertJsonPath('message', 'QR Inactive. Ask hearing staff to display the current check-out code.');
        $this->postJson(route('attendance.check-out-qr.complete', $expiredToken))
            ->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr')
            ->assertJsonPath('message', 'QR Expired or Invalid. Ask hearing staff to display the current check-out code.');
    }

    public function test_missing_participant_identity_cannot_complete_check_out(): void
    {
        [$token] = $this->createQrCheckOutContext(0);
        $this->withSession(['attendance_hearing_registration_ids' => []]);

        $this->postJson(route('attendance.check-out-qr.complete', $token))
            ->assertForbidden()
            ->assertJsonPath('status', 'registration_unavailable');
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseMissing('attendances', [
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_expired_and_inactive_check_out_tokens_are_rejected_for_completion(): void
    {
        $inactiveHearingId = $this->createHearing();
        $inactiveToken = $this->createQrSession($inactiveHearingId, 'check_out', false);
        $expiredToken = $this->createQrSession(
            $this->createHearing(),
            'check_out',
            true,
            now()->subSecond()
        );

        foreach ([$inactiveToken, $expiredToken] as $token) {
            $this->postJson(route('attendance.check-out-qr.complete', $token))
                ->assertNotFound()
                ->assertJsonPath('status', 'invalid_qr');
        }
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_refreshed_old_check_out_token_cannot_complete_checkout(): void
    {
        [$oldToken, $hearingId] = $this->createQrCheckOutContext(-1);
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-out-qr.refresh', $hearingId));
        $newToken = DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_out')
            ->value('token');

        $this->postJson(route('attendance.check-out-qr.complete', $oldToken))
            ->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');
        $this->postJson(route('attendance.check-out-qr.complete', $newToken))
            ->assertOk()
            ->assertJsonPath('status', 'success');
    }

    public function test_qr_check_out_ignores_client_supplied_identity_timestamp_and_state(): void
    {
        [$token, $hearingId, $registrationId, $checkInAt] = $this->createQrCheckOutContext(0);
        $otherHearingId = $this->createHearing('Client Hearing');
        $otherRegistrationId = $this->createRegistration(
            $otherHearingId,
            'approved',
            'Client Participant'
        );

        $this->postJson(route('attendance.check-out-qr.complete', $token), [
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $otherRegistrationId,
            'attendance_id' => 999,
            'check_out_at' => '2000-01-01 00:00:00',
            'checkout_state' => 'missing',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Check-Out Successful');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => now()->toDateTimeString(),
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $otherRegistrationId,
            'check_out_at' => '2000-01-01 00:00:00',
        ]);
    }

    public function test_qr_check_out_rejects_unapproved_registration_statuses(): void
    {
        foreach (['pending', 'rejected', 'cancelled'] as $registrationStatus) {
            $hearingId = $this->createHearing();
            $token = $this->createQrSession($hearingId, 'check_out');
            $registrationId = $this->createRegistration($hearingId, $registrationStatus);
            $this->insertAttendance($registrationId, $hearingId, 'on_time', 'qr', now()->subHour());
            $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

            $this->postJson(route('attendance.check-out-qr.complete', $token))
                ->assertForbidden()
                ->assertJsonPath('status', 'registration_unavailable');
        }

        $this->assertDatabaseCount('attendances', 3);
    }

    public function test_qr_session_is_scoped_to_its_hearing_and_has_a_random_token(): void
    {
        $hearingId = $this->createHearing();
        $otherHearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('legislative_officer'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));

        $session = DB::table('dynamic_qr_sessions')->first();

        $this->assertSame($hearingId, (int) $session->hearing_id);
        $this->assertSame('check_in', $session->session_type);
        $this->assertMatchesRegularExpression('/\A[a-f0-9]{64}\z/', $session->token);
        $this->assertNotSame((string) $hearingId, $session->token);

        $this->getJson(route('hearings.check-in-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('session.session_type', 'check_in')
            ->assertJsonPath('session.token', $session->token);

        $this->getJson(route('hearings.check-in-qr.show', $otherHearingId))
            ->assertOk()
            ->assertJsonPath('is_active', false)
            ->assertJsonPath('session', null);
    }

    public function test_expired_check_in_token_is_refreshed_while_session_and_hearing_window_remain_active(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));

        $session = DB::table('dynamic_qr_sessions')->first();
        $oldToken = $session->token;
        $this->assertGreaterThan(now()->timestamp, strtotime($session->expires_at));
        $this->get(route('hearings.show', $hearingId))
            ->assertOk()
            ->assertSee('id="checkInQrRefresh"', false)
            ->assertSee('id="checkInQrCountdown"', false)
            ->assertSee(route('hearings.check-in-qr.refresh', $hearingId), false);

        Carbon::setTestNow(now()->addMinutes(
            DynamicQrSessionService::TOKEN_LIFETIME_MINUTES + 1
        ));

        $this->getJson(route('hearings.check-in-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('refresh_allowed', true)
            ->assertJsonPath('session.token', $oldToken);

        $this->postJson(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('session.session_type', 'check_in');

        $newToken = DB::table('dynamic_qr_sessions')->value('token');
        $this->assertNotSame($oldToken, $newToken);
        $this->assertTrue((bool) DB::table('dynamic_qr_sessions')->value('is_active'));
        $this->assertGreaterThan(now()->timestamp, strtotime(DB::table('dynamic_qr_sessions')->value('expires_at')));
        $this->get(route('attendance.check-in-qr.scan', $oldToken))->assertNotFound();
        $this->get(route('attendance.check-in-qr.scan', $newToken))->assertForbidden();
    }

    public function test_ending_check_in_prevents_automatic_refresh(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));

        $oldToken = DB::table('dynamic_qr_sessions')->value('token');
        $this->post(route('hearings.check-in-qr.end', $hearingId));
        Carbon::setTestNow(now()->addMinutes(
            DynamicQrSessionService::TOKEN_LIFETIME_MINUTES + 1
        ));

        $this->postJson(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertStatus(409)
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'token' => $oldToken,
            'is_active' => false,
        ]);
    }

    public function test_check_in_qr_is_not_refreshed_after_the_hearing_window_ends(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));

        $oldToken = DB::table('dynamic_qr_sessions')->value('token');
        $hearingEnd = now()->addMinutes(5);
        $this->setHearingWindow($hearingId, now()->subMinutes(45), $hearingEnd);
        Carbon::setTestNow($hearingEnd);

        $this->getJson(route('hearings.check-in-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('refresh_allowed', false)
            ->assertJsonPath('check_in_phase', 'closed');
        $this->postJson(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertStatus(409);
        $this->assertSame($oldToken, DB::table('dynamic_qr_sessions')->value('token'));
    }

    public function test_expired_check_in_qr_waits_for_window_and_refreshes_when_it_opens(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));

        $oldToken = DB::table('dynamic_qr_sessions')->value('token');
        $windowOpensAt = now()->addMinutes(15);
        $this->setHearingWindow(
            $hearingId,
            $windowOpensAt->copy()->addMinutes(30),
            $windowOpensAt->copy()->addHour()
        );
        Carbon::setTestNow(now()->addMinutes(
            DynamicQrSessionService::TOKEN_LIFETIME_MINUTES + 1
        ));

        $this->getJson(route('hearings.check-in-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('refresh_allowed', false)
            ->assertJsonPath('check_in_phase', 'waiting')
            ->assertJsonPath('session.token', $oldToken);

        $this->postJson(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertStatus(409)
            ->assertJsonPath('is_active', false);
        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'token' => $oldToken,
            'is_active' => true,
        ]);

        Carbon::setTestNow($windowOpensAt);
        $this->getJson(route('hearings.check-in-qr.show', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true)
            ->assertJsonPath('refresh_allowed', true)
            ->assertJsonPath('check_in_phase', 'open');

        $this->postJson(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertOk()
            ->assertJsonPath('is_active', true);
        $this->assertNotSame($oldToken, DB::table('dynamic_qr_sessions')->value('token'));
    }

    public function test_refresh_changes_the_token_and_preserves_hearing_and_session_type(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));
        $initialToken = DB::table('dynamic_qr_sessions')->value('token');

        $this->post(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $session = DB::table('dynamic_qr_sessions')->first();
        $this->assertNotSame($initialToken, $session->token);
        $this->assertSame($hearingId, (int) $session->hearing_id);
        $this->assertSame('check_in', $session->session_type);
        $this->assertTrue((bool) $session->is_active);
    }

    public function test_ending_check_in_makes_it_inactive_without_starting_checkout(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));

        $this->post(route('hearings.check-in-qr.end', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'is_active' => false,
        ]);
        $this->assertDatabaseMissing('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_out',
        ]);
        $this->assertDatabaseCount('dynamic_qr_sessions', 1);
    }

    public function test_staff_roster_is_scoped_to_hearing_and_shows_server_attendance(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing('Roster Hearing');
        $otherHearingId = $this->createHearing('Separate Hearing');
        $this->actingAs($this->createUserWithRole('staff_member'));

        $onTimeRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'On Time Participant'
        );
        $lateRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Late Participant'
        );
        $missingCheckoutRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Missing Checkout Participant'
        );
        $checkedOutRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Checked Out Participant'
        );
        $noShowRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'No Show Participant'
        );
        $notCheckedInRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Not Checked In Participant'
        );
        $mismatchedAttendanceRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Mismatched Attendance Participant'
        );
        $this->createRegistration($hearingId, 'pending', 'Pending Participant');
        $otherRegistrationId = $this->createRegistration(
            $otherHearingId,
            'approved',
            'Other Hearing Participant'
        );

        foreach ([
            [$onTimeRegistrationId, 'on_time', 'qr', null, null, 'pending'],
            [$lateRegistrationId, 'late', 'qr', null, null, 'pending'],
            [$missingCheckoutRegistrationId, 'on_time', 'manual', null, null, 'missing'],
            [
                $checkedOutRegistrationId,
                'on_time',
                'qr',
                now()->subHours(2),
                now()->subHour(),
                'checked_out',
            ],
            [$noShowRegistrationId, 'no_show', null, null, null, 'pending'],
            [$otherRegistrationId, 'late', 'qr', null, null, 'pending'],
        ] as [$registrationId, $timing, $checkInType, $checkInAt, $checkOutAt, $checkoutState]) {
            $this->insertAttendance(
                (int) $registrationId,
                $registrationId === $otherRegistrationId ? $otherHearingId : $hearingId,
                $timing,
                $checkInType,
                $checkInAt ?? ($timing === 'no_show' ? null : now()),
                $checkOutAt,
                $checkoutState,
                $timing === 'no_show' ? 'absent' : 'present',
                $checkOutAt ? 'manual' : null
            );
        }
        $this->insertAttendance(
            $mismatchedAttendanceRegistrationId,
            $otherHearingId,
            'late',
            'qr',
            now()
        );

        $response = $this->get(route('hearings.attendance-roster', $hearingId));
        $response
            ->assertOk()
            ->assertSee('On Time Participant')
            ->assertSee('Late Participant')
            ->assertSee('Missing Checkout Participant')
            ->assertSee('Checked Out Participant')
            ->assertSee('No Show Participant')
            ->assertSee('Not Checked In Participant')
            ->assertSee('Not Checked In')
            ->assertSee('Present / On time')
            ->assertSee('Present / Late')
            ->assertSee('Missing Checkout')
            ->assertSee('Checked Out')
            ->assertSee('No Show')
            ->assertSee('Approved participants')
            ->assertSee('data-roster-count="approved">7', false)
            ->assertSee('data-roster-count="checked-in">4', false)
            ->assertSee('data-roster-count="not-checked-in">3', false)
            ->assertSee('data-roster-count="late">1', false)
            ->assertSee('data-roster-count="no-show">1', false)
            ->assertDontSee('Pending Participant')
            ->assertDontSee('Other Hearing Participant')
            ->assertDontSee('participant_email')
            ->assertSee('Mismatched Attendance Participant');

        preg_match(
            '/<tr data-registration-id="' . $mismatchedAttendanceRegistrationId . '">(.*?)<\\/tr>/s',
            $response->getContent(),
            $mismatchedRow
        );
        $this->assertNotEmpty($mismatchedRow);
        $this->assertStringContainsString('Not Checked In', strip_tags($mismatchedRow[1]));
        $this->assertStringNotContainsString('Present', strip_tags($mismatchedRow[1]));
        $this->assertStringNotContainsString('QR', strip_tags($mismatchedRow[1]));

        preg_match(
            '/<tr data-registration-id="' . $checkedOutRegistrationId . '">(.*?)<\\/tr>/s',
            $response->getContent(),
            $checkedOutRow
        );
        $this->assertNotEmpty($checkedOutRow);
        $this->assertStringContainsString('Checked Out', strip_tags($checkedOutRow[1]));
        $this->assertStringContainsString('8:00 AM', strip_tags($checkedOutRow[1]));
        $this->assertStringContainsString('9:00 AM', strip_tags($checkedOutRow[1]));
        $this->assertStringContainsString('QR', strip_tags($checkedOutRow[1]));
        $this->assertStringContainsString('Manual', strip_tags($checkedOutRow[1]));
    }

    public function test_staff_can_confirm_no_show_only_for_not_checked_in_approved_registration(): void
    {
        $hearingId = $this->createHearing('No-Show Hearing');
        $this->setHearingWindow($hearingId, now()->subHour(), now()->subSecond());
        $this->actingAs($this->createUserWithRole('staff_member'));
        $notCheckedInId = $this->createRegistration(
            $hearingId,
            'approved',
            'Unattended Participant'
        );
        $checkedInId = $this->createRegistration(
            $hearingId,
            'approved',
            'Present Participant'
        );
        $this->insertAttendance($checkedInId, $hearingId, 'on_time', 'qr', now());

        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('Mark No Show')
            ->assertSee('Unattended Participant')
            ->assertSee('Present Participant');

        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $checkedInId,
        ]))
            ->assertRedirect(route('hearings.show', $hearingId))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $checkedInId,
            'status' => 'present',
            'attendance_timing' => 'on_time',
        ]);
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $notCheckedInId,
        ]);

        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $notCheckedInId,
        ]))
            ->assertRedirect(route('hearings.show', $hearingId))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $notCheckedInId,
            'status' => 'absent',
            'attendance_timing' => 'no_show',
            'check_in_at' => null,
        ]);
    }

    public function test_non_staff_cannot_access_roster_or_confirm_no_show(): void
    {
        $hearingId = $this->createHearing();
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $this->actingAs($this->createUserWithRole('public_participant'));

        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertForbidden();
        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $registrationId,
        ]))
            ->assertForbidden();
    }

    public function test_hearing_page_renders_roster_only_for_internal_staff_roles(): void
    {
        $hearingId = $this->createHearing('Staff Monitoring Hearing');
        $this->createRegistration($hearingId, 'approved', 'Roster Participant');

        $this->actingAs($this->createUserWithRole('staff_member'))
            ->get(route('hearings.show', $hearingId))
            ->assertOk()
            ->assertSee('Attendance roster')
            ->assertSee('Roster Participant');

        $this->actingAs($this->createUserWithRole('public_participant'))
            ->get(route('hearings.show', $hearingId))
            ->assertOk()
            ->assertDontSee('Attendance roster')
            ->assertDontSee('Roster Participant');
    }

    public function test_end_to_end_public_registration_qr_check_in_no_show_and_qr_checkout_workflow(): void
    {
        Carbon::setTestNow(Carbon::parse(
            '2026-10-05 09:45:00',
            config('app.timezone', 'Asia/Manila')
        ));

        $hearingId = $this->createHearing('End-to-End Budget Hearing');
        DB::table('hearings')->where('id', $hearingId)->update([
            'description' => 'Public budget review',
            'legislative_matter' => 'Annual budget',
            'hearing_date' => now()->toDateString(),
            'start_time' => '10:15:00',
            'end_time' => '11:00:00',
            'venue' => 'Municipal Hall',
            'venue_latitude' => 14.59951234,
            'venue_longitude' => 120.98421234,
            'geofence_radius' => 100,
            'agenda' => 'Budget review',
        ]);

        $this->post(route('public.hearing.registration.store', $hearingId), [
            'participant_name' => 'Juan Dela Cruz',
            'participant_email' => 'juan@example.test',
            'participant_phone' => '09170000000',
            'organization' => 'Residents Association',
            'notes' => 'Public participant',
        ])->assertRedirect(route('public.hearing.registration.verify', $hearingId));

        $this->withSession([
            'otp_hash' => \Illuminate\Support\Facades\Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
        ]);
        $this->post(route('public.hearing.registration.verify.store', $hearingId), [
            'otp' => '123456',
        ])->assertRedirect(route('public.hearing.registration.create', $hearingId))
            ->assertSessionHas('success');

        $registrationId = (int) DB::table('hearing_registrations')
            ->where('participant_email', 'juan@example.test')
            ->value('id');
        $this->assertDatabaseHas('hearing_registrations', [
            'id' => $registrationId,
            'hearing_id' => $hearingId,
            'registration_status' => 'pending',
            'participant_type' => 'public',
        ]);
        $this->assertTrue(in_array(
            $registrationId,
            session('attendance_hearing_registration_ids', []),
            true
        ));

        $neverCheckedInId = $this->createRegistration(
            $hearingId,
            'approved',
            'Never Checked In Participant'
        );
        $pendingRegistrationId = $this->createRegistration(
            $hearingId,
            'pending',
            'Pending Participant'
        );
        $staff = $this->createUserWithRole('staff_member');
        $this->actingAs($staff);
        $this->post(route('hearing-registrations.approve', $registrationId))
            ->assertRedirect(route('hearing-registrations.show', $registrationId))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('hearing_registrations', [
            'id' => $registrationId,
            'registration_status' => 'approved',
        ]);

        $this->post(route('hearings.check-in-qr.start', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));
        $checkInToken = (string) DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_in')
            ->value('token');
        $this->assertMatchesRegularExpression('/\\A[a-f0-9]{64}\\z/', $checkInToken);
        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'token' => $checkInToken,
            'is_active' => true,
        ]);

        $this->get(route('attendance.check-in-qr.scan', $checkInToken))
            ->assertOk()
            ->assertSee('Check-in QR is valid')
            ->assertSee('End-to-End Budget Hearing')
            ->assertSee('Juan Dela Cruz')
            ->assertSee('Approved registration');

        $this->withSession(['attendance_hearing_registration_ids' => [$pendingRegistrationId]]);
        $this->get(route('attendance.check-in-qr.scan', $checkInToken))
            ->assertForbidden()
            ->assertSee('No approved registration found');

        $otherHearingId = $this->createHearing('Different Hearing');
        $otherRegistrationId = $this->createRegistration(
            $otherHearingId,
            'approved',
            'Different Hearing Participant'
        );
        $this->withSession(['attendance_hearing_registration_ids' => [$otherRegistrationId]]);
        $this->get(route('attendance.check-in-qr.scan', $checkInToken))
            ->assertForbidden()
            ->assertSee('No approved registration found');
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);
        $this->postCheckIn($checkInToken, [
            'latitude' => 14.59951234,
            'longitude' => 120.98421234,
            'accuracy' => 5,
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $otherRegistrationId,
            'check_in_at' => '2000-01-01 00:00:00',
            'attendance_timing' => 'late',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('attendance_timing', 'on_time');

        $checkInAt = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->value('check_in_at');
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'attendance_timing' => 'on_time',
            'check_in_type' => 'qr',
        ]);
        $this->assertNotSame('2000-01-01 00:00:00', $checkInAt);
        $this->postCheckIn($checkInToken, [
            'latitude' => 14.59951234,
            'longitude' => 120.98421234,
            'accuracy' => 5,
        ])
            ->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_in');
        $this->postJson(route('attendance.check-out-qr.complete', $checkInToken))
            ->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');

        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('Juan Dela Cruz')
            ->assertSee('Present')
            ->assertSee('Never Checked In Participant')
            ->assertSee('Not Checked In');

        $this->post(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));
        $refreshedCheckInToken = (string) DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_in')
            ->value('token');
        $this->assertNotSame($checkInToken, $refreshedCheckInToken);
        $this->get(route('attendance.check-in-qr.scan', $checkInToken))
            ->assertNotFound();
        $expiredToken = $this->createQrSession(
            $otherHearingId,
            'check_in',
            true,
            now()->subSecond()
        );
        $this->get(route('attendance.check-in-qr.scan', $expiredToken))
            ->assertNotFound();

        $this->post(route('hearings.check-in-qr.end', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));
        $this->get(route('attendance.check-in-qr.scan', $refreshedCheckInToken))
            ->assertNotFound();

        Carbon::setTestNow(Carbon::parse(
            '2026-10-05 11:00:00',
            config('app.timezone', 'Asia/Manila')
        ));
        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $neverCheckedInId,
        ]))->assertRedirect(route('hearings.show', $hearingId))
            ->assertSessionHas('success');
        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('No Show')
            ->assertSee('Juan Dela Cruz');

        $this->post(route('hearings.check-out-qr.start', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));
        $checkOutToken = (string) DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_out')
            ->value('token');
        $this->assertMatchesRegularExpression('/\\A[a-f0-9]{64}\\z/', $checkOutToken);
        $this->assertSame(1, DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_in')
            ->count());
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);
        $this->get(route('attendance.check-out-qr.scan', $checkOutToken))
            ->assertOk()
            ->assertSee('Ready for Check-Out')
            ->assertSee('End-to-End Budget Hearing')
            ->assertSee('Juan Dela Cruz')
            ->assertSee('Check-in time');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => null,
            'check_out_type' => null,
        ]);

        $this->postJson(route('attendance.check-in-qr.check-in', $checkOutToken), [
            'latitude' => 14.59951234,
            'longitude' => 120.98421234,
            'accuracy' => 5,
        ])->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');
        $this->postJson(route('attendance.check-out-qr.complete', $checkOutToken), [
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $otherRegistrationId,
            'attendance_id' => 999999,
            'check_out_at' => '2000-01-01 00:00:00',
            'checkout_state' => 'missing',
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $checkOutAt = DB::table('attendances')
            ->where('hearing_registration_id', $registrationId)
            ->value('check_out_at');
        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_at' => $checkOutAt,
            'check_in_type' => 'qr',
            'check_out_type' => 'qr',
            'checkout_state' => 'checked_out',
        ]);
        $this->assertNotSame('2000-01-01 00:00:00', $checkOutAt);

        $this->postJson(route('attendance.check-out-qr.complete', $checkOutToken))
            ->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_out');
        $this->post(route('attendance.checkout', $registrationId))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('Checked Out')
            ->assertSee('No Show');

        $this->assertDatabaseCount('attendances', 2);
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $otherRegistrationId,
        ]);
    }

    public function test_no_show_is_blocked_until_scheduled_hearing_end_even_if_qr_expires_earlier(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $this->setHearingWindow($hearingId, now()->addMinutes(30), now()->addHour());
        $token = $this->createQrSession($hearingId, 'check_in', true, now()->addMinute());

        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('Available after the scheduled hearing end');
        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $registrationId,
        ]))
            ->assertRedirect(route('hearings.show', $hearingId))
            ->assertSessionHas('error', 'No-shows can only be confirmed after the scheduled hearing end time.');
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $registrationId,
        ]);

        $this->setHearingWindow($hearingId, now()->subMinutes(30), now()->addMinutes(30));
        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $registrationId,
        ]))
            ->assertRedirect(route('hearings.show', $hearingId))
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $registrationId,
        ]);

        $this->setHearingWindow($hearingId, now()->subHour(), now());
        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('Mark No Show');
        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $registrationId,
        ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('dynamic_qr_sessions', [
            'hearing_id' => $hearingId,
            'session_type' => 'check_in',
            'token' => $token,
            'is_active' => true,
        ]);
    }

    public function test_no_show_is_allowed_after_hearing_end_even_if_check_in_qr_is_still_active(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $this->setHearingWindow($hearingId, now()->subHour(), now()->subSecond());
        $this->actingAs($this->createUserWithRole('staff_member'));
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $this->createQrSession($hearingId, 'check_in', true, now()->addMinutes(5));

        $this->post(route('hearings.attendance.mark-no-show', [
            'hearing' => $hearingId,
            'registration' => $registrationId,
        ]))
            ->assertRedirect(route('hearings.show', $hearingId))
            ->assertSessionHas('success');
    }

    public function test_legacy_manual_check_in_cannot_write_or_overwrite_attendance(): void
    {
        $hearingId = $this->createHearing();
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $this->withSession([
            'public_registration_hearing_registration_id' => $registrationId,
        ]);

        $this->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('active hearing QR code')
            ->assertDontSee('checkinForm');

        $this->post(route('attendance.checkin', $registrationId), [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'latitude' => 0,
            'longitude' => 0,
            'venue_latitude' => 0,
            'venue_longitude' => 0,
            'geofence_radius' => 100000,
        ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $registrationId,
        ]);

        DB::table('attendances')->insert([
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => 'absent',
            'attendance_timing' => 'no_show',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->post(route('attendance.checkin', $registrationId), [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'latitude' => 0,
            'longitude' => 0,
            'venue_latitude' => 0,
            'venue_longitude' => 0,
            'geofence_radius' => 100000,
        ])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'status' => 'absent',
            'attendance_timing' => 'no_show',
            'check_in_at' => null,
        ]);
    }

    public function test_legacy_manual_checkout_remains_available_for_the_registered_participant(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $this->setHearingWindow($hearingId, now()->subHours(2), now()->subMinutes(5));
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $checkInAt = now()->subHour();
        DB::table('attendances')->insert([
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => 'present',
            'attendance_timing' => 'on_time',
            'check_in_at' => $checkInAt,
            'check_in_type' => 'qr',
            'created_at' => $checkInAt,
            'updated_at' => $checkInAt,
        ]);
        $this->withSession([
            'public_registration_hearing_registration_id' => $registrationId,
        ]);

        $this->post(route('attendance.checkout', $registrationId))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'check_in_at' => $checkInAt,
            'check_out_type' => 'manual',
            'checkout_state' => 'checked_out',
        ]);
    }

    public function test_starting_and_refreshing_cannot_create_conflicting_active_sessions(): void
    {
        $hearingId = $this->createHearing();
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));
        $this->post(route('hearings.check-in-qr.start', $hearingId));
        $this->post(route('hearings.check-in-qr.refresh', $hearingId));

        $this->assertDatabaseCount('dynamic_qr_sessions', 1);
        $this->assertSame(1, DB::table('dynamic_qr_sessions')
            ->where('hearing_id', $hearingId)
            ->where('session_type', 'check_in')
            ->where('is_active', true)
            ->count());
    }

    public function test_valid_active_check_in_token_renders_hearing_and_session_information(): void
    {
        $hearingId = $this->createHearing('Public Budget Hearing');
        $token = $this->createQrSession($hearingId, 'check_in');
        $registrationId = $this->createRegistration($hearingId, 'approved', 'Juan Dela Cruz');
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertOk()
            ->assertSee('Check-in QR is valid')
            ->assertSee('Public Budget Hearing')
            ->assertSee('Juan Dela Cruz')
            ->assertSee('Approved registration')
            ->assertSee('Check-In')
            ->assertSee('Code expires');
    }

    public function test_nonexistent_token_is_rejected(): void
    {
        $this->get(route('attendance.check-in-qr.scan', str_repeat('a', 64)))
            ->assertNotFound()
            ->assertSee('This check-in QR is no longer valid');
    }

    public function test_expired_token_is_rejected(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in', true, now()->subSecond());

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertNotFound();
    }

    public function test_inactive_session_token_is_rejected(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in', false);

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertNotFound();
    }

    public function test_checkout_token_is_rejected_by_check_in_scan_route(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_out');

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertNotFound();
    }

    public function test_refresh_invalidates_the_old_token_and_accepts_the_new_token(): void
    {
        $hearingId = $this->createHearing('Refreshed Hearing');
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.start', $hearingId));
        $oldToken = DB::table('dynamic_qr_sessions')->value('token');

        $this->post(route('hearings.check-in-qr.refresh', $hearingId))
            ->assertRedirect(route('hearings.show', $hearingId));

        $newToken = DB::table('dynamic_qr_sessions')->value('token');
        $this->assertNotSame($oldToken, $newToken);
        $registrationId = $this->createRegistration($hearingId, 'approved', 'Approved Participant');
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-in-qr.scan', $oldToken))
            ->assertNotFound();
        $this->get(route('attendance.check-in-qr.scan', $newToken))
            ->assertOk()
            ->assertSee('Refreshed Hearing');
    }

    public function test_scan_uses_hearing_from_the_validated_session_not_a_client_hearing_id(): void
    {
        $sessionHearingId = $this->createHearing('Session Hearing');
        $clientHearingId = $this->createHearing('Client Hearing');
        $token = $this->createQrSession($sessionHearingId, 'check_in');
        $sessionRegistrationId = $this->createRegistration(
            $sessionHearingId,
            'approved',
            'Session Participant'
        );
        $otherRegistrationId = $this->createRegistration(
            $clientHearingId,
            'approved',
            'Other Participant'
        );
        $this->withSession([
            'attendance_hearing_registration_ids' => [$sessionRegistrationId],
        ]);

        $this->get(route('attendance.check-in-qr.scan', $token)
            . '?hearing_id=' . $clientHearingId
            . '&hearing_registration_id=' . $otherRegistrationId)
            ->assertOk()
            ->assertSee('Session Hearing')
            ->assertSee('Session Participant')
            ->assertDontSee('Client Hearing')
            ->assertDontSee('Other Participant');
    }

    public function test_scan_rejects_a_registration_for_another_hearing(): void
    {
        $hearingId = $this->createHearing('QR Hearing');
        $otherHearingId = $this->createHearing('Other Hearing');
        $token = $this->createQrSession($hearingId, 'check_in');
        $registrationId = $this->createRegistration($otherHearingId, 'approved');
        $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertForbidden()
            ->assertSee('No approved registration found')
            ->assertDontSee('Registration ID');
    }

    public function test_scan_rejects_non_approved_registrations(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in');

        foreach (['pending', 'rejected', 'cancelled'] as $status) {
            $registrationId = $this->createRegistration($hearingId, $status);
            $this->withSession(['attendance_hearing_registration_ids' => [$registrationId]]);

            $this->get(route('attendance.check-in-qr.scan', $token))
                ->assertForbidden()
                ->assertSee('No approved registration found');
        }
    }

    public function test_scan_rejects_when_participant_registration_session_is_missing(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in');
        $this->withSession([]);

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertForbidden()
            ->assertSee('No approved registration found');
    }

    public function test_multiple_session_registrations_resolve_the_matching_hearing(): void
    {
        $hearingId = $this->createHearing('Requested Hearing');
        $otherHearingId = $this->createHearing('Different Hearing');
        $token = $this->createQrSession($hearingId, 'check_in');
        $otherRegistrationId = $this->createRegistration(
            $otherHearingId,
            'approved',
            'Other Hearing Participant'
        );
        $requestedRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Requested Hearing Participant'
        );
        $this->withSession([
            'attendance_hearing_registration_ids' => [
                $otherRegistrationId,
                $requestedRegistrationId,
            ],
        ]);

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertOk()
            ->assertSee('Requested Hearing Participant')
            ->assertDontSee('Other Hearing Participant');
    }

    public function test_client_posted_registration_id_does_not_identify_participant(): void
    {
        $hearingId = $this->createHearing();
        $token = $this->createQrSession($hearingId, 'check_in');
        $sessionRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Session Participant'
        );
        $submittedRegistrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Submitted Participant'
        );
        $this->withSession([
            'attendance_hearing_registration_ids' => [$sessionRegistrationId],
        ]);

        $this->post(route('attendance.check-in-qr.scan', $token), [
            'hearing_registration_id' => $submittedRegistrationId,
        ])->assertMethodNotAllowed();

        $this->get(route('attendance.check-in-qr.scan', $token)
            . '?hearing_registration_id=' . $submittedRegistrationId)
            ->assertOk()
            ->assertSee('Session Participant')
            ->assertDontSee('Submitted Participant');
    }

    public function test_stakeholder_invitation_acceptance_adds_approved_registration_to_session(): void
    {
        $hearingId = $this->createHearing();
        $stakeholderId = (int) DB::table('stakeholders')->insertGetId([
            'name' => 'Stakeholder Participant',
            'email' => 'stakeholder@example.test',
        ]);
        $rawInvitationToken = 'stakeholder-invitation-token';
        $invitationId = (int) DB::table('hearing_invitations')->insertGetId([
            'hearing_id' => $hearingId,
            'stakeholder_id' => $stakeholderId,
            'token_hash' => \Illuminate\Support\Facades\Hash::make($rawInvitationToken),
            'token_expires_at' => now()->addHour(),
            'invitation_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->withSession(['verified_invitation_id' => $invitationId])
            ->post(route('public.invitation.accept.store', $rawInvitationToken));
        $registrationId = (int) DB::table('hearing_registrations')->value('id');

        $response->assertRedirect(route('public.invitation.accept', $rawInvitationToken))
            ->assertSessionHas('attendance_hearing_registration_ids', function (array $ids) use ($registrationId) {
                return in_array($registrationId, $ids, true);
            });
        $this->assertDatabaseHas('hearing_registrations', [
            'id' => $registrationId,
            'hearing_id' => $hearingId,
            'stakeholder_id' => $stakeholderId,
            'registration_status' => 'approved',
        ]);

        $qrToken = $this->createQrSession($hearingId, 'check_in');
        $this->get(route('attendance.check-in-qr.scan', $qrToken))
            ->assertOk()
            ->assertSee('Stakeholder Participant')
            ->assertSee('Hearing');
    }

    public function test_public_registration_sends_brevo_otp_and_stores_registration_for_attendance(): void
    {
        $sentOtp = null;
        Http::fake(function ($request) use (&$sentOtp) {
            $sentOtp = $request['params']['otp'];

            return Http::response([], 201);
        });
        $hearingId = $this->createHearing('Public OTP hearing');
        $registrationData = [
            'participant_name' => 'Public OTP Participant',
            'participant_email' => 'public-otp@example.test',
            'participant_phone' => '09171234567',
            'organization' => 'Community',
            'notes' => 'Test registration',
        ];

        $this->post(route('public.hearing.registration.store', $hearingId), $registrationData)
            ->assertRedirect(route('public.hearing.registration.verify', $hearingId))
            ->assertSessionHas('public_registration_data.hearing_id', $hearingId)
            ->assertSessionHas('otp_attempts', 0);

        Http::assertSent(function ($request) use ($registrationData) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request['templateId'] === 3
                && $request['to'][0]['email'] === $registrationData['participant_email']
                && $request['params']['participantName'] === $registrationData['participant_name']
                && preg_match('/\A[0-9]{6}\z/', $request['params']['otp']) === 1
                && $request['params']['otpExpiresIn'] === '3 minutes';
        });

        $verificationPage = $this->get(
            route('public.hearing.registration.verify', $hearingId)
        );
        $verificationPage->assertOk()
            ->assertViewHas('otpLifetimeMinutes', 3);

        $this->post(route('public.hearing.registration.verify.store', $hearingId), [
            'otp' => '000000',
        ])->assertRedirect(route('public.hearing.registration.verify', $hearingId))
            ->assertSessionHas('error', 'Invalid OTP. 4 attempts remaining.')
            ->assertSessionHas('otp_attempts', 1);

        $this->get(route('public.hearing.registration.verify', $hearingId))
            ->assertOk()
            ->assertSee('Invalid OTP. 4 attempts remaining.');

        $registrationResponse = $this->post(route('public.hearing.registration.verify.store', $hearingId), [
            'otp' => $sentOtp,
        ])->assertRedirect(route('public.hearing.registration.create', $hearingId))
            ->assertSessionHas('success')
            ->assertSessionHas('attendance_hearing_registration_ids', function (array $ids) {
                return count($ids) === 1;
            });

        $registration = DB::table('hearing_registrations')->first();
        $this->assertNotNull($registration);
        $this->assertSame($hearingId, (int) $registration->hearing_id);
        $this->assertSame('public', $registration->participant_type);
        $this->assertSame('pending', $registration->registration_status);
        $this->assertSame($registrationData['participant_email'], $registration->participant_email);
        $registrationResponse->assertSessionHas(
            'public_registration_hearing_registration_id',
            $registration->id
        );

        DB::table('hearing_registrations')
            ->where('id', $registration->id)
            ->update(['registration_status' => 'approved']);
        $qrToken = $this->createQrSession($hearingId, 'check_in');
        $this->get(route('attendance.check-in-qr.scan', $qrToken))
            ->assertOk()
            ->assertSee('Public OTP Participant');
    }

    public function test_public_registration_otp_expires_and_attempt_limit_is_enforced(): void
    {
        Carbon::setTestNow(Carbon::parse(
            '2026-10-05 10:00:00',
            config('app.timezone', 'Asia/Manila')
        ));
        Http::fake([
            'api.brevo.com/*' => Http::response([], 201),
        ]);
        $hearingId = $this->createHearing('OTP policy hearing');

        $this->post(route('public.hearing.registration.store', $hearingId), [
            'participant_name' => 'OTP Policy Participant',
            'participant_email' => 'otp-policy@example.test',
        ])->assertRedirect(route('public.hearing.registration.verify', $hearingId));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('public.hearing.registration.verify.store', $hearingId), [
                'otp' => '000000',
            ])->assertRedirect(route('public.hearing.registration.verify', $hearingId));
        }

        $this->post(route('public.hearing.registration.verify.store', $hearingId), [
            'otp' => '000000',
        ])->assertRedirect(route('public.hearing.registration.verify', $hearingId))
            ->assertSessionHas('error', 'Maximum OTP attempts exceeded. Request a new code to continue.')
            ->assertSessionHas('public_registration_data')
            ->assertSessionMissing('otp_hash');

        $this->post(route('public.hearing.registration.store', $hearingId), [
            'participant_name' => 'OTP Expiration Participant',
            'participant_email' => 'otp-expiry@example.test',
        ])->assertRedirect(route('public.hearing.registration.verify', $hearingId));
        Carbon::setTestNow(now()->addMinutes(4));

        $this->get(route('public.hearing.registration.verify', $hearingId))
            ->assertOk()
            ->assertSee('Your verification code has expired.')
            ->assertSessionHas('public_registration_data');
    }

    public function test_public_registration_otp_resend_obeys_configured_cooldown(): void
    {
        Carbon::setTestNow(Carbon::parse(
            '2026-10-05 10:00:00',
            config('app.timezone', 'Asia/Manila')
        ));
        $sentOtps = [];
        Http::fake(function ($request) use (&$sentOtps) {
            $sentOtps[] = $request['params']['otp'];

            return Http::response([], 201);
        });
        $hearingId = $this->createHearing('OTP resend hearing');

        $this->post(route('public.hearing.registration.store', $hearingId), [
            'participant_name' => 'OTP Resend Participant',
            'participant_email' => 'otp-resend@example.test',
        ])->assertRedirect(route('public.hearing.registration.verify', $hearingId));

        $this->post(route('public.hearing.registration.resend-otp', $hearingId))
            ->assertRedirect(route('public.hearing.registration.verify', $hearingId))
            ->assertSessionHas('error', function (string $message) {
                return str_starts_with($message, 'Please wait ');
            });
        Http::assertSentCount(1);

        Carbon::setTestNow(now()->addMinutes(5));
        $this->post(route('public.hearing.registration.resend-otp', $hearingId))
            ->assertRedirect(route('public.hearing.registration.verify', $hearingId))
            ->assertSessionHas('success')
            ->assertSessionHas('otp_attempts', 0);

        Http::assertSentCount(2);
        $this->assertCount(2, $sentOtps);
        $this->assertNotSame($sentOtps[0], $sentOtps[1]);
        $this->post(route('public.hearing.registration.verify.store', $hearingId), [
            'otp' => $sentOtps[1],
        ])->assertRedirect(route('public.hearing.registration.create', $hearingId))
            ->assertSessionHas('attendance_hearing_registration_ids');

        $this->assertDatabaseHas('hearing_registrations', [
            'hearing_id' => $hearingId,
            'participant_email' => 'otp-resend@example.test',
            'registration_status' => 'pending',
        ]);
    }

    public function test_staff_invitation_sends_brevo_invitation_email(): void
    {
        Http::fake([
            'api.brevo.com/*' => Http::response([], 201),
        ]);
        $hearingId = $this->createHearing();
        $stakeholderId = (int) DB::table('stakeholders')->insertGetId([
            'name' => 'Invited Stakeholder',
            'email' => 'invited@example.test',
            'status' => 'active',
        ]);
        $this->actingAs($this->createUserWithRole('legislative_officer'));

        $this->post(route('hearings.stakeholders.invitations.store', [
            'hearing' => $hearingId,
            'stakeholder' => $stakeholderId,
        ]))->assertRedirect();

        $invitation = DB::table('hearing_invitations')->first();
        $this->assertNotNull($invitation);
        $this->assertNull($invitation->otp_hash);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request['templateId'] === 1
                && $request['to'][0]['email'] === 'invited@example.test'
                && $request['params']['stakeholderName'] === 'Invited Stakeholder'
                && str_contains($request['params']['invitationUrl'], '/invitations/');
        });
    }

    public function test_invitation_otp_is_sent_verified_and_acceptance_is_confirmed(): void
    {
        Http::fake([
            'api.brevo.com/*' => Http::response([], 201),
        ]);
        $hearingId = $this->createHearing('OTP invitation hearing');
        $stakeholderId = (int) DB::table('stakeholders')->insertGetId([
            'name' => 'OTP Stakeholder',
            'email' => 'otp@example.test',
            'status' => 'active',
        ]);
        $token = 'invitation-otp-flow-token';
        $invitationId = $this->createInvitation($hearingId, $stakeholderId, $token);

        $this->get(route('public.invitation.show', $token))
            ->assertOk()
            ->assertSee('Please verify that you are')
            ->assertSee('Send OTP Verification')
            ->assertDontSee('name="otp"');

        $this->get(route('public.invitation.verify.show', $token))
            ->assertOk()
            ->assertSee('Please verify that you are')
            ->assertSee('Send OTP Verification')
            ->assertDontSee('name="otp"');

        $this->post(route('public.invitation.request-otp', $token))
            ->assertRedirect(route('public.invitation.show', $token))
            ->assertSessionHas('success');

        $invitation = DB::table('hearing_invitations')->find($invitationId);
        $this->assertNotNull($invitation->otp_hash);
        Http::assertSent(function ($request) {
            return $request['templateId'] === 2
                && $request['to'][0]['email'] === 'otp@example.test'
                && preg_match('/\A[0-9]{6}\z/', $request['params']['otp']) === 1
                && $request['params']['otpExpiresIn'] === '3 minutes';
        });

        $this->post(route('public.invitation.request-otp', $token))
            ->assertRedirect(route('public.invitation.show', $token))
            ->assertSessionHas('error', function (string $message) {
                return str_starts_with($message, 'Please wait ');
            });
        Http::assertSentCount(1);

        $otp = null;
        Http::assertSent(function ($request) use (&$otp) {
            if ($request['templateId'] === 2) {
                $otp = $request['params']['otp'];
                return true;
            }

            return false;
        });

        $this->post(route('public.invitation.verify', $token), ['otp' => $otp])
            ->assertRedirect(route('public.invitation.accept', $token))
            ->assertSessionHas('success');

        $this->post(route('public.invitation.accept.store', $token))
            ->assertRedirect(route('public.invitation.accept', $token))
            ->assertSessionHas('attendance_hearing_registration_ids');
        $this->get(route('public.invitation.accept', $token))
            ->assertOk()
            ->assertSee('Invitation accepted');
        $this->assertDatabaseHas('hearing_registrations', [
            'hearing_id' => $hearingId,
            'stakeholder_id' => $stakeholderId,
            'registration_status' => 'approved',
        ]);
    }

    public function test_invalid_expired_and_used_invitation_links_are_rejected(): void
    {
        $hearingId = $this->createHearing();
        $stakeholderId = (int) DB::table('stakeholders')->insertGetId([
            'name' => 'Expired Stakeholder',
            'email' => 'expired@example.test',
            'status' => 'active',
        ]);
        $expiredToken = 'expired-invitation-token';
        $usedToken = 'used-invitation-token';
        $this->createInvitation(
            $hearingId,
            $stakeholderId,
            $expiredToken,
            now()->subMinute()
        );
        $this->createInvitation(
            $hearingId,
            $stakeholderId,
            $usedToken,
            now()->addHour(),
            now()
        );

        $this->get(route('public.invitation.show', 'invalid-token'))
            ->assertOk()
            ->assertSee('Invalid or expired invitation link.');
        $this->get(route('public.invitation.show', $expiredToken))
            ->assertOk()
            ->assertSee('This invitation is no longer valid.');
        $this->post(route('public.invitation.request-otp', $usedToken))
            ->assertOk()
            ->assertSee('This invitation is no longer valid.');
    }

    public function test_location_inside_radius_is_verified(): void
    {
        [$token] = $this->createLocationVerificationContext(
            '0.00000000',
            '0.00000000',
            100
        );

        $this->postCheckIn($token, [
            'latitude' => 0.0005,
            'longitude' => 0,
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_location_on_radius_boundary_is_inside(): void
    {
        [$token] = $this->createLocationVerificationContext(
            '0.00000000',
            '0.00000000',
            100
        );
        $boundaryLatitude = rad2deg(100 / 6371000);

        $this->postCheckIn($token, [
            'latitude' => $boundaryLatitude,
            'longitude' => 0,
        ])->assertOk()
            ->assertJsonPath('status', 'success');
    }

    public function test_location_outside_radius_is_rejected(): void
    {
        [$token] = $this->createLocationVerificationContext(
            '0.00000000',
            '0.00000000',
            100
        );

        $this->postCheckIn($token, [
            'latitude' => 0.002,
            'longitude' => 0,
        ])->assertForbidden()
            ->assertJsonPath('status', 'outside_geofence')
            ->assertJsonPath('message', 'You are outside the allowed area for this hearing.');
    }

    public function test_invalid_participant_coordinates_fail_server_validation(): void
    {
        [$token] = $this->createLocationVerificationContext(
            '0.00000000',
            '0.00000000',
            100
        );

        $this->postCheckIn($token, [
            'latitude' => 90.0001,
            'longitude' => 0,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'location_unavailable')
            ->assertJsonPath('errors.latitude.0', 'The latitude field must be between -90 and 90.');

        $this->postCheckIn($token, [
            'latitude' => 0,
            'longitude' => -180.0001,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'location_unavailable')
            ->assertJsonPath('errors.longitude.0', 'The longitude field must be between -180 and 180.');
    }

    public function test_missing_hearing_location_configuration_is_unavailable(): void
    {
        foreach ([
            [null, '0.00000000', 100],
            ['0.00000000', null, 100],
            ['0.00000000', '0.00000000', null],
            ['0.00000000', '0.00000000', 0],
            ['0.00000000', '0.00000000', 'invalid'],
        ] as [$latitude, $longitude, $radius]) {
            [$token] = $this->createLocationVerificationContext($latitude, $longitude, $radius);

            $this->postCheckIn($token, [
                'latitude' => 0,
                'longitude' => 0,
            ])->assertUnprocessable()
                ->assertJsonPath('status', 'location_unavailable')
                ->assertJsonPath('message', 'The hearing location is not configured for location verification.');
        }
    }

    public function test_client_cannot_override_venue_coordinates_or_radius(): void
    {
        [$token] = $this->createLocationVerificationContext(
            '0.00000000',
            '0.00000000',
            100
        );

        $this->postCheckIn($token, [
            'latitude' => 0.002,
            'longitude' => 0,
            'venue_latitude' => 0.002,
            'venue_longitude' => 0,
            'geofence_radius' => 1000,
        ])->assertForbidden()
            ->assertJsonPath('status', 'outside_geofence');
    }

    public function test_location_verification_uses_qr_hearing_not_client_hearing_id(): void
    {
        [$token, $hearingId] = $this->createLocationVerificationContext(
            '0.00000000',
            '0.00000000',
            100
        );

        $this->postCheckIn($token, [
            'latitude' => 0,
            'longitude' => 0,
            'hearing_id' => $this->createHearing('Client-selected Hearing'),
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'check_in_type' => 'qr',
        ]);
    }

    public function test_valid_on_time_qr_check_in_is_saved_as_qr_attendance(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckInContext(10, 60);

        $this->postCheckIn($token)->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('attendance_timing', 'on_time');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => 'present',
            'attendance_timing' => 'on_time',
            'check_in_type' => 'qr',
        ]);

        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->get(route('hearings.attendance-roster', $hearingId))
            ->assertOk()
            ->assertSee('Participant')
            ->assertSee('Present / On time')
            ->assertSee('QR');
    }

    public function test_valid_late_qr_check_in_is_classified_late(): void
    {
        [$token] = $this->createCheckInContext(-1, 60);

        $this->postCheckIn($token)->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('attendance_timing', 'late');
    }

    public function test_check_in_before_the_thirty_minute_window_is_rejected(): void
    {
        [$token] = $this->createCheckInContext(31, 90);

        $this->postCheckIn($token)->assertStatus(409)
            ->assertJsonPath('status', 'too_early')
            ->assertJsonPath('message', 'Check-in opens 30 minutes before the hearing starts.');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_at_the_start_of_the_thirty_minute_window_is_on_time(): void
    {
        [$token] = $this->createCheckInContext(30, 90);

        $this->postCheckIn($token)->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('attendance_timing', 'on_time');
    }

    public function test_check_in_at_hearing_start_is_classified_late(): void
    {
        [$token] = $this->createCheckInContext(0, 60);

        $this->postCheckIn($token)->assertOk()
            ->assertJsonPath('attendance_timing', 'late');
    }

    public function test_check_in_at_hearing_end_is_rejected(): void
    {
        [$token] = $this->createCheckInContext(-60, 0);

        $this->postCheckIn($token)->assertStatus(409)
            ->assertJsonPath('status', 'hearing_closed');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_check_in_after_hearing_end_is_rejected(): void
    {
        [$token] = $this->createCheckInContext(-90, -1);

        $this->postCheckIn($token)->assertStatus(409)
            ->assertJsonPath('status', 'hearing_closed');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_postponed_cancelled_and_completed_hearings_reject_qr_check_in(): void
    {
        foreach (['postponed', 'cancelled', 'completed'] as $status) {
            [$token, $hearingId] = $this->createCheckInContext(-5, 60);
            DB::table('hearings')->where('id', $hearingId)->update(['status' => $status]);

            $this->postCheckIn($token)->assertStatus(409)
                ->assertJsonPath('status', 'hearing_closed');
        }

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_registration_for_another_hearing_is_rejected(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $otherHearingId = $this->createHearing();
        $this->setHearingWindow($hearingId, now()->subMinutes(5), now()->addHour());
        $token = $this->createQrSession($hearingId, 'check_in');
        $registrationId = $this->createRegistration($otherHearingId, 'approved');
        $this->setSessionRegistrationIds([$registrationId]);

        $this->postCheckIn($token)->assertForbidden()
            ->assertJsonPath('status', 'registration_unavailable');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_unapproved_registrations_are_rejected(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $this->setHearingWindow($hearingId, now()->subMinutes(5), now()->addHour());
        $token = $this->createQrSession($hearingId, 'check_in');

        foreach (['pending', 'rejected', 'cancelled'] as $status) {
            $registrationId = $this->createRegistration($hearingId, $status);
            $this->setSessionRegistrationIds([$registrationId]);

            $this->postCheckIn($token)->assertForbidden()
                ->assertJsonPath('status', 'registration_unavailable');
        }

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_missing_participant_identity_is_rejected(): void
    {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $this->setHearingWindow($hearingId, now()->subMinutes(5), now()->addHour());
        $token = $this->createQrSession($hearingId, 'check_in');
        $this->setSessionRegistrationIds([]);

        $this->postCheckIn($token)->assertForbidden()
            ->assertJsonPath('status', 'registration_unavailable');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_outside_geofence_is_rejected_without_creating_attendance(): void
    {
        [$token] = $this->createCheckInContext(-5, 60);

        $this->postCheckIn($token, ['latitude' => 0.002])->assertForbidden()
            ->assertJsonPath('status', 'outside_geofence');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_location_exactly_on_geofence_boundary_is_accepted(): void
    {
        [$token] = $this->createCheckInContext(-5, 60);

        $this->postCheckIn($token, [
            'latitude' => rad2deg(100 / 6371000),
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_duplicate_check_in_is_rejected_without_changing_original_attendance(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckInContext(-5, 60);
        $originalTimestamp = now()->subMinute();
        $attendanceId = (int) DB::table('attendances')->insertGetId([
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => 'present',
            'attendance_timing' => 'on_time',
            'check_in_at' => $originalTimestamp,
            'check_in_type' => 'manual',
            'created_at' => $originalTimestamp,
            'updated_at' => $originalTimestamp,
        ]);

        $this->postCheckIn($token)->assertStatus(409)
            ->assertJsonPath('status', 'already_checked_in');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendanceId,
            'check_in_at' => $originalTimestamp,
            'attendance_timing' => 'on_time',
            'check_in_type' => 'manual',
        ]);
    }

    public function test_qr_check_in_does_not_convert_an_explicit_no_show(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckInContext(-5, 60);
        DB::table('attendances')->insert([
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => 'absent',
            'attendance_timing' => 'no_show',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postCheckIn($token)->assertStatus(409)
            ->assertJsonPath('status', 'no_show');
        $this->assertDatabaseHas('attendances', [
            'hearing_registration_id' => $registrationId,
            'status' => 'absent',
            'attendance_timing' => 'no_show',
            'check_in_at' => null,
        ]);
    }

    public function test_client_supplied_hearing_registration_timestamp_and_timing_are_ignored(): void
    {
        [$token, $hearingId, $registrationId] = $this->createCheckInContext(-5, 60);
        $otherHearingId = $this->createHearing('Client Hearing');
        $submittedRegistrationId = $this->createRegistration($otherHearingId, 'approved');

        $this->postCheckIn($token, [
            'hearing_id' => $otherHearingId,
            'hearing_registration_id' => $submittedRegistrationId,
            'check_in_at' => '2000-01-01 00:00:00',
            'attendance_timing' => 'early',
        ])->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('attendance_timing', 'late');

        $this->assertDatabaseHas('attendances', [
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'attendance_timing' => 'late',
            'check_in_type' => 'qr',
        ]);
        $this->assertDatabaseMissing('attendances', [
            'hearing_registration_id' => $submittedRegistrationId,
        ]);
        $this->assertNotSame(
            '2000-01-01 00:00:00',
            DB::table('attendances')->where('hearing_registration_id', $registrationId)->value('check_in_at')
        );
    }

    public function test_inactive_qr_session_is_rejected(): void
    {
        [$token] = $this->createCheckInContext(-5, 60, false);

        $this->postCheckIn($token)->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_expired_qr_session_is_rejected(): void
    {
        [$token] = $this->createCheckInContext(-5, 60);
        DB::table('dynamic_qr_sessions')->where('token', $token)
            ->update(['expires_at' => now()->subSecond()]);

        $this->postCheckIn($token)->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_refreshed_old_qr_is_rejected_for_check_in(): void
    {
        [$oldToken, $hearingId, $registrationId] = $this->createCheckInContext(-5, 60);
        $this->actingAs($this->createUserWithRole('staff_member'));
        $this->post(route('hearings.check-in-qr.refresh', $hearingId));
        $newToken = DB::table('dynamic_qr_sessions')->value('token');
        $this->setSessionRegistrationIds([$registrationId]);

        $this->postCheckIn($oldToken)->assertNotFound()
            ->assertJsonPath('status', 'invalid_qr');
        $this->postCheckIn($newToken)->assertOk()
            ->assertJsonPath('status', 'success');
    }

    public function test_client_cannot_override_geofence_values_during_check_in(): void
    {
        [$token] = $this->createCheckInContext(-5, 60);

        $this->postCheckIn($token, [
            'latitude' => 0.002,
            'venue_latitude' => 0.002,
            'venue_longitude' => 0,
            'geofence_radius' => 1000,
        ])->assertForbidden()
            ->assertJsonPath('status', 'outside_geofence');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_qr_check_in_requires_valid_browser_coordinates(): void
    {
        [$token] = $this->createCheckInContext(-5, 60);

        $this->postCheckIn($token, ['latitude' => 91])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'location_unavailable');
        $this->postCheckIn($token, ['longitude' => -181])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'location_unavailable');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_qr_check_in_requires_reported_accuracy_within_configured_limit(): void
    {
        config(['attendance.geofence_max_accuracy_meters' => 100]);
        [$token] = $this->createCheckInContext(-5, 60);

        $this->postCheckIn($token, ['accuracy' => 101])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'location_unavailable');
        $this->postJson(route('attendance.check-in-qr.check-in', $token), [
            'latitude' => 0,
            'longitude' => 0,
        ])->assertUnprocessable()
            ->assertJsonPath('status', 'location_unavailable');
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_forged_but_in_range_browser_location_is_not_presented_as_proof_of_physical_presence(): void
    {
        [$token] = $this->createCheckInContext(-5, 60);

        $this->get(route('attendance.check-in-qr.scan', $token))
            ->assertOk()
            ->assertSee('reported by your browser')
            ->assertSee('not cryptographic proof of physical presence');

        $this->postCheckIn($token, ['latitude' => 0.0005, 'accuracy' => 5])
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertDatabaseCount('attendances', 1);
    }

    private function createRegistration(
        int $hearingId,
        string $status,
        string $name = 'Participant',
        ?int $stakeholderId = null
    ): int {
        return (int) DB::table('hearing_registrations')->insertGetId([
            'hearing_id' => $hearingId,
            'stakeholder_id' => $stakeholderId,
            'participant_name' => $name,
            'participant_email' => strtolower(str_replace(' ', '.', $name)) . '@example.test',
            'participant_type' => $stakeholderId ? 'stakeholder' : 'public',
            'registration_status' => $status,
            'registered_at' => now(),
            'approved_at' => $status === 'approved' ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertAttendance(
        int $registrationId,
        int $hearingId,
        string $timing,
        ?string $checkInType,
        mixed $checkInAt = null,
        mixed $checkOutAt = null,
        ?string $checkoutState = 'pending',
        string $status = 'present',
        ?string $checkOutType = null
    ): void {
        DB::table('attendances')->insert([
            'hearing_id' => $hearingId,
            'hearing_registration_id' => $registrationId,
            'status' => $status,
            'attendance_timing' => $timing,
            'check_in_at' => $checkInAt,
            'check_in_type' => $checkInType,
            'check_out_at' => $checkOutAt,
            'check_out_type' => $checkOutType,
            'checkout_state' => $checkoutState,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createLocationVerificationContext(
        mixed $venueLatitude,
        mixed $venueLongitude,
        mixed $radius
    ): array {
        [$token, $hearingId, $registrationId] = $this->createCheckInContext(-5, 60);
        DB::table('hearings')->where('id', $hearingId)->update([
            'venue_latitude' => $venueLatitude,
            'venue_longitude' => $venueLongitude,
            'geofence_radius' => $radius,
        ]);

        return [$token, $hearingId, $registrationId];
    }

    private function createCheckOutScanContext(
        bool $withAttendance = true,
        bool $checkedIn = true,
        mixed $checkOutAt = null
    ): array {
        $hearingId = $this->createHearing('Check-Out Hearing');
        DB::table('hearings')->where('id', $hearingId)
            ->update(['end_time' => now()->subMinute()->format('H:i:s')]);
        $token = $this->createQrSession($hearingId, 'check_out');
        $registrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'Checkout Participant'
        );

        if ($withAttendance) {
            $this->insertAttendance(
                $registrationId,
                $hearingId,
                'on_time',
                'qr',
                $checkedIn ? now()->subHour() : null,
                $checkOutAt,
                $checkOutAt ? 'checked_out' : 'pending',
                'present',
                $checkOutAt ? 'manual' : null
            );
        }

        $this->withSession([
            'attendance_hearing_registration_ids' => [$registrationId],
        ]);

        return [$token, $hearingId, $registrationId];
    }

    private function createQrCheckOutContext(
        int $hearingEndOffsetMinutes,
        ?\DateTimeInterface $authorizedAt = null,
        bool $withAttendance = true,
        bool $checkedIn = true,
        ?\DateTimeInterface $checkInAt = null
    ): array {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing('QR Check-Out Hearing');
        DB::table('hearings')->where('id', $hearingId)->update([
            'hearing_date' => now()->toDateString(),
            'end_time' => now()->copy()->addMinutes($hearingEndOffsetMinutes)->format('H:i:s'),
        ]);
        $token = $this->createQrSession($hearingId, 'check_out');
        $registrationId = $this->createRegistration(
            $hearingId,
            'approved',
            'QR Check-Out Participant'
        );

        if ($withAttendance) {
            $checkInAt = $checkedIn ? ($checkInAt ?? now()->subHours(2)) : null;
            $this->insertAttendance(
                $registrationId,
                $hearingId,
                'late',
                'qr',
                $checkInAt
            );

            if ($authorizedAt) {
                DB::table('attendances')
                    ->where('hearing_registration_id', $registrationId)
                    ->update(['checkout_authorized_at' => $authorizedAt]);
            }
        }

        $this->withSession([
            'attendance_hearing_registration_ids' => [$registrationId],
        ]);

        return [$token, $hearingId, $registrationId, $withAttendance ? $checkInAt : null];
    }

    private function createCheckInContext(
        int $startOffsetMinutes,
        int $endOffsetMinutes,
        bool $active = true
    ): array {
        $this->freezeCheckInTime();
        $hearingId = $this->createHearing();
        $this->setHearingWindow(
            $hearingId,
            now()->addMinutes($startOffsetMinutes),
            now()->addMinutes($endOffsetMinutes)
        );
        DB::table('hearings')->where('id', $hearingId)->update([
            'venue_latitude' => 0,
            'venue_longitude' => 0,
            'geofence_radius' => 100,
        ]);
        $token = $this->createQrSession($hearingId, 'check_in', $active);
        $registrationId = $this->createRegistration($hearingId, 'approved');
        $this->setSessionRegistrationIds([$registrationId]);

        return [$token, $hearingId, $registrationId];
    }

    private function freezeCheckInTime(): void
    {
        Carbon::setTestNow(Carbon::parse(
            '2026-10-05 10:00:00',
            config('app.timezone', 'Asia/Manila')
        ));
    }

    private function setSessionRegistrationIds(array $registrationIds): void
    {
        $this->withSession([
            'attendance_hearing_registration_ids' => $registrationIds,
        ]);
    }

    private function postCheckIn(string $token, array $overrides = [])
    {
        return $this->postJson(route('attendance.check-in-qr.check-in', $token), array_merge([
            'latitude' => 0,
            'longitude' => 0,
            'accuracy' => 5,
        ], $overrides));
    }

    private function createHearing(string $title = 'Hearing'): int
    {
        $now = now();

        return (int) DB::table('hearings')->insertGetId([
            'title' => $title,
            'hearing_date' => $now->toDateString(),
            'start_time' => $now->copy()->addMinutes(10)->format('H:i:s'),
            'end_time' => $now->copy()->addHour()->format('H:i:s'),
            'status' => 'scheduled',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function setHearingWindow(int $hearingId, \DateTimeInterface $start, \DateTimeInterface $end): void
    {
        DB::table('hearings')->where('id', $hearingId)->update([
            'hearing_date' => $start->format('Y-m-d'),
            'start_time' => $start->format('H:i:s'),
            'end_time' => $end->format('H:i:s'),
        ]);
    }

    private function createQrSession(
        int $hearingId,
        string $sessionType,
        bool $isActive = true,
        ?\DateTimeInterface $expiresAt = null
    ): string {
        $token = bin2hex(random_bytes(32));
        DB::table('dynamic_qr_sessions')->insert([
            'hearing_id' => $hearingId,
            'session_type' => $sessionType,
            'token' => $token,
            'is_active' => $isActive,
            'expires_at' => $expiresAt ?? now()->addMinutes(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $token;
    }

    private function createUserWithRole(string $role): User
    {
        $roleId = (int) DB::table('roles')->insertGetId(['name' => $role]);
        $userId = (int) DB::table('users')->insertGetId([
            'name' => 'Staff User',
            'email' => uniqid('staff-', true) . '@example.test',
            'password' => 'password',
            'role_id' => $roleId,
            'is_active' => true,
        ]);

        return User::query()->findOrFail($userId);
    }

    private function createInvitation(
        int $hearingId,
        int $stakeholderId,
        string $token,
        ?\DateTimeInterface $tokenExpiresAt = null,
        ?\DateTimeInterface $usedAt = null
    ): int {
        return (int) DB::table('hearing_invitations')->insertGetId([
            'hearing_id' => $hearingId,
            'stakeholder_id' => $stakeholderId,
            'token_hash' => \Illuminate\Support\Facades\Hash::make($token),
            'token_expires_at' => $tokenExpiresAt ?? now()->addHour(),
            'invitation_status' => 'pending',
            'used_at' => $usedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
