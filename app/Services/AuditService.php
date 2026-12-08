<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditService
{
    public static function log(string $action, ?string $target = null, array $meta = []): void
    {
        AuditLog::create([
            'admin_id' => auth('admin')->id(),
            'action' => $action,
            'target' => $target,
            'meta' => $meta ?: null,
            'ip' => request()->ip(),
        ]);
    }
}
