<?php

namespace App\Http\Controllers\Builder;

use App\Http\Controllers\Controller;
use App\Http\Requests\Builder\StoreBuilderMenuRequest;
use App\Models\Builder\BuilderMenu;
use App\Support\Access;
use App\Support\ActivityLogger;
use App\Support\Builder\BuilderNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;

class BuilderMenuController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        BuilderNavigation::syncCoreMenusWhenReady();
        BuilderNavigation::syncGeneratedResourceMenusWhenReady();

        $menus = BuilderMenu::query()
            ->with('children')
            ->whereNull('parent_id')
            ->orderBy('order')
            ->orderBy('label')
            ->get()
            ->map(fn (BuilderMenu $menu): array => $this->serialize($menu));

        return Inertia::render('builder/menus/index', [
            'menus' => $menus,
            'parentOptions' => BuilderNavigation::parentOptions(),
            'permissionOptions' => Permission::query()
                ->orderBy('name')
                ->pluck('name')
                ->map(fn (string $name): array => [
                    'value' => $name,
                    'label' => Access::label($name),
                ])
                ->values(),
        ]);
    }

    public function store(StoreBuilderMenuRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $menu = ! empty($validated['id'])
            ? BuilderMenu::query()->findOrFail($validated['id'])
            : new BuilderMenu;

        if ($menu->exists && $menu->is_locked) {
            return back()->withErrors(['label' => __('Locked core menu entries cannot be edited here.')]);
        }

        if ($menu->exists && (int) ($validated['parent_id'] ?? 0) === $menu->id) {
            return back()->withErrors(['parent_id' => __('A menu cannot be its own parent.')]);
        }

        if ($menu->exists && ! empty($validated['parent_id'])) {
            $parent = BuilderMenu::query()->findOrFail($validated['parent_id']);

            if ($this->containsMenu($menu, $parent)) {
                return back()->withErrors(['parent_id' => __('A menu cannot be moved inside its own child.')]);
            }
        }

        $menu->fill([
            'parent_id' => $validated['parent_id'] ?? null,
            'label' => $validated['label'],
            'icon' => $validated['icon'] ?? null,
            'order' => $validated['order'],
            'permission' => $validated['permission'] ?? null,
            'route_name' => $validated['route_name'] ?? null,
            'is_builder_generated' => $menu->is_builder_generated,
            'is_locked' => false,
        ])->save();

        ActivityLogger::log(
            'builder',
            ($validated['id'] ?? null) ? 'menu.updated' : 'menu.created',
            sprintf('Saved builder menu %s.', $menu->label),
            $menu->label,
            $menu->only(['parent_id', 'label', 'route_name', 'permission']),
            $request->user(),
            $menu->label,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menu saved.')]);

        return to_route('builder.menus.index');
    }

    public function reorder(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        $validated = $request->validate([
            'dragged_id' => ['required', 'integer', 'exists:builder_menus,id'],
            'target_id' => ['required', 'integer', 'exists:builder_menus,id', 'different:dragged_id'],
            'position' => ['required', 'string', 'in:after,inside'],
        ]);

        $dragged = BuilderMenu::query()->findOrFail($validated['dragged_id']);
        $target = BuilderMenu::query()->findOrFail($validated['target_id']);

        if ($this->containsMenu($dragged, $target)) {
            return back()->withErrors(['menu' => __('A menu cannot be moved inside its own child.')]);
        }

        DB::transaction(function () use ($dragged, $target, $validated): void {
            if ($validated['position'] === 'inside') {
                $dragged->forceFill([
                    'parent_id' => $target->id,
                    'order' => $this->nextOrder($target->id),
                ])->save();

                $this->normalizeOrders($target->id);

                return;
            }

            $dragged->forceFill([
                'parent_id' => $target->parent_id,
                'order' => $target->order + 1,
            ])->save();

            $this->normalizeOrders($target->parent_id, $dragged->id, $target->id);
        });

        ActivityLogger::log(
            'builder',
            'menu.reordered',
            sprintf('Reordered builder menu %s.', $dragged->label),
            $dragged->label,
            $dragged->only(['parent_id', 'label', 'route_name', 'permission', 'order']),
            $request->user(),
            $dragged->label,
        );

        return to_route('builder.menus.index');
    }

    public function destroy(Request $request, BuilderMenu $menu): RedirectResponse
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        if ($menu->is_locked) {
            return back()->withErrors(['menu' => __('Locked core menu entries cannot be deleted.')]);
        }

        if ($menu->children()->exists()) {
            return back()->withErrors(['menu' => __('Move or delete child menu entries before deleting this menu.')]);
        }

        $label = $menu->label;
        $parentId = $menu->parent_id;
        $menu->delete();
        $this->normalizeOrders($parentId);

        ActivityLogger::log(
            'builder',
            'menu.deleted',
            sprintf('Deleted builder menu %s.', $label),
            $label,
            [],
            $request->user(),
            $label,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Menu deleted.')]);

        return to_route('builder.menus.index');
    }

    protected function serialize(BuilderMenu $menu): array
    {
        return [
            'id' => $menu->id,
            'parent_id' => $menu->parent_id,
            'label' => $menu->label,
            'icon' => $menu->icon,
            'order' => $menu->order,
            'permission' => $menu->permission,
            'route_name' => $menu->route_name,
            'is_builder_generated' => $menu->is_builder_generated,
            'is_locked' => $menu->is_locked,
            'children' => $menu->children
                ->sortBy([['order', 'asc'], ['label', 'asc']])
                ->map(fn (BuilderMenu $child): array => $this->serialize($child))
                ->values()
                ->all(),
        ];
    }

    protected function nextOrder(?int $parentId): int
    {
        $query = BuilderMenu::query();
        $parentId ? $query->where('parent_id', $parentId) : $query->whereNull('parent_id');

        return ((int) $query->max('order')) + 10;
    }

    protected function normalizeOrders(?int $parentId, ?int $draggedId = null, ?int $targetId = null): void
    {
        $query = BuilderMenu::query();
        $parentId ? $query->where('parent_id', $parentId) : $query->whereNull('parent_id');

        $menus = $query
            ->orderBy('order')
            ->orderBy('label')
            ->get();

        if ($draggedId && $targetId) {
            $dragged = $menus->firstWhere('id', $draggedId);
            $menus = $menus->reject(fn (BuilderMenu $menu): bool => $menu->id === $draggedId)->values();
            $targetIndex = $menus->search(fn (BuilderMenu $menu): bool => $menu->id === $targetId);

            if ($dragged && $targetIndex !== false) {
                $menus->splice($targetIndex + 1, 0, [$dragged]);
            }
        }

        $menus->values()->each(function (BuilderMenu $menu, int $index): void {
            $menu->forceFill(['order' => ($index + 1) * 10])->save();
        });
    }

    protected function containsMenu(BuilderMenu $parent, BuilderMenu $candidate): bool
    {
        $parent->loadMissing('children.children');

        foreach ($parent->children as $child) {
            if ($child->is($candidate) || $this->containsMenu($child, $candidate)) {
                return true;
            }
        }

        return false;
    }
}
