<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class GenerateMysqlDump extends Command
{
    protected $signature = 'db:generate-mysql-dump';
    protected $description = 'Generate full MySQL SQL dump for deployment';

    public function handle()
    {
        $this->info('Generating MySQL SQL Dump...');

        // Get pretend migration output
        Artisan::call('migrate', [
            '--database' => 'mysql',
            '--pretend'  => true,
        ]);

        $output = Artisan::output();
        $lines = explode("\n", $output);

        $sqlStatements = [];
        $sqlStatements[] = "-- ========================================================";
        $sqlStatements[] = "-- Legislative Management System - MySQL Production Dump";
        $sqlStatements[] = "-- Generated: " . date('Y-m-d H:i:s');
        $sqlStatements[] = "-- ========================================================\n";
        $sqlStatements[] = "SET FOREIGN_KEY_CHECKS=0;";
        $sqlStatements[] = "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";";
        $sqlStatements[] = "SET time_zone = \"+08:00\";\n";

        foreach ($lines as $line) {
            $line = trim($line);
            if (str_starts_with($line, '⇂')) {
                $query = trim(substr($line, 3));
                if (!empty($query)) {
                    // Ignore informational schema select queries from pretend mode
                    if (str_starts_with(strtolower($query), 'select exists') ||
                        str_starts_with(strtolower($query), 'select column_name')) {
                        continue;
                    }
                    $sqlStatements[] = rtrim($query, ';') . ";";
                }
            }
        }

        // Add user seed
        $user = User::first();
        if ($user) {
            $sqlStatements[] = "\n-- Insert default Super Admin user";
            $sqlStatements[] = sprintf(
                "INSERT INTO `users` (`id`, `name`, `email`, `password`, `role_id`, `is_active`, `created_at`, `updated_at`) VALUES (1, '%s', '%s', '%s', %d, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE `email` = VALUES(`email`);",
                addslashes($user->name),
                addslashes($user->email),
                $user->password,
                $user->role_id ?? 1
            );
        }

        $sqlStatements[] = "\nSET FOREIGN_KEY_CHECKS=1;";

        $dumpPath = base_path('infinityfree_database.sql');
        file_put_contents($dumpPath, implode("\n", $sqlStatements));

        $this->info("MySQL dump generated successfully at: {$dumpPath}");
        return 0;
    }
}

