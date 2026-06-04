<?php

use App\Models\Builder\BuilderMenu;
use App\Models\Builder\BuilderResource;
use App\Models\User;
use App\Support\Builder\BuilderNavigation;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

it('creates menu entries for builder resources that do not have one yet', function (): void {
    BuilderNavigation::syncCoreMenusWhenReady();

    $admin = User::factory()->admin()->create();
    $resource = BuilderResource::query()->create([
        'name' => 'product',
        'display_name' => 'Product',
        'plural_display_name' => 'Products',
        'table_name' => 'products',
        'route_prefix' => 'products',
        'icon' => 'Package',
        'options' => [
            'soft_delete' => false,
            'timestamps' => true,
        ],
        'created_by' => $admin->id,
    ]);

    expect($resource->menu_id)->toBeNull();

    BuilderNavigation::syncGeneratedResourceMenusWhenReady();

    $resource->refresh()->load('menu.parent');

    expect($resource->menu)->not->toBeNull()
        ->and($resource->menu?->label)->toBe('Products')
        ->and($resource->menu?->route_name)->toBe('products.index')
        ->and($resource->menu?->permission)->toBe('view products')
        ->and($resource->menu?->is_builder_generated)->toBeTrue()
        ->and($resource->menu?->parent?->label)->toBe('Management');
});

it('allows builder managers to edit, reorder, and delete unlocked menu entries', function (): void {
    BuilderNavigation::syncCoreMenusWhenReady();

    $admin = User::factory()->admin()->create();
    $management = BuilderMenu::query()->where('label', 'Management')->firstOrFail();
    $first = BuilderMenu::query()->create([
        'parent_id' => $management->id,
        'label' => 'Alpha',
        'icon' => 'Box',
        'order' => 10,
        'route_name' => 'alpha.index',
        'permission' => null,
        'is_builder_generated' => true,
        'is_locked' => false,
    ]);
    $second = BuilderMenu::query()->create([
        'parent_id' => $management->id,
        'label' => 'Beta',
        'icon' => 'Box',
        'order' => 20,
        'route_name' => 'beta.index',
        'permission' => null,
        'is_builder_generated' => true,
        'is_locked' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('builder.menus.store'), [
            'id' => $first->id,
            'parent_id' => $management->id,
            'label' => 'Catalog',
            'icon' => 'Package',
            'order' => 30,
            'route_name' => 'catalog.index',
            'permission' => '',
        ])
        ->assertRedirect(route('builder.menus.index'));

    $this->assertDatabaseHas('builder_menus', [
        'id' => $first->id,
        'label' => 'Catalog',
        'icon' => 'Package',
        'route_name' => 'catalog.index',
    ]);

    $this->actingAs($admin)
        ->post(route('builder.menus.reorder'), [
            'dragged_id' => $first->id,
            'target_id' => $second->id,
            'position' => 'after',
        ])
        ->assertRedirect(route('builder.menus.index'));

    $first->refresh();
    $second->refresh();

    expect($first->parent_id)->toBe($management->id)
        ->and($first->order)->toBeGreaterThan($second->order);

    $this->actingAs($admin)
        ->delete(route('builder.menus.destroy', $first))
        ->assertRedirect(route('builder.menus.index'));

    $this->assertDatabaseMissing('builder_menus', [
        'id' => $first->id,
    ]);
});

it('allows builder managers to reorder locked core menu entries', function (): void {
    BuilderNavigation::syncCoreMenusWhenReady();

    $admin = User::factory()->admin()->create();
    $dashboard = BuilderMenu::query()->where('label', 'Dashboard')->firstOrFail();
    $documentation = BuilderMenu::query()->where('label', 'Documentation')->firstOrFail();

    expect($dashboard->is_locked)->toBeTrue()
        ->and($documentation->is_locked)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('builder.menus.reorder'), [
            'dragged_id' => $dashboard->id,
            'target_id' => $documentation->id,
            'position' => 'after',
        ])
        ->assertRedirect(route('builder.menus.index'));

    $dashboard->refresh();
    $documentation->refresh();

    expect($dashboard->parent_id)->toBe($documentation->parent_id)
        ->and($dashboard->order)->toBeGreaterThan($documentation->order);

    BuilderNavigation::syncCoreMenusWhenReady();

    $dashboard->refresh();
    $documentation->refresh();

    expect($dashboard->parent_id)->toBe($documentation->parent_id)
        ->and($dashboard->order)->toBeGreaterThan($documentation->order);
});
