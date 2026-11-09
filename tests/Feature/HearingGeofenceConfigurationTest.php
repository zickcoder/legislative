<?php

namespace Tests\Feature;

use App\Models\Hearing;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HearingGeofenceConfigurationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('hearings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('hearings');

        parent::tearDown();
    }

    public function test_migration_adds_nullable_geofence_columns_without_changing_existing_hearings(): void
    {
        $existingHearingId = (int) DB::table('hearings')->insertGetId([
            'title' => 'Existing Hearing',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $migration = require database_path(
            'migrations/2026_10_05_000002_add_geofence_location_to_hearings_table.php'
        );

        $migration->up();

        $this->assertTrue(Schema::hasColumn('hearings', 'venue_latitude'));
        $this->assertTrue(Schema::hasColumn('hearings', 'venue_longitude'));
        $this->assertTrue(Schema::hasColumn('hearings', 'geofence_radius'));
        $this->assertDatabaseHas('hearings', [
            'id' => $existingHearingId,
            'title' => 'Existing Hearing',
            'venue_latitude' => null,
            'venue_longitude' => null,
            'geofence_radius' => null,
        ]);
    }

    public function test_hearing_can_save_location_configuration(): void
    {
        Schema::table('hearings', function (Blueprint $table) {
            $table->decimal('venue_latitude', 10, 8)->nullable();
            $table->decimal('venue_longitude', 11, 8)->nullable();
            $table->integer('geofence_radius')->nullable();
        });

        $hearing = Hearing::create([
            'title' => 'Configured Hearing',
            'venue_latitude' => 14.59951234,
            'venue_longitude' => 120.98421234,
            'geofence_radius' => 150,
        ]);

        $this->assertDatabaseHas('hearings', [
            'id' => $hearing->id,
            'venue_latitude' => 14.59951234,
            'venue_longitude' => 120.98421234,
            'geofence_radius' => 150,
        ]);
    }
}
