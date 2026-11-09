<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;


return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('hearing_registrations')) {
            // Case A: Table does not exist - create it with full schema
            Schema::create('hearing_registrations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hearing_id')
                    ->constrained()
                    ->onDelete('cascade');
                $table->foreignId('stakeholder_id')
                    ->nullable()
                    ->constrained()
                    ->onDelete('set null');
                $table->string('participant_name');
                $table->string('participant_email');
                $table->string('participant_phone')->nullable();
                $table->string('organization')->nullable();
                $table->string('participant_type');
                $table->string('registration_status')->default('pending');
                $table->datetime('registered_at');
                $table->datetime('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        } else {
            // Case B: Table already exists - verify and add missing schema elements

            // Check and add hearing_id column if missing
            if (!Schema::hasColumn('hearing_registrations', 'hearing_id')) {
                throw new Exception("Column 'hearing_id' is missing from hearing_registrations table. Manual intervention required.");
            } else {
                // Verify hearing_id foreign key constraint exists
                $fkExists = DB::select(
                    "SELECT COUNT(*) as count
                     FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'hearing_registrations'
                       AND COLUMN_NAME = 'hearing_id'
                       AND REFERENCED_TABLE_NAME = 'hearings'
                       AND REFERENCED_COLUMN_NAME = 'id'"
                )[0]->count > 0;

                if (!$fkExists) {
                    // Check for orphaned values before adding foreign key
                    $orphanCount = DB::select(
                        "SELECT COUNT(*) as orphan_count
                         FROM hearing_registrations hr
                         LEFT JOIN hearings h ON hr.hearing_id = h.id
                         WHERE hr.hearing_id IS NOT NULL AND h.id IS NULL"
                    )[0]->orphan_count;

                    if ($orphanCount > 0) {
                        throw new Exception("Cannot add foreign key constraint to hearing_id column: orphaned values exist that do not reference hearings.id. Please resolve orphaned records before migration.");
                    }

                    // Add the foreign key constraint
                    DB::statement(
                        "ALTER TABLE hearing_registrations
                         ADD CONSTRAINT hearing_registrations_hearing_id_foreign
                         FOREIGN KEY (hearing_id)
                         REFERENCES hearings(id)
                         ON DELETE CASCADE"
                    );
                }
            }

            // Check and add stakeholder_id column if missing
            if (!Schema::hasColumn('hearing_registrations', 'stakeholder_id')) {
                throw new Exception("Column 'stakeholder_id' is missing from hearing_registrations table. Manual intervention required.");
            } else {
                // Verify stakeholder_id foreign key constraint exists (it's nullable)
                $fkExists = DB::select(
                    "SELECT COUNT(*) as count
                     FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'hearing_registrations'
                       AND COLUMN_NAME = 'stakeholder_id'
                       AND REFERENCED_TABLE_NAME = 'stakeholders'
                       AND REFERENCED_COLUMN_NAME = 'id'"
                )[0]->count > 0;

                if (!$fkExists) {
                    // Check for orphaned values before adding foreign key (only for non-null values)
                    $orphanCount = DB::select(
                        "SELECT COUNT(*) as orphan_count
                         FROM hearing_registrations hr
                         LEFT JOIN stakeholders s ON hr.stakeholder_id = s.id
                         WHERE hr.stakeholder_id IS NOT NULL AND s.id IS NULL"
                    )[0]->orphan_count;
                    if ($orphanCount > 0) {
                        throw new Exception("Cannot add foreign key constraint to stakeholder_id column: orphaned values exist that do not reference stakeholders.id. Please resolve orphaned records before migration.");
                    }
                    // Add the foreign key constraint
                    DB::statement(
                        "ALTER TABLE hearing_registrations
                         ADD CONSTRAINT hearing_registrations_stakeholder_id_foreign
                         FOREIGN KEY (stakeholder_id)
                         REFERENCES stakeholders(id)
                         ON DELETE SET NULL"
                    );
                }
            }
            // Check and add participant_name column if missing
            if (!Schema::hasColumn('hearing_registrations', 'participant_name')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->string('participant_name')->after('stakeholder_id');
                });
            }
            // Check and add participant_email column if missing
            if (!Schema::hasColumn('hearing_registrations', 'participant_email')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->string('participant_email')->after('participant_name');
                });
            }
            // Check and add participant_phone column if missing
            if (!Schema::hasColumn('hearing_registrations', 'participant_phone')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->string('participant_phone')->nullable()->after('participant_email');
                });
            }
            // Check and add organization column if missing
            if (!Schema::hasColumn('hearing_registrations', 'organization')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->string('organization')->nullable()->after('participant_phone');
                });
            }
            // Check and add participant_type column if missing
            if (!Schema::hasColumn('hearing_registrations', 'participant_type')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->string('participant_type')->after('organization');
                });
            }
            // Check and add registration_status column if missing
            if (!Schema::hasColumn('hearing_registrations', 'registration_status')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->string('registration_status')->default('pending')->after('participant_type');
                });
            } else {
                // Verify registration_status column has default value
                $defaultValue = DB::select(
                    "SELECT COLUMN_DEFAULT
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'hearing_registrations'
                       AND COLUMN_NAME = 'registration_status'"
                )[0]->COLUMN_DEFAULT;
                // If no default is set, add it
                if (empty($defaultValue) || $defaultValue === 'NULL') {
                    DB::statement("ALTER TABLE hearing_registrations ALTER COLUMN registration_status SET DEFAULT 'pending'");
                }
            }
            // Check and add registered_at column if missing
            if (!Schema::hasColumn('hearing_registrations', 'registered_at')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->datetime('registered_at')->after('registration_status');
                });
            }
            // Check and add approved_at column if missing
            if (!Schema::hasColumn('hearing_registrations', 'approved_at')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->datetime('approved_at')->nullable()->after('registered_at');
                });
            }
            // Check and add notes column if missing
            if (!Schema::hasColumn('hearing_registrations', 'notes')) {
                Schema::table('hearing_registrations', function (Blueprint $table) {
                    $table->text('notes')->nullable()->after('approved_at');
                });
            }
            // Timestamps should already exist from previous migrations
            // Note: We won't add created_at/updated_at if missing as it could be complex
            // These should already exist from the initial table creation
        }
    }
    /**
     * Reverse the migrations.
     *
     * This is a conservative down() method for a reconciliation migration.
     * Since this migration may run on existing tables, we do not attempt to
     * reverse any schema changes to avoid accidentally dropping columns,
     * indexes, or constraints that may have existed before this migration
     * or been modified by other processes.
     */
    public function down(): void
    {
        // Intentionally left empty to prevent accidental data loss.
        // This migration is designed to be additive/safe-for-existing-tables.
        // To reverse specific changes, manually inspect and execute the
        // necessary SQL statements based on your actual database state.
    }
};