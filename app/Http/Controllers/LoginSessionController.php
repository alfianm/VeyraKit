<?php

namespace App\Http\Controllers;

use App\Models\LoginEvent;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class LoginSessionController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $events = LoginEvent::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (LoginEvent $event): array => [
                'id' => $event->id,
                'event' => $event->event,
                'guard' => $event->guard,
                'ip_address' => $event->ip_address,
                'user_agent' => $event->user_agent,
                'session_id' => $event->session_id,
                'user' => $event->user ? [
                    'name' => $event->user->name,
                    'email' => $event->user->email,
                ] : null,
                'created_at' => $event->created_at?->toISOString(),
            ]);

        $sessions = Schema::hasTable('sessions')
            ? DB::table('sessions')
                ->leftJoin('users', 'sessions.user_id', '=', 'users.id')
                ->whereNotNull('sessions.user_id')
                ->latest('sessions.last_activity')
                ->limit(20)
                ->get([
                    'sessions.id',
                    'sessions.user_id',
                    'sessions.ip_address',
                    'sessions.user_agent',
                    'sessions.last_activity',
                    'users.name',
                    'users.email',
                ])
                ->map(fn ($session): array => [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address,
                    'user_agent' => $session->user_agent,
                    'last_activity' => date(DATE_ATOM, $session->last_activity),
                    'is_current' => $request->hasSession() && $request->session()->getId() === $session->id,
                    'user' => [
                        'id' => $session->user_id,
                        'name' => $session->name,
                        'email' => $session->email,
                    ],
                ])
                ->values()
            : collect();

        return Inertia::render('security/sessions', [
            'filters' => ['search' => $search],
            'events' => $events,
            'sessions' => $sessions,
            'stats' => [
                'events' => LoginEvent::query()->count(),
                'logins_today' => LoginEvent::query()->where('event', 'login')->whereDate('created_at', today())->count(),
                'active_sessions' => $sessions->count(),
                'unique_users' => LoginEvent::query()->distinct('user_id')->count('user_id'),
            ],
        ]);
    }

    public function destroy(Request $request, string $session): RedirectResponse
    {
        abort_unless(Schema::hasTable('sessions'), 404);

        if ($request->hasSession() && $request->session()->getId() === $session) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('You cannot revoke your current session here.')]);

            return back();
        }

        DB::table('sessions')->where('id', $session)->delete();

        ActivityLogger::log(
            'sessions',
            'revoked',
            sprintf('Revoked session %s.', $session),
            $session,
            [],
            $request->user(),
            $session,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Session revoked.')]);

        return to_route('security.sessions.index');
    }
}
