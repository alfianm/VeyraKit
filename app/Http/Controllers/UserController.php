<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\AppSetting;
use App\Models\User;
use App\Support\Access;
use App\Support\ActivityLogger;
use App\Support\UserInvitationSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $users = User::query()
            ->with('roles')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first() ?? Access::ROLE_USER,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'created_at' => $user->created_at->toISOString(),
                'updated_at' => $user->updated_at->toISOString(),
            ]);

        return Inertia::render('users/index', [
            'filters' => [
                'search' => $search,
            ],
            'stats' => [
                'total' => User::count(),
                'admins' => User::role(Access::ROLE_ADMIN)->count(),
                'verified' => User::whereNotNull('email_verified_at')->count(),
            ],
            'users' => $users,
        ]);
    }

    /**
     * Show the form for creating a user.
     */
    public function create(): Response
    {
        return Inertia::render('users/create', [
            'roleOptions' => $this->roleOptions(),
            'sendInvitationDefault' => AppSetting::shared()['notifications']['notify_user_welcome'] ?? true,
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $sendInvitation = (bool) ($validated['send_invitation'] ?? false);

        Access::sync();

        $user = User::create([
            'name' => $validated['name'],
            'email' => Str::lower($validated['email']),
            'password' => $sendInvitation ? Str::random(48) : $validated['password'],
        ]);

        $user->assignRole($validated['role']);

        if ($sendInvitation) {
            UserInvitationSender::send($user, $request->user()?->name);
        }

        ActivityLogger::log(
            'users',
            'created',
            sprintf('Created user %s.', $user->email),
            $user,
            [
                'role' => $validated['role'],
                'invitation_sent' => $sendInvitation,
            ],
            $request->user(),
            $user->email,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $sendInvitation
                ? __('User created and invitation sent.')
                : __('User created.'),
        ]);

        return to_route('users.index');
    }

    public function sendInvitation(Request $request, User $user): RedirectResponse
    {
        UserInvitationSender::send($user, $request->user()?->name);

        ActivityLogger::log(
            'users',
            'invitation_sent',
            sprintf('Sent invitation to %s.', $user->email),
            $user,
            ['role' => $user->getRoleNames()->first() ?? Access::ROLE_USER],
            $request->user(),
            $user->email,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return back();
    }

    /**
     * Show the form for editing a user.
     */
    public function edit(User $user): Response
    {
        return Inertia::render('users/edit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first() ?? Access::ROLE_USER,
            ],
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $targetRole = $validated['role'];
        $previousRole = $user->getRoleNames()->first() ?? Access::ROLE_USER;
        $previousEmail = $user->email;

        if (
            $user->hasRole(Access::ROLE_ADMIN)
            && $targetRole !== Access::ROLE_ADMIN
            && User::role(Access::ROLE_ADMIN)->count() === 1
        ) {
            return back()->withErrors([
                'role' => __('At least one admin user must remain.'),
            ]);
        }

        Access::sync();

        $user->name = $validated['name'];
        $user->email = Str::lower($validated['email']);

        if (! empty($validated['password'] ?? null)) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();
        $user->syncRoles([$targetRole]);

        ActivityLogger::log(
            'users',
            'updated',
            sprintf('Updated user %s.', $user->email),
            $user,
            [
                'previous_email' => $previousEmail,
                'current_email' => $user->email,
                'previous_role' => $previousRole,
                'current_role' => $targetRole,
            ],
            $request->user(),
            $user->email,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('users.index');
    }

    /**
     * Remove the specified user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('You cannot delete your own account from user management.'),
            ]);

            return back();
        }

        if ($user->hasRole(Access::ROLE_ADMIN) && User::role(Access::ROLE_ADMIN)->count() === 1) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('At least one admin user must remain.'),
            ]);

            return back();
        }

        ActivityLogger::log(
            'users',
            'deleted',
            sprintf('Deleted user %s.', $user->email),
            $user,
            ['role' => $user->getRoleNames()->first() ?? Access::ROLE_USER],
            $request->user(),
            $user->email,
        );

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('users.index');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        $ids = collect($validated['ids'])
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $request->user()?->id === $id)
            ->values();

        $users = User::query()->whereIn('id', $ids)->get();
        $adminCount = User::role(Access::ROLE_ADMIN)->count();

        foreach ($users as $user) {
            if ($user->hasRole(Access::ROLE_ADMIN) && $adminCount <= 1) {
                continue;
            }

            if ($user->hasRole(Access::ROLE_ADMIN)) {
                $adminCount--;
            }

            ActivityLogger::log(
                'users',
                'deleted',
                sprintf('Archived user %s.', $user->email),
                $user,
                ['role' => $user->getRoleNames()->first() ?? Access::ROLE_USER],
                $request->user(),
                $user->email,
            );

            $user->delete();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Selected users archived.')]);

        return to_route('users.index');
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'name', 'email', 'role', 'email_verified_at', 'created_at']);

            User::query()
                ->with('roles')
                ->orderBy('id')
                ->chunk(100, function ($users) use ($handle): void {
                    foreach ($users as $user) {
                        fputcsv($handle, [
                            $user->id,
                            $user->name,
                            $user->email,
                            $user->getRoleNames()->first() ?? Access::ROLE_USER,
                            $user->email_verified_at,
                            $user->created_at,
                        ]);
                    }
                });

            fclose($handle);
        }, 'users-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    protected function roleOptions(): array
    {
        Access::sync();

        $roles = Role::query()
            ->get()
            ->sortBy(fn (Role $role): string => sprintf('%06d-%s', Access::roleWeight($role->name), $role->name))
            ->pluck('name');

        return Access::roleOptions($roles);
    }
}
