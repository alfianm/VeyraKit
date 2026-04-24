<?php

namespace App\Support;

use App\Models\LoginEvent;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class LoginEventRecorder
{
    public static function login(Login $event): void
    {
        self::record(
            userId: $event->user->getAuthIdentifier(),
            event: 'login',
            guard: $event->guard,
            metadata: ['remember' => $event->remember],
        );
    }

    public static function logout(Logout $event): void
    {
        if (! $event->user) {
            return;
        }

        self::record(
            userId: $event->user->getAuthIdentifier(),
            event: 'logout',
            guard: $event->guard,
        );
    }

    protected static function record(int|string|null $userId, string $event, string $guard, array $metadata = []): void
    {
        if (! $userId || ! LoginEvent::tableReady()) {
            return;
        }

        $request = request();

        LoginEvent::query()->create([
            'user_id' => $userId,
            'event' => $event,
            'guard' => $guard,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
            'session_id' => $request->hasSession() ? $request->session()->getId() : null,
            'metadata' => $metadata,
        ]);
    }
}
