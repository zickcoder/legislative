<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add checkout_state enum column if missing
        if (!Schema::hasColumn('attendances', 'checkout_state')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->enum('checkout_state', ['pending', 'checked_out', 'missing', 'manually_resolved'])
                      ->default('pending')
                      ->after('check_out_type');
            });
        }

        // Add checkout_authorized_at timestamp column if missing
        if (!Schema::hasColumn('attendances', 'checkout_authorized_at')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->timestamp('checkout_authorized_at')
                      ->nullable()
                      ->after('checkout_state');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['checkout_state', 'checkout_authorized_at']);
        });
    }
};