<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Existing issues were created before approval workflow existed.
         * Treat them as already approved so the new workflow does not
         * unexpectedly put old issues back into pending approval.
         */
        DB::table('issues')
            ->where('status', 'open')
            ->update([
                'status' => 'approved',
            ]);

        Schema::table('issues', function (Blueprint $table) {
            $table->string('status', 40)
                ->default('pending_approval')
                ->change();

            $table->foreignId('approved_by')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('approved_at')
                ->nullable()
                ->after('approved_by');

            $table->foreignId('rejected_by')
                ->nullable()
                ->after('approved_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('rejected_at')
                ->nullable()
                ->after('rejected_by');

            $table->text('rejection_reason')
                ->nullable()
                ->after('rejected_at');

        });
    }

    public function down(): void
    {
        Schema::table('issues', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['rejected_by']);

            $table->dropIndex(['status', 'created_at']);

            $table->dropColumn([
                'approved_by',
                'approved_at',
                'rejected_by',
                'rejected_at',
                'rejection_reason',
            ]);
        });

        Schema::table('issues', function (Blueprint $table) {
            $table->string('status', 40)
                ->default('open')
                ->change();
        });
    }
};