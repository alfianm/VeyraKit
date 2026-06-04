<?php

namespace App\Http\Controllers;

use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Support\ActivityLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->string('search'));

        $products = Product::query()
            ->with([])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Product $product): array => $this->serialize($product));

        return Inertia::render('products/index', [
            'filters' => [
                'search' => $search,
            ],
            'items' => $products,
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('products/create', [
            'selectOptions' => $this->selectOptions(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $product = Product::query()->create($this->payload($request->validated()));

        ActivityLogger::log(
            'products',
            'created',
            sprintf('Created Product #%s.', $product->getKey()),
            $product,
            [],
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product created.')]);

        return to_route('products.index');
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('products/edit', [
            'item' => $this->serialize($product->load([])),
            'selectOptions' => $this->selectOptions(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $product->update($this->payload($request->validated()));

        ActivityLogger::log(
            'products',
            'updated',
            sprintf('Updated Product #%s.', $product->getKey()),
            $product,
            [],
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product updated.')]);

        return to_route('products.index');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        ActivityLogger::log(
            'products',
            'deleted',
            sprintf('Deleted Product #%s.', $product->getKey()),
            $product,
            [],
            $request->user(),
        );

        $product->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product deleted.')]);

        return to_route('products.index');
    }

    protected function payload(array $validated): array
    {
        return collect($validated)->only(['name'])->all();
    }

    protected function serialize(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'created_at' => $product->created_at?->toISOString(),
            'updated_at' => $product->updated_at?->toISOString(),
        ];
    }

    protected function selectOptions(): array
    {
        return [

        ];
    }
}
