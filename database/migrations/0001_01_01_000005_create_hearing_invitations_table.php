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
        Schema::create('hearing_invitations', function (Blueprint $table) {
            $table->id();

            // hearing_id: references hearings.id
            if (Schema::hasTable('hearings')) {
                $table->foreignId('hearing_id')
                    ->constrained()
                    ->onDelete('cascade');
            } else {
                $table->foreignId('hearing_id')
                    ->nullable(); // Will be made non-nullable and constrained later
            }

            // stakeholder_id: references stakeholders.id (nullable)
            if (Schema::hasTable('stakeholders')) {
                $table->foreignId('stakeholder_id')
                    ->constrained()
                    ->onDelete('restrict');
            } else {
                $table->foreignId('stakeholder_id')
                    ->nullable();
            }

            $table->string('token_hash')->unique();
            $table->timestamp('token_expires_at');
            $table->string('otp_hash')->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->enum('invitation_status', ['pending', 'accepted', 'expired', 'cancelled'])->default('pending');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('used_at')->nullable();
            // created_by: references users.id
            if (Schema::hasTable('users')) {
                $table->foreignId('created_by')
                    ->constrained('users')
                    ->onDelete('restrict');
            } else {
                $table->foreignId('created_by')
                    ->nullable(); // Will be made non-nullable and constrained later
            }
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hearing_invitations');
    }
};