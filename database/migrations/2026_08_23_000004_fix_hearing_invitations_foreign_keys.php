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
    // This migration uses MySQL-specific information_schema queries.
    // Skip it when running tests with SQLite.
    if (DB::connection()->getDriverName() !== 'mysql') {
        return;
    }

    // Check if hearing_invitations table exists
    if (!Schema::hasTable('hearing_invitations')) {
        return;
    }

    // Validate and fix hearing_id -> hearings
    if (Schema::hasTable('hearings')) {
        $this->validateAndAddForeignKey(
            'hearing_invitations',
            'hearing_id',
            'hearings',
            'id',
            false,
            'cascade'
        );
    }

    // Validate and fix stakeholder_id -> stakeholders (nullable)
    if (Schema::hasTable('stakeholders')) {
        $this->validateAndAddForeignKey(
            'hearing_invitations',
            'stakeholder_id',
            'stakeholders',
            'id',
            true,
            'restrict'
        );
    }

    // Validate and fix created_by -> users
    if (Schema::hasTable('users')) {
        $this->validateAndAddForeignKey(
            'hearing_invitations',
            'created_by',
            'users',
            'id',
            false,
            'restrict'
        );
    }
}

    /**
     * Validate existing data and add foreign key constraint if safe.
     *
     * @param string $table
     * @param string $column
     * @param string $referencedTable
     * @param string $referencedColumn
     * @param bool $isNullable true if column should be nullable, false if NOT NULL
     * @param string $onDelete
     * @throws \Exception
     */
    private function validateAndAddForeignKey(string $table, string $column, string $referencedTable, string $referencedColumn, bool $isNullable, string $onDelete): void
    {
        // 1. Check current column nullability and type (we assume it's already an unsigned big integer)
        $columnInfo = DB::select(
            "SELECT IS_NULLABLE, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?",
            [$table, $column]
        )[0];

        // 2. Validate existing data
        $nullCheck = "SELECT COUNT(*) as null_count FROM {$table} WHERE {$column} IS NULL";
        $nullCount = DB::select($nullCheck)[0]->null_count;

        if (!$isNullable && $nullCount > 0) {
            throw new \Exception("Validation failed: column {$table}.{$column} contains {$nullCount} NULL value(s) but MUST be NOT NULL for foreign key to {$referencedTable}.{$referencedColumn}.");
        }

        // Check for orphaned non-NULL values
        $orphanCheck = "SELECT COUNT(*) as orphan_count
                       FROM {$table} t
                       LEFT JOIN {$referencedTable} r ON t.{$column} = r.{$referencedColumn}
                       WHERE t.{$column} IS NOT NULL AND r.{$referencedColumn} IS NULL";
        $orphanCount = DB::select($orphanCheck)[0]->orphan_count;

        if ($orphanCount > 0) {
            throw new \Exception("Validation failed: column {$table}.{$column} contains {$orphanCount} orphaned value(s) that do not exist in {$referencedTable}.{$referencedColumn}.");
        }

        // 3. Check if foreign key constraint already exists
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

        // 4. If validation passes, alter column nullability if needed and add foreign key
        if (!$fkExists) {
            // If column is currently nullable and we need to make it NOT NULL, alter it
            if (!$isNullable && $columnInfo->IS_NULLABLE == 'YES') {
                DB::statement("ALTER TABLE {$table} MODIFY {$column} BIGINT UNSIGNED NOT NULL");
            }

            // Add foreign key constraint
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
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We will not drop foreign keys or change nullability in down() as they may be needed
        // This is a conservative approach to avoid breaking existing data
        // If foreign keys need to be removed, it should be done explicitly
    }
        };
    

