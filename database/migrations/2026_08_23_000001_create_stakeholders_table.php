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
        if (!Schema::hasTable('stakeholders')) {
            // Case A: Table does not exist - create it with full schema
            Schema::create('stakeholders', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('stakeholder_type')->nullable();
                $table->string('organization')->nullable();
                $table->string('email')->unique();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->text('notes')->nullable();
                $table->string('status')->default('active');
                $table->timestamps();
            });
        } else {
            // Case B: Table already exists - verify and add missing schema elements

            // Check and add name column if missing (should not happen in practice, but for completeness)
            if (!Schema::hasColumn('stakeholders', 'name')) {
                throw new \Exception("Column 'name' is missing from stakeholders table. Manual intervention required.");
            }

            // Check and add stakeholder_type column if missing
            if (!Schema::hasColumn('stakeholders', 'stakeholder_type')) {
                Schema::table('stakeholders', function (Blueprint $table) {
                    $table->string('stakeholder_type')->nullable()->after('name');
                });
            }

            // Check and add organization column if missing
            if (!Schema::hasColumn('stakeholders', 'organization')) {
                Schema::table('stakeholders', function (Blueprint $table) {
                    $table->string('organization')->nullable()->after('stakeholder_type');
                });
            }

            // Check and add email column if missing
            if (!Schema::hasColumn('stakeholders', 'email')) {
                throw new \Exception("Column 'email' is missing from stakeholders table. Manual intervention required.");
            } else {
                // Verify email column is unique if it exists
                $uniqueIndexExists = DB::select(
                    "SELECT COUNT(*) as count
                     FROM information_schema.STATISTICS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'stakeholders'
                       AND INDEX_NAME = 'stakeholders_email_unique'
                       AND NON_UNIQUE = 0"
                )[0]->count > 0;

                if (!$uniqueIndexExists) {
                    // Check for duplicate emails before adding unique constraint
                    $duplicateCount = DB::select(
                        "SELECT COUNT(*) as duplicate_count
                         FROM (
                             SELECT email, COUNT(*) as cnt
                             FROM stakeholders
                             GROUP BY email
                             HAVING cnt > 1
                         ) dup"
                    )[0]->duplicate_count;

                    if ($duplicateCount > 0) {
                        throw new \Exception("Cannot add unique constraint to email column: duplicate email values exist. Please resolve duplicates before migration.");
                    }

                    DB::statement("ALTER TABLE stakeholders ADD UNIQUE stakeholders_email_unique (email)");
                }
            }

            // Check and add phone column if missing
            if (!Schema::hasColumn('stakeholders', 'phone')) {
                Schema::table('stakeholders', function (Blueprint $table) {
                    $table->string('phone')->nullable()->after('email');
                });
            }

            // Check and add address column if missing
            if (!Schema::hasColumn('stakeholders', 'address')) {
                Schema::table('stakeholders', function (Blueprint $table) {
                    $table->text('address')->nullable()->after('phone');
                });
            }

            // Check and add notes column if missing
            if (!Schema::hasColumn('stakeholders', 'notes')) {
                Schema::table('stakeholders', function (Blueprint $table) {
                    $table->text('notes')->nullable()->after('address');
                });
            }

            // Check and add status column if missing
            if (!Schema::hasColumn('stakeholders', 'status')) {
                Schema::table('stakeholders', function (Blueprint $table) {
                    $table->string('status')->default('active')->after('notes');
                });
            } else {
                // Verify status column has default value
                $defaultValue = DB::select(
                    "SELECT COLUMN_DEFAULT
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'stakeholders'
                       AND COLUMN_NAME = 'status'"
                )[0]->COLUMN_DEFAULT;

                // If no default is set, add it
                if (empty($defaultValue) || $defaultValue === 'NULL') {
                    DB::statement("ALTER TABLE stakeholders ALTER COLUMN status SET DEFAULT 'active'");
                }
            }

            // Timestamps should already exist from previous migrations, but we'll check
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