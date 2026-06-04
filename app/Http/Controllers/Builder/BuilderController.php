<?php

namespace App\Http\Controllers\Builder;

use App\Http\Controllers\Controller;
use App\Http\Requests\Builder\GenerateBuilderResourceRequest;
use App\Models\Builder\BuilderResource;
use App\Support\Access;
use App\Support\Builder\BuilderCodeGenerator;
use App\Support\Builder\BuilderFieldType;
use App\Support\Builder\BuilderNavigation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use ReflectionClass;
use Spatie\Permission\Models\Role;
use Throwable;

class BuilderController extends Controller
{
    public function __construct(protected BuilderCodeGenerator $generator) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can(Access::PERMISSION_VIEW_BUILDER) || $request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        BuilderNavigation::syncCoreMenusWhenReady();
        BuilderNavigation::syncGeneratedResourceMenusWhenReady();

        $resources = BuilderResource::query()
            ->withCount(['fields', 'generatedFiles'])
            ->latest()
            ->get()
            ->map(fn (BuilderResource $resource): array => [
                'id' => $resource->id,
                'name' => $resource->name,
                'display_name' => $resource->display_name,
                'plural_display_name' => $resource->plural_display_name,
                'table_name' => $resource->table_name,
                'route_prefix' => $resource->route_prefix,
                'icon' => $resource->icon,
                'fields_count' => $resource->fields_count,
                'generated_files_count' => $resource->generated_files_count,
                'created_at' => $resource->created_at?->toISOString(),
                'updated_at' => $resource->updated_at?->toISOString(),
            ]);

        return Inertia::render('builder/index', [
            'resources' => $resources,
            'canManage' => (bool) $request->user()?->can(Access::PERMISSION_MANAGE_BUILDER),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        BuilderNavigation::syncCoreMenusWhenReady();

        return Inertia::render('builder/wizard/index', $this->wizardProps());
    }

    public function edit(Request $request, BuilderResource $resource): Response
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        $resource->load(['fields', 'relations', 'menu']);

        return Inertia::render('builder/wizard/index', [
            ...$this->wizardProps(),
            'resourceDefinition' => [
                'resource' => [
                    'name' => $resource->name,
                    'display_name' => $resource->display_name,
                    'plural_display_name' => $resource->plural_display_name,
                    'table_name' => $resource->table_name,
                    'route_prefix' => $resource->route_prefix,
                    'icon' => $resource->icon,
                    'options' => $resource->options,
                ],
                'fields' => $resource->fields->map(fn ($field): array => [
                    'name' => $field->name,
                    'label' => $field->label,
                    'type' => $field->type,
                    'config' => $field->config,
                    'validation' => $field->validation,
                    'flags' => $field->flags,
                    'order' => $field->order,
                ])->values(),
                'menu' => [
                    'parent_id' => $resource->menu?->parent_id,
                    'label' => $resource->menu?->label,
                    'icon' => $resource->menu?->icon,
                    'order' => $resource->menu?->order,
                ],
            ],
            'editingResourceId' => $resource->id,
        ]);
    }

    public function draft(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Builder draft saved in the browser session.')]);

        return back();
    }

    public function preview(GenerateBuilderResourceRequest $request): JsonResponse
    {
        return response()->json([
            'files' => $this->generator->preview($request->validated()),
        ]);
    }

    public function generate(GenerateBuilderResourceRequest $request): RedirectResponse
    {
        $resource = $this->generator->generate($request->validated(), $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':resource generated.', ['resource' => $resource->plural_display_name]),
        ]);

        return to_route('builder.index');
    }

    public function destroy(Request $request, BuilderResource $resource): RedirectResponse
    {
        abort_unless($request->user()?->can(Access::PERMISSION_MANAGE_BUILDER), 403);

        $this->generator->delete($resource, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Builder resource deleted.')]);

        return to_route('builder.index');
    }

    protected function wizardProps(): array
    {
        return [
            'fieldTypes' => collect(BuilderFieldType::cases())
                ->map(fn (BuilderFieldType $type): array => [
                    'value' => $type->value,
                    'label' => Str::headline(str_replace('_', ' ', $type->value)),
                ])
                ->values(),
            'menuParents' => BuilderNavigation::parentOptions(),
            'roleOptions' => Role::query()
                ->orderBy('name')
                ->pluck('name')
                ->map(fn (string $name): array => [
                    'value' => $name,
                    'label' => Access::label($name),
                ])
                ->values(),
            'modelOptions' => $this->modelOptions(),
            'builderResources' => BuilderResource::query()
                ->with('fields')
                ->orderBy('display_name')
                ->get()
                ->map(fn (BuilderResource $resource): array => [
                    'id' => $resource->id,
                    'label' => $resource->display_name,
                    'model_class' => 'App\\Models\\'.Str::studly($resource->name),
                    'table_name' => $resource->table_name,
                    'display_fields' => $resource->fields
                        ->whereIn('type', ['string', 'text'])
                        ->pluck('name')
                        ->values()
                        ->all(),
                ])
                ->values(),
        ];
    }

    protected function modelOptions(): array
    {
        if (! File::isDirectory(app_path('Models'))) {
            return [];
        }

        return collect(File::allFiles(app_path('Models')))
            ->reject(fn ($file): bool => str_contains($file->getPathname(), DIRECTORY_SEPARATOR.'Builder'.DIRECTORY_SEPARATOR))
            ->map(function ($file): ?array {
                $relativePath = Str::of($file->getPathname())
                    ->after(app_path().DIRECTORY_SEPARATOR)
                    ->replace(DIRECTORY_SEPARATOR, '\\')
                    ->beforeLast('.php')
                    ->value();
                $class = 'App\\'.str_replace('/', '\\', $relativePath);

                try {
                    if (! class_exists($class)) {
                        return null;
                    }

                    $reflection = new ReflectionClass($class);

                    if ($reflection->isAbstract()) {
                        return null;
                    }

                    $model = $reflection->newInstanceWithoutConstructor();

                    if (! method_exists($model, 'getTable')) {
                        return null;
                    }

                    $table = $model->getTable();
                    $displayFields = collect(['name', 'title', 'email', 'label'])
                        ->filter(fn (string $column): bool => Schema::hasTable($table) && Schema::hasColumn($table, $column))
                        ->values()
                        ->all();

                    return [
                        'label' => class_basename($class),
                        'model_class' => $class,
                        'table_name' => $table,
                        'display_fields' => $displayFields === [] ? ['id'] : $displayFields,
                    ];
                } catch (Throwable) {
                    return null;
                }
            })
            ->filter()
            ->values()
            ->all();
    }
}
