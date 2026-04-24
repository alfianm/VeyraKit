<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));
        $category = trim((string) $request->string('category'));

        $query = ActivityLog::query()
            ->with('causer')
            ->latest()
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search): void {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('subject_label', 'like', "%{$search}%")
                        ->orWhereHas('causer', function ($query) use ($search): void {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            });

        $activities = $query
            ->paginate(12)
            ->withQueryString()
            ->through(fn (ActivityLog $activity): array => [
                'id' => $activity->id,
                'category' => $activity->category,
                'event' => $activity->event,
                'description' => $activity->description,
                'subject_label' => $activity->subject_label,
                'actor' => $activity->causer ? [
                    'name' => $activity->causer->name,
                    'email' => $activity->causer->email,
                ] : null,
                'properties' => $activity->properties ?? [],
                'created_at' => $activity->created_at?->toISOString(),
            ]);

        return Inertia::render('activity/index', [
            'filters' => [
                'search' => $search,
                'category' => $category,
            ],
            'categories' => ActivityLog::query()
                ->select('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->values()
                ->all(),
            'stats' => [
                'total' => ActivityLog::query()->count(),
                'today' => ActivityLog::query()->whereDate('created_at', today())->count(),
                'last_7_days' => ActivityLog::query()->where('created_at', '>=', now()->subDays(7))->count(),
                'actors' => ActivityLog::query()->whereNotNull('causer_id')->distinct('causer_id')->count('causer_id'),
            ],
            'activities' => $activities,
        ]);
    }
}
