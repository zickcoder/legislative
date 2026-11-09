<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hearing_id')
                ->constrained('hearings')
                ->cascadeOnDelete();
            $table->foreignId('hearing_registration_id')
                ->constrained('hearing_registrations')
                ->restrictOnDelete();
            $table->string('feedback_type', 50);
            $table->string('feedback_title', 255);
            $table->string('stance', 50);
            $table->text('feedback_details');
            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->index(['hearing_id', 'created_at']);
            $table->index(['feedback_type', 'stance']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_feedbacks');
    }
};
