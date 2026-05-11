<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogger
{
    public function log(
        ?User $user,
        string $action,
        ?string $description = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id'     => $user?->id,
            'action'      => $action,
            'description' => $description,
        ]);
    }
}