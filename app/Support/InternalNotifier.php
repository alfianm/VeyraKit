<?php

namespace App\Support;

use App\Models\InternalNotification;
use Illuminate\Contracts\Auth\Authenticatable;

class InternalNotifier
{
    public static function notify(
        string $type,
        string $title,
        string $message,
        string $severity = 'info',
        ?string $actionUrl = null,
        array $metadata = [],
        ?Authenticatable $creator = null,
    ): void {
        if (! InternalNotification::tableReady()) {
            return;
        }

        InternalNotification::query()->create([
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'severity' => $severity,
            'action_url' => $actionUrl,
            'created_by' => $creator?->getAuthIdentifier() ?? auth()->id(),
            'metadata' => $metadata,
        ]);
    }
}
