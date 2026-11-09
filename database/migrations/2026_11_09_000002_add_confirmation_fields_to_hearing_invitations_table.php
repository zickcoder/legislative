<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hearing_invitations', function (Blueprint $table) {
            $table->string('confirmed_name', 150)->nullable()->after('accepted_at');
            $table->string('confirmed_organization', 150)->nullable()->after('confirmed_name');
            $table->string('confirmed_contact', 50)->nullable()->after('confirmed_organization');
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_contact');
        });
    }

    public function down(): void
    {
        Schema::table('hearing_invitations', function (Blueprint $table) {
            $table->dropColumn(['confirmed_name', 'confirmed_organization', 'confirmed_contact', 'confirmed_at']);
        });
    }
};

