<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = [
            'issue_title' => fn (Blueprint $table) => $table->string('issue_title')->nullable()->after('issue_reference'),
            'target_issue' => fn (Blueprint $table) => $table->string('target_issue', 255)->nullable()->after('issue_title'),
            'urgency_level' => fn (Blueprint $table) => $table->string('urgency_level', 20)->nullable()->after('target_issue'),
            'issue_details' => fn (Blueprint $table) => $table->text('issue_details')->nullable()->after('urgency_level'),
            'logged_by' => fn (Blueprint $table) => $table->foreignId('logged_by')
                ->nullable()
                ->after('created_by')
                ->constrained('users')
                ->nullOnDelete(),
            'logged_at' => fn (Blueprint $table) => $table->timestamp('logged_at')->nullable()->after('logged_by'),
        ];

        foreach ($definitions as $column => $definition) {
            if (! Schema::hasColumn('issues', $column)) {
                Schema::table('issues', $definition);
            }
        }

        if (Schema::hasColumn('issues', 'urgency_level')) {
            Schema::table('issues', function (Blueprint $table) {
                try { $table->index('urgency_level'); } catch (\Throwable) {}
            });
        }

        if (Schema::hasColumn('issues', 'logged_at')) {
            Schema::table('issues', function (Blueprint $table) {
                try { $table->index('logged_at'); } catch (\Throwable) {}
            });
        }
    }

    public function down(): void
    {
        foreach (['logged_at', 'logged_by', 'issue_details', 'urgency_level', 'target_issue', 'issue_title'] as $column) {
            if (Schema::hasColumn('issues', $column)) {
                Schema::table('issues', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
