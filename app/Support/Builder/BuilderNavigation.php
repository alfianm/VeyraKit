<?php

namespace App\Support\Builder;

use App\Models\Builder\BuilderMenu;
use App\Models\Builder\BuilderResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BuilderNavigation
{
    public static function syncCoreMenusWhenReady(): void
    {
        if (! BuilderMenu::tableReady()) {
            return;
        }

        foreach (CoreMenuRegistry::definitions() as $groupDefinition) {
            $group = BuilderMenu::query()
                ->where('label', $groupDefinition['label'])
                ->where('is_locked', true)
                ->first() ?? new BuilderMenu([
                    'parent_id' => null,
                    'label' => $groupDefinition['label'],
                ]);

            $group->fill([
                'icon' => $groupDefinition['icon'] ?? null,
                'order' => $group->exists ? $group->order : ($groupDefinition['order'] ?? 0),
                'permission' => $groupDefinition['permission'] ?? null,
                'route_name' => $groupDefinition['route_name'] ?? null,
                'is_builder_generated' => false,
                'is_locked' => true,
            ])->save();

            foreach ($groupDefinition['children'] ?? [] as $childDefinition) {
                $child = BuilderMenu::query()
                    ->where('label', $childDefinition['label'])
                    ->where('is_locked', true)
                    ->first() ?? new BuilderMenu([
                        'parent_id' => $group->id,
                        'label' => $childDefinition['label'],
                    ]);

                $child->fill([
                    'parent_id' => $child->exists ? $child->parent_id : $group->id,
                    'icon' => $childDefinition['icon'] ?? null,
                    'order' => $child->exists ? $child->order : ($childDefinition['order'] ?? 0),
                    'permission' => $childDefinition['permission'] ?? null,
                    'route_name' => $childDefinition['route_name'] ?? null,
                    'is_builder_generated' => false,
                    'is_locked' => true,
                ])->save();
            }
        }
    }

    public static function syncGeneratedResourceMenusWhenReady(): void
    {
        if (! BuilderMenu::tableReady() || ! Schema::hasTable('builder_resources')) {
            return;
        }

        self::syncCoreMenusWhenReady();

        $parentId = self::defaultResourceParentId();

        BuilderResource::query()
            ->with('menu')
            ->orderBy('id')
            ->get()
            ->each(function (BuilderResource $resource) use ($parentId): void {
                $routeName = str_replace('/', '.', $resource->route_prefix).'.index';
                $permission = 'view '.str_replace(['-', '_', '/'], ' ', $resource->route_prefix);

                if ($resource->menu) {
                    if ($resource->menu->is_builder_generated) {
                        $resource->menu->forceFill([
                            'permission' => $resource->menu->permission ?: $permission,
                            'route_name' => $resource->menu->route_name ?: $routeName,
                            'parent_id' => $resource->menu->parent_id ?: $parentId,
                        ])->save();
                    }

                    return;
                }

                $menu = BuilderMenu::query()->firstOrCreate(
                    [
                        'route_name' => $routeName,
                    ],
                    [
                        'parent_id' => $parentId,
                        'label' => $resource->plural_display_name,
                        'icon' => $resource->icon ?: 'Table2',
                        'order' => 100,
                        'permission' => $permission,
                        'is_builder_generated' => true,
                        'is_locked' => false,
                    ],
                );

                $resource->forceFill(['menu_id' => $menu->id])->save();
            });
    }

    public static function groupsFor(?User $user): array
    {
        if (! $user || ! BuilderMenu::tableReady()) {
            return [];
        }

        self::syncGeneratedResourceMenusWhenReady();

        /** @var Collection<int, BuilderMenu> $groups */
        $groups = BuilderMenu::query()
            ->whereNull('parent_id')
            ->with(['children.children'])
            ->orderBy('order')
            ->orderBy('label')
            ->get();

        return $groups
            ->map(function (BuilderMenu $group) use ($user): ?array {
                $items = $group->children
                    ->map(fn (BuilderMenu $item): ?array => self::itemFor($item, $user))
                    ->filter()
                    ->values()
                    ->all();

                if ($items === [] && ! $group->route_name) {
                    return null;
                }

                if (! $group->visibleTo($user)) {
                    return null;
                }

                return [
                    'label' => $group->label,
                    'items' => $items,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public static function parentOptions(): array
    {
        if (! BuilderMenu::tableReady()) {
            return [];
        }

        return BuilderMenu::query()
            ->whereNull('parent_id')
            ->orderBy('order')
            ->orderBy('label')
            ->get(['id', 'label'])
            ->map(fn (BuilderMenu $menu): array => [
                'value' => (string) $menu->id,
                'label' => $menu->label,
            ])
            ->values()
            ->all();
    }

    protected static function itemFor(BuilderMenu $menu, User $user): ?array
    {
        $children = $menu->children
            ->map(fn (BuilderMenu $child): ?array => self::itemFor($child, $user))
            ->filter()
            ->values()
            ->all();

        if (! $menu->visibleTo($user)) {
            return null;
        }

        if ($children === [] && ! $menu->route_name) {
            return null;
        }

        return [
            'title' => $menu->label,
            'href' => self::hrefFor($menu->route_name),
            'icon' => $menu->icon,
            'children' => $children,
        ];
    }

    protected static function hrefFor(?string $routeName): string
    {
        if (! $routeName || ! Route::has($routeName)) {
            return '#';
        }

        try {
            return route($routeName, absolute: false);
        } catch (Throwable) {
            return '#';
        }
    }

    protected static function defaultResourceParentId(): int
    {
        $parentId = BuilderMenu::query()
            ->where('label', 'Management')
            ->where('is_locked', true)
            ->value('id');

        if ($parentId) {
            return (int) $parentId;
        }

        return (int) BuilderMenu::query()->firstOrCreate(
            [
                'parent_id' => null,
                'label' => 'Generated Resources',
            ],
            [
                'icon' => null,
                'order' => 45,
                'permission' => null,
                'route_name' => null,
                'is_builder_generated' => true,
                'is_locked' => false,
            ],
        )->id;
    }
}
