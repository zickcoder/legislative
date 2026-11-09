<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * MODULE 06
         * Current Response & Action Tracking record.
         * One tracking record belongs to one Issue.
         */
        Schema::create('response_action_tracking', function (Blueprint $table) {
            $table->id();

            $table->string('action_reference', 50)->unique();

            $table->foreignId('issue_id')
                ->unique()
                ->constrained('issues')
                ->cascadeOnDelete();

            $table->string('tracking_status', 40)
                ->default('pending_deliberation');

            $table->string('committee_decision', 20)
                ->nullable();

            $table->text('action_taken_notes')
                ->nullable();

            $table->text('justification_notes')
                ->nullable();

            $table->timestamp('finalized_at')
                ->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Explicit short index names for MySQL compatibility.
            $table->index(
                ['tracking_status', 'finalized_at'],
                'rat_status_finalized_idx'
            );

            $table->index(
                ['committee_decision', 'finalized_at'],
                'rat_decision_finalized_idx'
            );
        });

        /*
         * Immutable history of every status/decision change.
         */
        Schema::create('response_action_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('response_action_tracking_id')
                ->constrained('response_action_tracking')
                ->cascadeOnDelete();

            $table->string('previous_status', 40)
                ->nullable();

            $table->string('new_status', 40);

            $table->string('committee_decision', 20)
                ->nullable();

            $table->text('action_taken_notes')
                ->nullable();

            $table->text('justification_notes')
                ->nullable();

            $table->foreignId('changed_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('changed_at');

            // Explicit short index name for MySQL compatibility.
            $table->index(
                ['response_action_tracking_id', 'changed_at'],
                'rah_tracking_changed_at_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('response_action_histories');
        Schema::dropIfExists('response_action_tracking');
    }
};