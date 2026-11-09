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
        if (!Schema::hasTable('attendances')) {
            // Case A: Table does not exist - create it with full schema
            Schema::create('attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('hearing_id')
                    ->constrained()
                    ->onDelete('cascade');
                $table->foreignId('hearing_registration_id')
                    ->constrained()
                    ->onDelete('cascade');
                $table->enum('status', ['present', 'absent'])
                    ->nullable();
                $table->enum('attendance_timing', ['early', 'on_time', 'late', 'no_show'])
                    ->nullable();
                $table->timestamp('check_in_at')->nullable();
                $table->timestamp('check_out_at')->nullable();
                $table->string('notes')->nullable();
                $table->string('check_in_type', 50)->nullable();
                $table->string('check_out_type', 50)->nullable();
                $table->timestamps();

                // Prevent multiple attendance records for the same hearing registration
                $table->unique('hearing_registration_id');
            });
        } else {
            // Case B: Table already exists - validate existing data, then add missing columns/indexes/constraints

            // Validate hearing_id column: must be NOT NULL and reference existing hearings
            $this->validateAttendancesHearingId();

            // Validate hearing_registration_id column: must be NOT NULL and reference existing hearing_registrations
            $this->validateAttendancesHearingRegistrationId();

            // Validate unique hearing_registration_id: no duplicates
            $this->validateAttendancesUniqueHearingRegistrationId();

            // Add missing columns (if they are missing) - these are nullable, so safe
            $this->addMissingColumns();

            // Ensure hearing_id FK exists (if not already present)
            $this->ensureForeignKeyExists(
                'attendances',
                'hearing_id',
                'hearings',
                'id',
                'cascade'
            );

            // Ensure hearing_registration_id FK exists (if not already present)
            $this->ensureForeignKeyExists(
                'attendances',
                'hearing_registration_id',
                'hearing_registrations',
                'id',
                'cascade'
            );

            // Ensure unique constraint on hearing_registration_id (if not already present)
            $this->ensureUniqueIndexExists(
                'attendances',
                'hearing_registration_id',
                'attendances_hearing_registration_id_unique'
            );
        }
    }

    /**
     * Validate hearing_id column: not null and valid references.
     *
     * @throws Exception
     */
    private function validateAttendancesHearingId(): void
    {
        // Check column exists
        if (!Schema::hasColumn('attendances', 'hearing_id')) {
            throw new Exception("Column hearing_id is missing from attendances table.");
        }

        // Check for NULL values
        $nullCount = DB::table('attendances')
            ->whereNull('hearing_id')
            ->count();

        if ($nullCount > 0) {
            throw new Exception("Validation failed: attendances.hearing_id contains {$nullCount} NULL value(s) but MUST be NOT NULL for foreign key to hearings.id.");
        }

        // Check for orphaned values
        $orphanCount = DB::select(
            "SELECT COUNT(*) as orphan_count
             FROM attendances a
             LEFT JOIN hearings h ON a.hearing_id = h.id
             WHERE a.hearing_id IS NOT NULL AND h.id IS NULL"
        )[0]->orphan_count;

        if ($orphanCount > 0) {
            throw new Exception("Validation failed: attendances.hearing_id contains {$orphanCount} orphaned value(s) that do not exist in hearings.id.");
        }
    }

    /**
     * Validate hearing_registration_id column: not null and valid references.
     *
     * @throws Exception
     */
    private function validateAttendancesHearingRegistrationId(): void
    {
        // Check column exists
        if (!Schema::hasColumn('attendances', 'hearing_registration_id')) {
            throw new Exception("Column hearing_registration_id is missing from attendances table.");
        }

        // Check for NULL values
        $nullCount = DB::table('attendances')
            ->whereNull('hearing_registration_id')
            ->count();

        if ($nullCount > 0) {
            throw new Exception("Validation failed: attendances.hearing_registration_id contains {$nullCount} NULL value(s) but MUST be NOT NULL for foreign key to hearing_registrations.id.");
        }

        // Check for orphaned values
        $orphanCount = DB::select(
            "SELECT COUNT(*) as orphan_count
             FROM attendances a
             LEFT JOIN hearing_registrations hr ON a.hearing_registration_id = hr.id
             WHERE a.hearing_registration_id IS NOT NULL AND hr.id IS NULL"
        )[0]->orphan_count;

        if ($orphanCount > 0) {
            throw new Exception("Validation failed: attendances.hearing_registration_id contains {$orphanCount} orphaned value(s) that do not exist in hearing_registrations.id.");
        }
    }

    /**
     * Validate unique hearing_registration_id: no duplicates.
     *
     * @throws Exception
     */
    private function validateAttendancesUniqueHearingRegistrationId(): void
    {
        // Check column exists
        if (!Schema::hasColumn('attendances', 'hearing_registration_id')) {
            throw new Exception("Column hearing_registration_id is missing from attendances table.");
        }

        $duplicateCount = DB::select(
            "SELECT COUNT(*) as duplicate_count
             FROM (
                 SELECT hearing_registration_id, COUNT(*) as cnt
                 FROM attendances
                 GROUP BY hearing_registration_id
                 HAVING cnt > 1
             ) dup"
        )[0]->duplicate_count;

        if ($duplicateCount > 0) {
            throw new Exception("Validation failed: attendances.hearing_registration_id contains {$duplicateCount} duplicate value(s). Unique constraint cannot be added.");
        }
    }

    /**
     * Add missing columns (nullable columns that are safe to add).
     */
    private function addMissingColumns(): void
    {
        // Add attendance_timing if missing
        if (!Schema::hasColumn('attendances', 'attendance_timing')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->enum('attendance_timing', ['early', 'on_time', 'late', 'no_show'])
                    ->nullable()
                    ->after('hearing_registration_id');
            });
        }

        // Add check_in_type if missing
        if (!Schema::hasColumn('attendances', 'check_in_type')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('check_in_type', 50)->nullable()->after('check_in_at');
            });
        }

        // Add check_out_type if missing
        if (!Schema::hasColumn('attendances', 'check_out_type')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('check_out_type', 50)->nullable()->after('check_out_at');
            });
        }

        // Ensure status column exists (should already, but add if missing for safety)
        if (!Schema::hasColumn('attendances', 'status')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->enum('status', ['present', 'absent'])->nullable();
            });
        }

        // Ensure notes column exists (should already, but add if missing for safety)
        if (!Schema::hasColumn('attendances', 'notes')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('notes')->nullable();
            });
        }
    }

    /**
     * Ensure foreign key constraint exists (add if missing).
     *
     * @param string $table
     * @param string $column
     * @param string $referencedTable
     * @param string $referencedColumn
     * @param string $onDelete
     */
    private function ensureForeignKeyExists(string $table, string $column, string $referencedTable, string $referencedColumn, string $onDelete): void
    {
        $fkExists = DB::select(
            "SELECT COUNT(*) as count
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME = ?
               AND REFERENCED_COLUMN_NAME = ?",
            [$table, $column, $referencedTable, $referencedColumn]
        )[0]->count > 0;

        if (!$fkExists) {
            DB::statement(
                "ALTER TABLE {$table}
                 ADD CONSTRAINT {$table}_{$column}_foreign
                 FOREIGN KEY ({$column})
                 REFERENCES {$referencedTable}({$referencedColumn})
                 ON DELETE {$onDelete}"
            );
        }
    }

    /**
     * Ensure unique index exists (add if missing).
     *
     * @param string $table
     * @param string $column
     * @param string $indexName
     */
    private function ensureUniqueIndexExists(string $table, string $column, string $indexName): void
    {
        $indexExists = DB::select(
            "SELECT COUNT(*) as count
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?
               AND NON_UNIQUE = 0",
            [$table, $indexName]
        )[0]->count > 0;

        if (!$indexExists) {
            DB::statement("ALTER TABLE {$table} ADD UNIQUE {$indexName} ({$column})");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We will not drop the table because it might have existed before.
        // Instead, we drop only the columns and index that we may have added in this migration.
        // Note: This down() is not guaranteed to restore the exact previous state if the table
        // did not exist before and we created it, but it will not delete existing data in the
        // preserved columns (hearing_id, status, notes, etc.). It is a conservative rollback.

        if (Schema::hasTable('attendances')) {
            Schema::table('attendances', function (Blueprint $table) {
                // Drop columns that we added in this migration (if they exist)
                if (Schema::hasColumn('attendances', 'attendance_timing')) {
                    $table->dropColumn('attendance_timing');
                }
                if (Schema::hasColumn('attendances', 'check_in_type')) {
                    $table->dropColumn('check_in_type');
                }
                if (Schema::hasColumn('attendances', 'check_out_type')) {
                    $table->dropColumn('check_out_type');
                }

                // Drop the unique constraint we added (if it exists) by name
                $indexName = 'attendances_hearing_registration_id_unique';
                if (Schema::hasIndex('attendances', $indexName)) {
                    $table->dropUnique($indexName);
                }

                // Note: We do not attempt to drop foreign keys, hearing_id, status, or notes columns
                // because they may have existed before. Dropping them could cause data loss.
                // The foreign key and columns are left as-is.
            });
        }
    }
};