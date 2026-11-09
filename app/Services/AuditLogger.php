<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    public static function log(
        string $action,
        string $module,
        string $description,
        ?object $subject = null,
        array $metadata = []
    ): void {
        try {
            $user = Auth::user();
            AuditLog::create([
                'user_id'      => $user?->id,
                'user_name'    => $user?->name,
                'action'       => $action,
                'module'       => $module,
                'description'  => $description,
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id'   => $subject?->id ?? null,
                'metadata'     => $metadata ?: null,
                'ip_address'   => Request::ip(),
            ]);
        } catch (\Throwable $e) {
            // Fail silently so audit logging never crashes primary business logic
            \Illuminate\Support\Facades\Log::warning('AuditLogger failed: ' . $e->getMessage());
        }
    }
}

