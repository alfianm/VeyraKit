<?php

namespace App\Http\Controllers;

use App\Models\InternalNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InternalNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->string('status'));

        $notifications = InternalNotification::query()
            ->with('creator')
            ->when($status === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->when($status === 'read', fn ($query) => $query->whereNotNull('read_at'))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (InternalNotification $notification): array => [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => $notification->title,
                'message' => $notification->message,
                'severity' => $notification->severity,
                'action_url' => $notification->action_url,
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
                'creator' => $notification->creator ? [
                    'name' => $notification->creator->name,
                    'email' => $notification->creator->email,
                ] : null,
            ]);

        return Inertia::render('notifications/index', [
            'filters' => ['status' => $status],
            'notifications' => $notifications,
            'stats' => [
                'total' => InternalNotification::query()->count(),
                'unread' => InternalNotification::query()->whereNull('read_at')->count(),
                'warnings' => InternalNotification::query()->whereIn('severity', ['warning', 'error'])->count(),
            ],
        ]);
    }

    public function markRead(InternalNotification $notification): RedirectResponse
    {
        $notification->markAsRead();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification marked as read.')]);

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        InternalNotification::query()->whereNull('read_at')->update(['read_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('All notifications marked as read.')]);

        return back();
    }

    public function destroy(InternalNotification $notification): RedirectResponse
    {
        $notification->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Notification deleted.')]);

        return back();
    }
}
