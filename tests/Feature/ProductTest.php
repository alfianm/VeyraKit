<?php

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('allows permitted users to manage Products', function () {
    foreach (['view products', 'create products', 'edit products', 'delete products'] as $permission) {
        Permission::findOrCreate($permission);
    }

    $user = User::factory()->admin()->create();
    $user->givePermissionTo(['view products', 'create products', 'edit products', 'delete products']);

    $this->actingAs($user)
        ->get(route('products.index'))
        ->assertOk();

    $this->actingAs($user)
        ->post(route('products.store'), [
            'name' => 'Test Nama Produk',
        ])
        ->assertRedirect(route('products.index'));

    $product = Product::query()->firstOrFail();

    $this->actingAs($user)
        ->patch(route('products.update', $product), [
            'name' => 'Updated Nama Produk',
        ])
        ->assertRedirect(route('products.index'));

    $this->actingAs($user)
        ->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.index'));
});
