<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('issue_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('issue_id')
                ->constrained('issues')
                ->cascadeOnDelete();
            $table->foreignId('feedback_id')
                ->constrained('public_feedbacks')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['issue_id', 'feedback_id']);
            $table->index('feedback_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('issue_feedback');
    }
};
