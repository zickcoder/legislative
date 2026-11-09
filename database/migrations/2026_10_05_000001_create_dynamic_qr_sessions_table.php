<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dynamic_qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hearing_id')->constrained()->cascadeOnDelete();
            $table->enum('session_type', ['check_in', 'check_out']);
            $table->string('token', 64)->unique();
            $table->boolean('is_active')->default(false);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['hearing_id', 'session_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dynamic_qr_sessions');
    }
};
