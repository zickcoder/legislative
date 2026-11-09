<?php

namespace Tests\Feature;

use App\Models\HearingRegistration;
use App\Services\AttendanceParticipantResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

class AttendanceParticipantResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('hearing_registrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hearing_id');
            $table->string('registration_status');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('hearing_registrations');

        parent::tearDown();
    }

    public function test_it_resolves_a_participants_approved_registration_for_a_hearing(): void
    {
        $registrationId = $this->createRegistration(24, 'approved');
        Session::put('attendance_hearing_registration_ids', [$registrationId]);

        $registration = app(AttendanceParticipantResolver::class)->resolveForHearing(24);

        $this->assertInstanceOf(HearingRegistration::class, $registration);
        $this->assertSame($registrationId, (int) $registration->id);
    }

    public function test_it_selects_the_registration_matching_the_requested_hearing(): void
    {
        $firstHearingRegistrationId = $this->createRegistration(24, 'approved');
        $secondHearingRegistrationId = $this->createRegistration(25, 'approved');
        Session::put('attendance_hearing_registration_ids', [
            $firstHearingRegistrationId,
            $secondHearingRegistrationId,
        ]);

        $registration = app(AttendanceParticipantResolver::class)->resolveForHearing(25);

        $this->assertInstanceOf(HearingRegistration::class, $registration);
        $this->assertSame($secondHearingRegistrationId, (int) $registration->id);
    }

    public function test_it_rejects_a_registration_for_another_hearing(): void
    {
        $registrationId = $this->createRegistration(24, 'approved');
        Session::put('attendance_hearing_registration_ids', [$registrationId]);

        $this->assertNull(app(AttendanceParticipantResolver::class)->resolveForHearing(25));
    }

    public function test_it_rejects_pending_rejected_and_cancelled_registrations(): void
    {
        foreach (['pending', 'rejected', 'cancelled'] as $status) {
            $registrationId = $this->createRegistration(24, $status);
            Session::put('attendance_hearing_registration_ids', [$registrationId]);

            $this->assertNull(app(AttendanceParticipantResolver::class)->resolveForHearing(24));
        }
    }

    public function test_it_rejects_nonexistent_registration_ids_from_the_session(): void
    {
        Session::put('attendance_hearing_registration_ids', [999]);

        $this->assertNull(app(AttendanceParticipantResolver::class)->resolveForHearing(24));
    }

    public function test_it_rejects_an_empty_or_missing_registration_id_array(): void
    {
        Session::forget('attendance_hearing_registration_ids');
        $resolver = app(AttendanceParticipantResolver::class);

        $this->assertNull($resolver->resolveForHearing(24));

        Session::put('attendance_hearing_registration_ids', []);

        $this->assertNull($resolver->resolveForHearing(24));
    }

    private function createRegistration(int $hearingId, string $status): int
    {
        return (int) DB::table('hearing_registrations')->insertGetId([
            'hearing_id' => $hearingId,
            'registration_status' => $status,
        ]);
    }
}
