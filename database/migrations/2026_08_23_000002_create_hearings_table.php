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
        if (!Schema::hasTable('hearings')) {
            // Case A: Table does not exist - create it with full schema
            Schema::create('hearings', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('legislative_matter');
                $table->date('hearing_date');
                $table->time('start_time');
                $table->time('end_time');
                $table->string('venue');
                $table->text('agenda')->nullable();
                $table->string('status')->default('scheduled');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade');
                $table->timestamps();
            });
        } else {
            // Case B: Table already exists - verify and add missing schema elements
            // Check and add title column if missing
            if (!Schema::hasColumn('hearings', 'title')) {
                throw new Exception("Column 'title' is missing from hearings table. Manual intervention required.");
            }

            // Check and add description column if missing
            if (!Schema::hasColumn('hearings', 'description')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->text('description')->nullable()->after('title');
                });
            }

            // Check and add legislative_matter column if missing
            if (!Schema::hasColumn('hearings', 'legislative_matter')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->string('legislative_matter')->after('description');
                });
            }

            // Check and add hearing_date column if missing
            if (!Schema::hasColumn('hearings', 'hearing_date')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->date('hearing_date')->after('legislative_matter');
                });
            }

            // Check and add start_time column if missing
            if (!Schema::hasColumn('hearings', 'start_time')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->time('start_time')->after('hearing_date');
                });
            }

            // Check and add end_time column if missing
            if (!Schema::hasColumn('hearings', 'end_time')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->time('end_time')->after('start_time');
                });
            }

            // Check and add venue column if missing
            if (!Schema::hasColumn('hearings', 'venue')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->string('venue')->after('end_time');
                });
            }

            // Check and add agenda column if missing
            if (!Schema::hasColumn('hearings', 'agenda')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->text('agenda')->nullable()->after('venue');
                });
            }

            // Check and add status column if missing
            if (!Schema::hasColumn('hearings', 'status')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->string('status')->default('scheduled')->after('agenda');
                });
            } else {
                // Verify status column has default value
                $defaultValue = DB::select(
                    "SELECT COLUMN_DEFAULT
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'hearings'
                       AND COLUMN_NAME = 'status'"
                )[0]->COLUMN_DEFAULT;

                // If no default is set, add it
                if (empty($defaultValue) || $defaultValue === 'NULL') {
                    DB::statement("ALTER TABLE hearings ALTER COLUMN status SET DEFAULT 'scheduled'");
                }
            }

            // Check and add notes column if missing
            if (!Schema::hasColumn('hearings', 'notes')) {
                Schema::table('hearings', function (Blueprint $table) {
                    $table->text('notes')->nullable()->after('status');
                });
            }

            // Check and add created_by column if missing
            if (!Schema::hasColumn('hearings', 'created_by')) {
                throw new Exception("Column 'created_by' is missing from hearings table. Manual intervention required.");
            } else {
                // Verify created_by column type and add foreign key if missing
                // First check if the foreign key constraint exists
                $fkExists = DB::select(
                    "SELECT COUNT(*) as count
                     FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'hearings'
                       AND COLUMN_NAME = 'created_by'
                       AND REFERENCED_TABLE_NAME = 'users'
                       AND REFERENCED_COLUMN_NAME = 'id'"
                )[0]->count > 0;

                if (!$fkExists) {
                    // Check for orphaned values before adding foreign key
                    $orphanCount = DB::select(
                        "SELECT COUNT(*) as orphan_count
                         FROM hearings h
                         LEFT JOIN users u ON h.created_by = u.id
                         WHERE h.created_by IS NOT NULL AND u.id IS NULL"
                    )[0]->orphan_count;

                    if ($orphanCount > 0) {
                        throw new Exception("Cannot add foreign key constraint to created_by column: orphaned values exist that do not reference users.id. Please resolve orphaned records before migration.");
                    }

                    // Add the foreign key constraint
                    DB::statement(
                        "ALTER TABLE hearings
                         ADD CONSTRAINT hearings_created_by_foreign
                         FOREIGN KEY (created_by)
                         REFERENCES users(id)
                         ON DELETE CASCADE"
                    );
                }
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