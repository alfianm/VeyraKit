<?php

namespace App\Support\Builder;

use App\Models\Builder\BuilderGeneratedFile;
use App\Models\Builder\BuilderMenu;
use App\Models\Builder\BuilderResource;
use App\Models\User;
use App\Support\Access;
use App\Support\ActivityLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class BuilderCodeGenerator
{
    /**
     * @return array<int, string>
     */
    protected array $writtenPaths = [];

    protected bool $routesUpdated = false;

    protected ?string $migrationPath = null;

    protected bool $migrationRan = false;

    public function generate(array $payload, User $user): BuilderResource
    {
        $this->guardEnvironment();

        $definition = $this->normalize($payload);
        $files = $this->renderFiles($definition);

        $this->assertCanGenerate($definition, array_keys($files));

        DB::beginTransaction();

        try {
            $resource = BuilderResource::query()->create([
                'name' => $definition['name'],
                'display_name' => $definition['display_name'],
                'plural_display_name' => $definition['plural_display_name'],
                'table_name' => $definition['table_name'],
                'route_prefix' => $definition['route_prefix'],
                'icon' => $definition['icon'],
                'options' => $definition['options'],
                'created_by' => $user->id,
            ]);

            foreach ($definition['fields'] as $field) {
                $resource->fields()->create(Arr::only($field, [
                    'name',
                    'label',
                    'type',
                    'config',
                    'validation',
                    'flags',
                    'order',
                ]));
            }

            foreach ($definition['relations'] as $relation) {
                $resource->relations()->create($relation);
            }

            BuilderNavigation::syncCoreMenusWhenReady();
            $menu = $this->createMenu($definition);
            $resource->forceFill(['menu_id' => $menu?->id])->save();

            $this->createPermissions($definition);
            $this->writeFiles($files, $resource);
            $this->appendRoutes($definition);
            $this->runMigration($definition);
            $this->clearCachesAndRegenerateRoutes();

            ActivityLogger::log(
                'builder',
                'resource.created',
                sprintf('Generated builder resource %s.', $definition['plural_display_name']),
                $resource,
                [
                    'table' => $definition['table_name'],
                    'route_prefix' => $definition['route_prefix'],
                    'files' => array_keys($files),
                ],
                $user,
                $definition['plural_display_name'],
            );

            DB::commit();

            return $resource->fresh(['fields', 'relations', 'generatedFiles', 'menu']);
        } catch (Throwable $exception) {
            if ($this->migrationRan) {
                $this->rollbackMigration();
            }

            if ($this->routesUpdated) {
                $this->removeRouteBlock($definition);
            }

            $this->deleteWrittenFiles();
            DB::rollBack();

            throw $exception;
        }
    }

    public function delete(BuilderResource $resource, User $user): void
    {
        $this->guardEnvironment();

        $resource->load(['generatedFiles', 'menu']);

        DB::beginTransaction();

        try {
            Schema::dropIfExists($resource->table_name);
            $this->removeRouteBlock($this->definitionFromResource($resource));

            foreach ($resource->generatedFiles as $file) {
                File::delete(base_path($file->path));
            }

            foreach ($this->permissionNames($resource->route_prefix) as $permissionName) {
                Permission::query()->where('name', $permissionName)->delete();
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $resource->menu?->delete();

            ActivityLogger::log(
                'builder',
                'resource.deleted',
                sprintf('Deleted builder resource %s.', $resource->plural_display_name),
                $resource->plural_display_name,
                [
                    'table' => $resource->table_name,
                    'route_prefix' => $resource->route_prefix,
                ],
                $user,
                $resource->plural_display_name,
            );

            $resource->delete();

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }
    }

    public function preview(array $payload): array
    {
        $definition = $this->normalize($payload);

        return collect($this->renderFiles($definition))
            ->map(fn (array $file, string $path): array => [
                'path' => $path,
                'stub' => $file['stub'],
                'content' => $file['content'],
            ])
            ->values()
            ->all();
    }

    protected function guardEnvironment(): void
    {
        if (app()->isProduction() && ! (bool) config('builder.allow_production', env('BUILDER_ALLOW_PRODUCTION', false))) {
            throw ValidationException::withMessages([
                'resource.display_name' => __('The CRUD builder is disabled in production unless BUILDER_ALLOW_PRODUCTION=true is set.'),
            ]);
        }
    }

    protected function normalize(array $payload): array
    {
        $resource = $payload['resource'] ?? [];
        $displayName = trim((string) ($resource['display_name'] ?? ''));
        $pluralDisplayName = trim((string) ($resource['plural_display_name'] ?? Str::plural($displayName)));
        $name = Str::snake((string) ($resource['name'] ?? Str::singular($displayName)));
        $tableName = Str::snake((string) ($resource['table_name'] ?? Str::plural($name)));
        $routePrefix = trim(Str::kebab((string) ($resource['route_prefix'] ?? Str::plural($name))), '/');
        $modelName = Str::studly($name);
        $variableName = Str::camel($name);
        $pluralVariableName = Str::camel(Str::plural($name));
        $permissionSubject = str_replace(['-', '_', '/'], ' ', $routePrefix);
        $options = [
            'soft_delete' => (bool) data_get($resource, 'options.soft_delete', false),
            'timestamps' => (bool) data_get($resource, 'options.timestamps', true),
        ];

        $fields = collect($payload['fields'] ?? [])
            ->values()
            ->map(fn (array $field, int $index): array => $this->normalizeField($field, $index))
            ->all();

        $relations = collect($fields)
            ->filter(fn (array $field): bool => $field['type'] === BuilderFieldType::RelationBelongsTo->value)
            ->map(fn (array $field): array => $this->relationFromField($field))
            ->values()
            ->all();

        return [
            'name' => $name,
            'display_name' => $displayName,
            'plural_display_name' => $pluralDisplayName,
            'table_name' => $tableName,
            'route_prefix' => $routePrefix,
            'route_name' => str_replace('/', '.', $routePrefix),
            'icon' => $resource['icon'] ?? 'Table2',
            'options' => $options,
            'model_name' => $modelName,
            'model_class' => "App\\Models\\{$modelName}",
            'controller_name' => "{$modelName}Controller",
            'variable_name' => $variableName,
            'plural_variable_name' => $pluralVariableName,
            'permission_subject' => $permissionSubject,
            'fields' => $fields,
            'relations' => $relations,
            'menu' => $payload['menu'] ?? [],
            'permissions' => $payload['permissions'] ?? [],
        ];
    }

    protected function normalizeField(array $field, int $index): array
    {
        $type = BuilderFieldType::from($field['type']);
        $config = $field['config'] ?? [];
        $validation = $field['validation'] ?? [];
        $flags = $field['flags'] ?? [];
        $required = (bool) ($validation['required'] ?? false);

        $normalizedFlags = [
            'in_list' => (bool) ($flags['in_list'] ?? true),
            'in_form' => (bool) ($flags['in_form'] ?? true),
            'in_detail' => (bool) ($flags['in_detail'] ?? true),
            'searchable' => (bool) ($flags['searchable'] ?? $type->defaultSearchable()),
            'sortable' => (bool) ($flags['sortable'] ?? $type->defaultSortable()),
            'nullable' => (bool) ($flags['nullable'] ?? ! $required),
            'indexed' => (bool) ($flags['indexed'] ?? false),
        ];

        return [
            'name' => Str::snake($field['name']),
            'label' => trim((string) $field['label']),
            'type' => $type->value,
            'config' => $config,
            'validation' => [
                'required' => $required,
                'unique' => (bool) ($validation['unique'] ?? false),
                'min' => $validation['min'] ?? null,
                'max' => $validation['max'] ?? ($type === BuilderFieldType::String ? ($config['length'] ?? 255) : null),
                'regex' => $validation['regex'] ?? null,
                'custom_rules' => array_values($validation['custom_rules'] ?? []),
            ],
            'flags' => $normalizedFlags,
            'order' => (int) ($field['order'] ?? $index),
        ];
    }

    protected function relationFromField(array $field): array
    {
        $config = $field['config'];
        $relatedResource = null;

        if (! empty($config['related_resource_id'])) {
            $relatedResource = BuilderResource::query()->find($config['related_resource_id']);
        }

        $relatedModelClass = $relatedResource
            ? 'App\\Models\\'.Str::studly($relatedResource->name)
            : (string) ($config['related_model_class'] ?? '');

        $relatedTable = $relatedResource?->table_name ?: (string) ($config['related_table'] ?? '');
        $displayField = $relatedResource
            ? ($config['display_field'] ?? $relatedResource->fields()->whereIn('type', ['string', 'text'])->value('name') ?? 'id')
            : (string) ($config['display_field'] ?? 'name');

        return [
            'type' => 'belongs_to',
            'related_resource_id' => $relatedResource?->id,
            'related_model_class' => $relatedModelClass,
            'foreign_key' => $field['name'],
            'local_key' => 'id',
            'display_field' => $displayField,
            'pivot_table' => null,
            'config' => [
                'related_table' => $relatedTable,
                'relation_name' => $config['relation_name'] ?? Str::camel(Str::beforeLast($field['name'], '_id')),
            ],
        ];
    }

    protected function assertCanGenerate(array $definition, array $paths): void
    {
        $reserved = [
            'user',
            'users',
            'role',
            'roles',
            'permission',
            'permissions',
            'media',
            'setting',
            'settings',
            'builder',
            'activity',
            'notification',
            'notifications',
            'report',
            'reports',
        ];

        if (in_array($definition['name'], $reserved, true) || in_array($definition['table_name'], $reserved, true)) {
            throw ValidationException::withMessages([
                'resource.display_name' => __('That resource name is reserved by the application.'),
            ]);
        }

        if (BuilderResource::query()->where('name', $definition['name'])->exists()) {
            throw ValidationException::withMessages([
                'resource.display_name' => __('A builder resource with this name already exists.'),
            ]);
        }

        if (Schema::hasTable($definition['table_name'])) {
            throw ValidationException::withMessages([
                'resource.table_name' => __('The target table already exists.'),
            ]);
        }

        $fieldNames = collect($definition['fields'])->pluck('name');

        if ($fieldNames->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'fields' => __('Field names must be unique.'),
            ]);
        }

        foreach ($fieldNames as $fieldName) {
            if (in_array($fieldName, ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                throw ValidationException::withMessages([
                    'fields' => __('Field names cannot use system columns.'),
                ]);
            }
        }

        foreach ($definition['relations'] as $relation) {
            if (! Schema::hasTable($relation['config']['related_table'] ?? '')) {
                throw ValidationException::withMessages([
                    'fields' => __('Related tables must exist before generating a belongs-to relation.'),
                ]);
            }
        }

        foreach ($paths as $path) {
            if (File::exists(base_path($path))) {
                throw ValidationException::withMessages([
                    'resource.display_name' => __("Cannot generate because {$path} already exists."),
                ]);
            }
        }

        $routes = File::exists(base_path('routes/web.php')) ? File::get(base_path('routes/web.php')) : '';

        if (str_contains($routes, "// builder:start {$definition['name']}")) {
            throw ValidationException::withMessages([
                'resource.display_name' => __('This resource already has a route block.'),
            ]);
        }
    }

    protected function createMenu(array $definition): ?BuilderMenu
    {
        if (! BuilderMenu::tableReady()) {
            return null;
        }

        $parentId = $definition['menu']['parent_id'] ?? null;
        $parentId = is_numeric($parentId) ? (int) $parentId : null;

        if (! $parentId) {
            $parentId = BuilderMenu::query()
                ->where('label', 'Management')
                ->where('is_locked', true)
                ->value('id');
        }

        if (! $parentId) {
            $parentId = BuilderMenu::query()->create([
                'label' => 'Generated Resources',
                'icon' => null,
                'order' => 45,
                'permission' => null,
                'route_name' => null,
                'is_builder_generated' => true,
                'is_locked' => false,
            ])->id;
        }

        return BuilderMenu::query()->create([
            'parent_id' => $parentId,
            'label' => $definition['menu']['label'] ?? $definition['plural_display_name'],
            'icon' => $definition['menu']['icon'] ?? $definition['icon'],
            'order' => $definition['menu']['order'] ?? 100,
            'permission' => "view {$definition['permission_subject']}",
            'route_name' => "{$definition['route_name']}.index",
            'is_builder_generated' => true,
            'is_locked' => false,
        ]);
    }

    protected function createPermissions(array $definition): void
    {
        $guard = config('auth.defaults.guard', 'web');
        $permissions = $this->permissionNames($definition['route_prefix']);

        foreach ($permissions as $permissionName) {
            Permission::findOrCreate($permissionName, $guard);
        }

        $roles = $definition['permissions']['roles'] ?? [Access::ROLE_ADMIN];

        foreach ($roles as $roleName) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->givePermissionTo($permissions);
        }

        Role::findOrCreate(Access::ROLE_ADMIN, $guard)->givePermissionTo($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function writeFiles(array $files, BuilderResource $resource): void
    {
        foreach ($files as $path => $file) {
            $absolutePath = base_path($path);

            File::ensureDirectoryExists(dirname($absolutePath));
            File::put($absolutePath, $file['content']);

            $this->writtenPaths[] = $path;

            BuilderGeneratedFile::query()->create([
                'resource_id' => $resource->id,
                'path' => $path,
                'checksum_at_generation' => hash_file('sha256', $absolutePath),
                'stub_used' => $file['stub'],
            ]);
        }
    }

    protected function appendRoutes(array $definition): void
    {
        $path = base_path('routes/web.php');
        $contents = File::get($path);
        $useLine = "use App\\Http\\Controllers\\{$definition['controller_name']};\n";

        if (! str_contains($contents, $useLine)) {
            $contents = str_replace(
                'use Illuminate\Support\Facades\Route;',
                $useLine.'use Illuminate\Support\Facades\Route;',
                $contents,
            );
        }

        $block = <<<PHP

// builder:start {$definition['name']}
Route::middleware(['auth', 'verified'])
    ->resource('{$definition['route_prefix']}', {$definition['controller_name']}::class)
    ->names('{$definition['route_name']}')
    ->except(['show']);
// builder:end {$definition['name']}

PHP;

        $contents = str_replace("\nrequire __DIR__.'/settings.php';", $block."require __DIR__.'/settings.php';", $contents);

        File::put($path, $contents);
        $this->routesUpdated = true;
    }

    protected function removeRouteBlock(array $definition): void
    {
        $path = base_path('routes/web.php');

        if (! File::exists($path)) {
            return;
        }

        $contents = File::get($path);
        $contents = preg_replace(
            "/\n?\/\/ builder:start {$definition['name']}.*?\/\/ builder:end {$definition['name']}\n?/s",
            "\n",
            $contents,
        ) ?? $contents;
        $contents = str_replace("use App\\Http\\Controllers\\{$definition['controller_name']};\n", '', $contents);
        $contents = preg_replace("/\n{3,}/", "\n\n", $contents) ?? $contents;

        File::put($path, $contents);
    }

    protected function runMigration(array $definition): void
    {
        $this->migrationPath = collect($this->writtenPaths)
            ->first(fn (string $path): bool => str_starts_with($path, 'database/migrations/') && str_contains($path, "_create_{$definition['table_name']}_table.php"));

        if (! $this->migrationPath) {
            return;
        }

        $exitCode = Artisan::call('migrate', [
            '--path' => $this->migrationPath,
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException(trim(Artisan::output()) ?: 'Migration failed.');
        }

        $this->migrationRan = true;
    }

    protected function rollbackMigration(): void
    {
        if (! $this->migrationPath) {
            return;
        }

        Artisan::call('migrate:rollback', [
            '--path' => $this->migrationPath,
            '--step' => 1,
            '--force' => true,
        ]);
    }

    protected function clearCachesAndRegenerateRoutes(): void
    {
        foreach (['route:clear', 'config:clear', 'view:clear', 'optimize:clear'] as $command) {
            Artisan::call($command);
        }

        if (array_key_exists('wayfinder:generate', Artisan::all())) {
            $exitCode = Artisan::call('wayfinder:generate');

            if ($exitCode !== 0) {
                throw new RuntimeException(trim(Artisan::output()) ?: 'Wayfinder route generation failed.');
            }
        }
    }

    protected function deleteWrittenFiles(): void
    {
        foreach (array_reverse($this->writtenPaths) as $path) {
            File::delete(base_path($path));
        }
    }

    protected function permissionNames(string $routePrefix): array
    {
        $subject = str_replace(['-', '_', '/'], ' ', $routePrefix);

        return [
            "view {$subject}",
            "create {$subject}",
            "edit {$subject}",
            "delete {$subject}",
        ];
    }

    protected function definitionFromResource(BuilderResource $resource): array
    {
        $modelName = Str::studly($resource->name);

        return [
            'name' => $resource->name,
            'table_name' => $resource->table_name,
            'route_prefix' => $resource->route_prefix,
            'route_name' => str_replace('/', '.', $resource->route_prefix),
            'controller_name' => "{$modelName}Controller",
        ];
    }

    protected function renderFiles(array $definition): array
    {
        $timestamp = now()->format('Y_m_d_His');
        $table = $definition['table_name'];
        $routePath = $definition['route_prefix'];
        $typeName = Str::studly($definition['name']);

        return [
            "database/migrations/{$timestamp}_create_{$table}_table.php" => [
                'stub' => 'migration.create.stub',
                'content' => $this->renderMigration($definition),
            ],
            "app/Models/{$definition['model_name']}.php" => [
                'stub' => 'model.stub',
                'content' => $this->renderModel($definition),
            ],
            "app/Http/Controllers/{$definition['controller_name']}.php" => [
                'stub' => 'controller.stub',
                'content' => $this->renderController($definition),
            ],
            "app/Http/Requests/{$typeName}/Store{$typeName}Request.php" => [
                'stub' => 'request.store.stub',
                'content' => $this->renderRequest($definition, 'store'),
            ],
            "app/Http/Requests/{$typeName}/Update{$typeName}Request.php" => [
                'stub' => 'request.update.stub',
                'content' => $this->renderRequest($definition, 'update'),
            ],
            "app/Policies/{$typeName}Policy.php" => [
                'stub' => 'policy.stub',
                'content' => $this->renderPolicy($definition),
            ],
            "resources/js/pages/{$routePath}/index.tsx" => [
                'stub' => 'page.index.stub',
                'content' => $this->renderPageIndex($definition),
            ],
            "resources/js/pages/{$routePath}/create.tsx" => [
                'stub' => 'page.create.stub',
                'content' => $this->renderPageCreate($definition),
            ],
            "resources/js/pages/{$routePath}/edit.tsx" => [
                'stub' => 'page.edit.stub',
                'content' => $this->renderPageEdit($definition),
            ],
            "resources/js/pages/{$routePath}/form.tsx" => [
                'stub' => 'page.form.stub',
                'content' => $this->renderPageForm($definition),
            ],
            "resources/js/pages/{$routePath}/columns.tsx" => [
                'stub' => 'page.columns.stub',
                'content' => $this->renderPageColumns($definition),
            ],
            "resources/js/types/{$definition['name']}.ts" => [
                'stub' => 'types.stub',
                'content' => $this->renderTypes($definition),
            ],
            "tests/Feature/{$typeName}Test.php" => [
                'stub' => 'test.feature.stub',
                'content' => $this->renderFeatureTest($definition),
            ],
        ];
    }

    protected function renderMigration(array $definition): string
    {
        $columns = collect($definition['fields'])
            ->map(fn (array $field): string => '            '.$this->migrationColumn($field))
            ->implode("\n");
        $timestamps = $definition['options']['timestamps'] ? "\n            \$table->timestamps();" : '';
        $softDeletes = $definition['options']['soft_delete'] ? "\n            \$table->softDeletes();" : '';

        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('{$definition['table_name']}', function (Blueprint \$table): void {
            \$table->id();
{$columns}{$timestamps}{$softDeletes}
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('{$definition['table_name']}');
    }
};

PHP;
    }

    protected function migrationColumn(array $field): string
    {
        $type = BuilderFieldType::from($field['type']);
        $name = $field['name'];
        $config = $field['config'];
        $flags = $field['flags'];
        $validation = $field['validation'];

        $column = match ($type) {
            BuilderFieldType::String => "\$table->string('{$name}', ".(int) ($config['length'] ?? 255).')',
            BuilderFieldType::Text => "\$table->text('{$name}')",
            BuilderFieldType::Integer => "\$table->integer('{$name}')",
            BuilderFieldType::Decimal => "\$table->decimal('{$name}', ".(int) ($config['precision'] ?? 10).', '.(int) ($config['scale'] ?? 2).')',
            BuilderFieldType::Boolean => "\$table->boolean('{$name}')",
            BuilderFieldType::Date => "\$table->date('{$name}')",
            BuilderFieldType::DateTime => "\$table->dateTime('{$name}')",
            BuilderFieldType::Select, BuilderFieldType::File, BuilderFieldType::Image => "\$table->string('{$name}', ".(int) ($config['length'] ?? 255).')',
            BuilderFieldType::RelationBelongsTo => "\$table->foreignId('{$name}')",
            BuilderFieldType::MultiFile, BuilderFieldType::Json => "\$table->json('{$name}')",
            BuilderFieldType::RichText => "\$table->longText('{$name}')",
        };

        if ($flags['nullable']) {
            $column .= '->nullable()';
        }

        if (array_key_exists('default', $config) && $config['default'] !== null && $config['default'] !== '') {
            $column .= '->default('.$this->phpValue($config['default']).')';
        } elseif ($type === BuilderFieldType::Boolean) {
            $column .= '->default(false)';
        }

        if ($type === BuilderFieldType::RelationBelongsTo) {
            $relatedTable = $config['related_table'] ?? Str::plural(Str::beforeLast($name, '_id'));
            $column .= "->constrained('{$relatedTable}')";
            $column .= $flags['nullable'] ? '->nullOnDelete()' : '->cascadeOnDelete()';
        } elseif ($validation['unique']) {
            $column .= '->unique()';
        } elseif ($flags['indexed']) {
            $column .= '->index()';
        }

        return $column.';';
    }

    protected function renderModel(array $definition): string
    {
        $fillable = $this->shortArray(collect($definition['fields'])->pluck('name')->all());
        $casts = collect($definition['fields'])
            ->mapWithKeys(function (array $field): array {
                $cast = BuilderFieldType::from($field['type'])->cast($field['config']);

                return $cast ? [$field['name'] => $cast] : [];
            })
            ->when($definition['options']['soft_delete'], fn ($collection) => $collection->put('deleted_at', 'datetime'))
            ->all();
        $castsCode = $this->assocArray($casts, 3);
        $softDeleteImport = $definition['options']['soft_delete'] ? "use Illuminate\\Database\\Eloquent\\SoftDeletes;\n" : '';
        $softDeleteTrait = $definition['options']['soft_delete'] ? "\n    use SoftDeletes;\n" : '';
        $relationImports = collect($definition['relations'])->isNotEmpty() ? "use Illuminate\\Database\\Eloquent\\Relations\\BelongsTo;\n" : '';
        $relationMethods = collect($definition['relations'])
            ->map(fn (array $relation): string => $this->modelRelationMethod($relation))
            ->implode("\n");

        return <<<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
{$relationImports}{$softDeleteImport}
#[Fillable({$fillable})]
class {$definition['model_name']} extends Model
{{$softDeleteTrait}
    protected function casts(): array
    {
        return {$castsCode};
    }
{$relationMethods}}

PHP;
    }

    protected function modelRelationMethod(array $relation): string
    {
        $relationName = $relation['config']['relation_name'];
        $classBaseName = class_basename($relation['related_model_class']);
        $foreignKey = $relation['foreign_key'];

        return <<<PHP

    public function {$relationName}(): BelongsTo
    {
        return \$this->belongsTo({$classBaseName}::class, '{$foreignKey}');
    }

PHP;
    }

    protected function renderController(array $definition): string
    {
        $typeName = $definition['model_name'];
        $variable = $definition['variable_name'];
        $routeName = $definition['route_name'];
        $requestNamespace = "App\\Http\\Requests\\{$typeName}";
        $relationImports = collect($definition['relations'])
            ->pluck('related_model_class')
            ->filter()
            ->unique()
            ->map(fn (string $class): string => "use {$class};")
            ->implode("\n");
        $relationImports = $relationImports ? $relationImports."\n" : '';
        $withRelations = $this->shortArray(collect($definition['relations'])->pluck('config.relation_name')->all());
        $searchBlock = $this->controllerSearchBlock($definition);
        $serializeBody = $this->controllerSerializeBody($definition);
        $selectOptionsBody = $this->controllerSelectOptionsBody($definition);
        $payloadFields = $this->shortArray(collect($definition['fields'])->pluck('name')->all());

        return <<<PHP
<?php

namespace App\Http\Controllers;

use App\Http\Requests\\{$typeName}\\Store{$typeName}Request;
use App\Http\Requests\\{$typeName}\\Update{$typeName}Request;
use App\Models\\{$typeName};
{$relationImports}use App\Support\ActivityLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class {$definition['controller_name']} extends Controller
{
    use AuthorizesRequests;

    public function index(Request \$request): Response
    {
        \$this->authorize('viewAny', {$typeName}::class);

        \$search = trim((string) \$request->string('search'));

        \${$definition['plural_variable_name']} = {$typeName}::query()
            ->with({$withRelations})
{$searchBlock}
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn ({$typeName} \${$variable}): array => \$this->serialize(\${$variable}));

        return Inertia::render('{$definition['route_prefix']}/index', [
            'filters' => [
                'search' => \$search,
            ],
            'items' => \${$definition['plural_variable_name']},
        ]);
    }

    public function create(): Response
    {
        \$this->authorize('create', {$typeName}::class);

        return Inertia::render('{$definition['route_prefix']}/create', [
            'selectOptions' => \$this->selectOptions(),
        ]);
    }

    public function store(Store{$typeName}Request \$request): RedirectResponse
    {
        \$this->authorize('create', {$typeName}::class);

        \${$variable} = {$typeName}::query()->create(\$this->payload(\$request->validated()));

        ActivityLogger::log(
            '{$definition['route_prefix']}',
            'created',
            sprintf('Created {$definition['display_name']} #%s.', \${$variable}->getKey()),
            \${$variable},
            [],
            \$request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('{$definition['display_name']} created.')]);

        return to_route('{$routeName}.index');
    }

    public function edit({$typeName} \${$variable}): Response
    {
        \$this->authorize('update', \${$variable});

        return Inertia::render('{$definition['route_prefix']}/edit', [
            'item' => \$this->serialize(\${$variable}->load({$withRelations})),
            'selectOptions' => \$this->selectOptions(),
        ]);
    }

    public function update(Update{$typeName}Request \$request, {$typeName} \${$variable}): RedirectResponse
    {
        \$this->authorize('update', \${$variable});

        \${$variable}->update(\$this->payload(\$request->validated()));

        ActivityLogger::log(
            '{$definition['route_prefix']}',
            'updated',
            sprintf('Updated {$definition['display_name']} #%s.', \${$variable}->getKey()),
            \${$variable},
            [],
            \$request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('{$definition['display_name']} updated.')]);

        return to_route('{$routeName}.index');
    }

    public function destroy(Request \$request, {$typeName} \${$variable}): RedirectResponse
    {
        \$this->authorize('delete', \${$variable});

        ActivityLogger::log(
            '{$definition['route_prefix']}',
            'deleted',
            sprintf('Deleted {$definition['display_name']} #%s.', \${$variable}->getKey()),
            \${$variable},
            [],
            \$request->user(),
        );

        \${$variable}->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('{$definition['display_name']} deleted.')]);

        return to_route('{$routeName}.index');
    }

    protected function payload(array \$validated): array
    {
        return collect(\$validated)->only({$payloadFields})->all();
    }

    protected function serialize({$typeName} \${$variable}): array
    {
        return [
            'id' => \${$variable}->id,
{$serializeBody}
            'created_at' => \${$variable}->created_at?->toISOString(),
            'updated_at' => \${$variable}->updated_at?->toISOString(),
        ];
    }

    protected function selectOptions(): array
    {
        return [
{$selectOptionsBody}
        ];
    }
}

PHP;
    }

    protected function controllerSearchBlock(array $definition): string
    {
        $searchable = collect($definition['fields'])
            ->filter(fn (array $field): bool => (bool) $field['flags']['searchable'])
            ->reject(fn (array $field): bool => $field['type'] === BuilderFieldType::RelationBelongsTo->value)
            ->pluck('name')
            ->values();

        if ($searchable->isEmpty()) {
            return '';
        }

        $conditions = $searchable
            ->map(function (string $field, int $index): string {
                $method = $index === 0 ? 'where' : 'orWhere';

                return "                    \$query->{$method}('{$field}', 'like', \"%{\$search}%\");";
            })
            ->implode("\n");

        return <<<PHP
            ->when(\$search !== '', function (\$query) use (\$search): void {
                \$query->where(function (\$query) use (\$search): void {
{$conditions}
                });
            })
PHP;
    }

    protected function controllerSerializeBody(array $definition): string
    {
        return collect($definition['fields'])
            ->map(function (array $field) use ($definition): string {
                $variable = $definition['variable_name'];
                $name = $field['name'];
                $value = match (BuilderFieldType::from($field['type'])) {
                    BuilderFieldType::Boolean => "(bool) \${$variable}->{$name}",
                    BuilderFieldType::Date => "\${$variable}->{$name}?->toDateString()",
                    BuilderFieldType::DateTime => "\${$variable}->{$name}?->format('Y-m-d\\TH:i')",
                    BuilderFieldType::Decimal => "\${$variable}->{$name} !== null ? (string) \${$variable}->{$name} : null",
                    default => "\${$variable}->{$name}",
                };
                $line = "            '{$name}' => {$value},";

                if ($field['type'] === BuilderFieldType::RelationBelongsTo->value) {
                    $relationName = $field['config']['relation_name'];
                    $displayField = $field['config']['display_field'];
                    $line .= "\n            '{$relationName}' => \${$variable}->{$relationName} ? [";
                    $line .= "\n                'id' => \${$variable}->{$relationName}->id,";
                    $line .= "\n                'label' => (string) \${$variable}->{$relationName}->{$displayField},";
                    $line .= "\n            ] : null,";
                }

                return $line;
            })
            ->implode("\n");
    }

    protected function controllerSelectOptionsBody(array $definition): string
    {
        return collect($definition['relations'])
            ->map(function (array $relation): string {
                $classBaseName = class_basename($relation['related_model_class']);
                $foreignKey = $relation['foreign_key'];
                $displayField = $relation['display_field'] ?: 'id';

                return <<<PHP
            '{$foreignKey}' => {$classBaseName}::query()
                ->orderBy('{$displayField}')
                ->limit(100)
                ->get(['id', '{$displayField}'])
                ->map(fn ({$classBaseName} \$record): array => [
                    'value' => (string) \$record->id,
                    'label' => (string) \$record->{$displayField},
                ])
                ->values()
                ->all(),
PHP;
            })
            ->implode("\n");
    }

    protected function renderRequest(array $definition, string $mode): string
    {
        $typeName = $definition['model_name'];
        $className = ($mode === 'store' ? 'Store' : 'Update')."{$typeName}Request";
        $permission = $mode === 'store' ? "create {$definition['permission_subject']}" : "edit {$definition['permission_subject']}";
        $rules = collect($definition['fields'])
            ->map(fn (array $field): string => $this->requestRuleLine($definition, $field, $mode))
            ->implode("\n");
        $routeModelLine = $mode === 'update' ? "\n        \${$definition['variable_name']} = \$this->route('{$definition['variable_name']}');\n" : '';
        $ruleImport = $this->requestUsesRule($definition) ? "use Illuminate\\Validation\\Rule;\n" : '';

        return <<<PHP
<?php

namespace App\Http\Requests\\{$typeName};

use Illuminate\Foundation\Http\FormRequest;
{$ruleImport}

class {$className} extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) \$this->user()?->can('{$permission}');
    }

    public function rules(): array
    {{$routeModelLine}
        return [
{$rules}
        ];
    }
}

PHP;
    }

    protected function requestUsesRule(array $definition): bool
    {
        return collect($definition['fields'])->contains(
            fn (array $field): bool => $field['validation']['unique']
                || in_array($field['type'], [
                    BuilderFieldType::Select->value,
                    BuilderFieldType::RelationBelongsTo->value,
                ], true),
        );
    }

    protected function requestRuleLine(array $definition, array $field, string $mode): string
    {
        $rules = [];
        $rules[] = $field['flags']['nullable'] ? 'nullable' : 'required';
        $type = BuilderFieldType::from($field['type']);

        match ($type) {
            BuilderFieldType::String, BuilderFieldType::Text, BuilderFieldType::RichText, BuilderFieldType::File, BuilderFieldType::Image => $rules[] = 'string',
            BuilderFieldType::Integer, BuilderFieldType::RelationBelongsTo => $rules[] = 'integer',
            BuilderFieldType::Decimal => $rules[] = 'numeric',
            BuilderFieldType::Boolean => $rules[] = 'boolean',
            BuilderFieldType::Date, BuilderFieldType::DateTime => $rules[] = 'date',
            BuilderFieldType::MultiFile, BuilderFieldType::Json => $rules[] = 'array',
            BuilderFieldType::Select => null,
        };

        if ($field['validation']['min'] !== null) {
            $rules[] = 'min:'.$field['validation']['min'];
        }

        if ($field['validation']['max'] !== null && ! in_array($type, [BuilderFieldType::Select, BuilderFieldType::RelationBelongsTo], true)) {
            $rules[] = 'max:'.$field['validation']['max'];
        }

        if ($field['validation']['regex']) {
            $rules[] = 'regex:'.$field['validation']['regex'];
        }

        foreach ($field['validation']['custom_rules'] as $customRule) {
            if (is_string($customRule) && $customRule !== '') {
                $rules[] = $customRule;
            }
        }

        $parts = collect($rules)->map(fn (string $rule): string => "'{$rule}'")->all();

        if ($type === BuilderFieldType::Select) {
            $values = collect($field['config']['options'] ?? [])->pluck('value')->map(fn ($value): string => (string) $value)->all();
            $parts[] = 'Rule::in('.$this->shortArray($values).')';
        }

        if ($type === BuilderFieldType::RelationBelongsTo) {
            $parts[] = "Rule::exists('{$field['config']['related_table']}', 'id')";
        }

        if ($field['validation']['unique']) {
            $unique = "Rule::unique('{$definition['table_name']}', '{$field['name']}')";

            if ($mode === 'update') {
                $unique .= "->ignore(\${$definition['variable_name']}?->id)";
            }

            $parts[] = $unique;
        }

        return "            '{$field['name']}' => [".implode(', ', $parts).'],';
    }

    protected function renderPolicy(array $definition): string
    {
        return <<<PHP
<?php

namespace App\Policies;

use App\Models\\{$definition['model_name']};
use App\Models\User;

class {$definition['model_name']}Policy
{
    public function viewAny(User \$user): bool
    {
        return \$user->can('view {$definition['permission_subject']}');
    }

    public function view(User \$user, {$definition['model_name']} \${$definition['variable_name']}): bool
    {
        return \$user->can('view {$definition['permission_subject']}');
    }

    public function create(User \$user): bool
    {
        return \$user->can('create {$definition['permission_subject']}');
    }

    public function update(User \$user, {$definition['model_name']} \${$definition['variable_name']}): bool
    {
        return \$user->can('edit {$definition['permission_subject']}');
    }

    public function delete(User \$user, {$definition['model_name']} \${$definition['variable_name']}): bool
    {
        return \$user->can('delete {$definition['permission_subject']}');
    }
}

PHP;
    }

    protected function renderPageIndex(array $definition): string
    {
        $fields = $this->typescriptFields($definition);
        $typeName = $definition['model_name'];
        $typeImport = "@/types/{$definition['name']}";

        return <<<TSX
import { Head } from '@inertiajs/react';
import { GeneratedResourceIndex } from '@/components/builder/generated-resource-index';
import type { Paginated{$typeName}s } from '{$typeImport}';

type Props = {
    items: Paginated{$typeName}s;
    filters: {
        search: string;
    };
};

const fields = {$fields};

export default function {$typeName}Index({ items, filters }: Props) {
    return (
        <>
            <Head title="{$definition['plural_display_name']}" />
            <GeneratedResourceIndex
                title="{$definition['plural_display_name']}"
                description="Manage {$definition['plural_display_name']} generated by the CRUD builder."
                routePrefix="{$definition['route_prefix']}"
                createLabel="New {$definition['display_name']}"
                items={items}
                fields={fields}
                filters={filters}
            />
        </>
    );
}

{$typeName}Index.layout = {
    breadcrumbs: [
        {
            title: '{$definition['plural_display_name']}',
            href: '/{$definition['route_prefix']}',
        },
    ],
};

TSX;
    }

    protected function renderPageCreate(array $definition): string
    {
        $typeName = $definition['model_name'];

        return <<<TSX
import { Head } from '@inertiajs/react';
import {$typeName}Form from '@/pages/{$definition['route_prefix']}/form';
import type { GeneratedSelectOptions } from '@/components/builder/generated-resource-form';

type Props = {
    selectOptions: GeneratedSelectOptions;
};

export default function Create{$typeName}({ selectOptions }: Props) {
    return (
        <>
            <Head title="Create {$definition['display_name']}" />
            <{$typeName}Form
                title="Create {$definition['display_name']}"
                description="Create a new {$definition['display_name']} record."
                selectOptions={selectOptions}
            />
        </>
    );
}

Create{$typeName}.layout = {
    breadcrumbs: [
        {
            title: '{$definition['plural_display_name']}',
            href: '/{$definition['route_prefix']}',
        },
        {
            title: 'Create {$definition['display_name']}',
            href: '/{$definition['route_prefix']}/create',
        },
    ],
};

TSX;
    }

    protected function renderPageEdit(array $definition): string
    {
        $typeName = $definition['model_name'];
        $typeImport = "@/types/{$definition['name']}";

        return <<<TSX
import { Head } from '@inertiajs/react';
import {$typeName}Form from '@/pages/{$definition['route_prefix']}/form';
import type { GeneratedSelectOptions } from '@/components/builder/generated-resource-form';
import type { {$typeName} } from '{$typeImport}';

type Props = {
    item: {$typeName};
    selectOptions: GeneratedSelectOptions;
};

export default function Edit{$typeName}({ item, selectOptions }: Props) {
    return (
        <>
            <Head title={`Edit {$definition['display_name']} #\${item.id}`} />
            <{$typeName}Form
                item={item}
                title={`Edit {$definition['display_name']} #\${item.id}`}
                description="Update this {$definition['display_name']} record."
                selectOptions={selectOptions}
            />
        </>
    );
}

Edit{$typeName}.layout = {
    breadcrumbs: [
        {
            title: '{$definition['plural_display_name']}',
            href: '/{$definition['route_prefix']}',
        },
        {
            title: 'Edit {$definition['display_name']}',
            href: '/{$definition['route_prefix']}',
        },
    ],
};

TSX;
    }

    protected function renderPageForm(array $definition): string
    {
        $fields = $this->typescriptFields($definition);
        $typeName = $definition['model_name'];
        $typeImport = "@/types/{$definition['name']}";

        return <<<TSX
import { GeneratedResourceForm } from '@/components/builder/generated-resource-form';
import type { GeneratedSelectOptions } from '@/components/builder/generated-resource-form';
import type { {$typeName} } from '{$typeImport}';

type Props = {
    item?: {$typeName};
    title: string;
    description: string;
    selectOptions: GeneratedSelectOptions;
};

const fields = {$fields};

export default function {$typeName}Form({
    item,
    title,
    description,
    selectOptions,
}: Props) {
    return (
        <GeneratedResourceForm
            item={item}
            title={title}
            description={description}
            routePrefix="{$definition['route_prefix']}"
            indexLabel="{$definition['plural_display_name']}"
            submitLabel={item ? 'Save changes' : 'Create {$definition['display_name']}'}
            fields={fields}
            selectOptions={selectOptions}
        />
    );
}

TSX;
    }

    protected function renderPageColumns(array $definition): string
    {
        $fields = $this->typescriptFields($definition);

        return <<<TSX
export const columns = {$fields};

TSX;
    }

    protected function renderTypes(array $definition): string
    {
        $typeName = $definition['model_name'];
        $lines = collect($definition['fields'])
            ->flatMap(function (array $field): array {
                $nullable = $field['flags']['nullable'] ? ' | null' : '';
                $type = match (BuilderFieldType::from($field['type'])) {
                    BuilderFieldType::Integer, BuilderFieldType::RelationBelongsTo => 'number',
                    BuilderFieldType::Decimal => 'string',
                    BuilderFieldType::Boolean => 'boolean',
                    BuilderFieldType::MultiFile, BuilderFieldType::Json => 'unknown[]',
                    default => 'string',
                };
                $lines = ["    {$field['name']}: {$type}{$nullable};"];

                if ($field['type'] === BuilderFieldType::RelationBelongsTo->value) {
                    $lines[] = "    {$field['config']['relation_name']}?: { id: number; label: string } | null;";
                }

                return $lines;
            })
            ->implode("\n");

        return <<<TS
import type { PaginatedCollection } from '@/types/ui';

export type {$typeName} = {
    id: number;
{$lines}
    created_at: string | null;
    updated_at: string | null;
};

export type Paginated{$typeName}s = PaginatedCollection<{$typeName}>;

TS;
    }

    protected function renderFeatureTest(array $definition): string
    {
        $typeName = $definition['model_name'];
        $payload = $this->testPayload($definition);
        $updatedPayload = $this->testPayload($definition, true);
        $permissionSubject = $definition['permission_subject'];

        return <<<PHP
<?php

use App\Models\\{$typeName};
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('allows permitted users to manage {$definition['plural_display_name']}', function () {
    foreach (['view {$permissionSubject}', 'create {$permissionSubject}', 'edit {$permissionSubject}', 'delete {$permissionSubject}'] as \$permission) {
        Permission::findOrCreate(\$permission);
    }

    \$user = User::factory()->admin()->create();
    \$user->givePermissionTo(['view {$permissionSubject}', 'create {$permissionSubject}', 'edit {$permissionSubject}', 'delete {$permissionSubject}']);

    \$this->actingAs(\$user)
        ->get(route('{$definition['route_name']}.index'))
        ->assertOk();

    \$this->actingAs(\$user)
        ->post(route('{$definition['route_name']}.store'), {$payload})
        ->assertRedirect(route('{$definition['route_name']}.index'));

    \${$definition['variable_name']} = {$typeName}::query()->firstOrFail();

    \$this->actingAs(\$user)
        ->patch(route('{$definition['route_name']}.update', \${$definition['variable_name']}), {$updatedPayload})
        ->assertRedirect(route('{$definition['route_name']}.index'));

    \$this->actingAs(\$user)
        ->delete(route('{$definition['route_name']}.destroy', \${$definition['variable_name']}))
        ->assertRedirect(route('{$definition['route_name']}.index'));
});

PHP;
    }

    protected function testPayload(array $definition, bool $updated = false): string
    {
        $values = collect($definition['fields'])
            ->reject(fn (array $field): bool => $field['type'] === BuilderFieldType::RelationBelongsTo->value)
            ->mapWithKeys(function (array $field) use ($updated): array {
                $value = match (BuilderFieldType::from($field['type'])) {
                    BuilderFieldType::Integer => $updated ? 2 : 1,
                    BuilderFieldType::Decimal => $updated ? '25.50' : '10.00',
                    BuilderFieldType::Boolean => $updated ? false : true,
                    BuilderFieldType::Date => $updated ? '2026-02-02' : '2026-01-01',
                    BuilderFieldType::DateTime => $updated ? '2026-02-02 10:00:00' : '2026-01-01 10:00:00',
                    BuilderFieldType::Select => (string) data_get($field, 'config.options.0.value', 'draft'),
                    BuilderFieldType::Json, BuilderFieldType::MultiFile => [],
                    default => $updated ? "Updated {$field['label']}" : "Test {$field['label']}",
                };

                return [$field['name'] => $value];
            })
            ->all();

        return $this->assocArray($values, 2);
    }

    protected function typescriptFields(array $definition): string
    {
        $fields = collect($definition['fields'])
            ->map(fn (array $field): array => [
                'name' => $field['name'],
                'label' => $field['label'],
                'type' => $field['type'],
                'inList' => $field['flags']['in_list'],
                'inForm' => $field['flags']['in_form'],
                'required' => ! $field['flags']['nullable'],
                'relationName' => $field['config']['relation_name'] ?? null,
                'options' => $field['config']['options'] ?? null,
            ])
            ->values()
            ->all();

        return json_encode($fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    protected function shortArray(array $values): string
    {
        return '['.collect($values)->map(fn ($value): string => $this->phpValue($value))->implode(', ').']';
    }

    protected function assocArray(array $values, int $indentLevel): string
    {
        if ($values === []) {
            return '[]';
        }

        $indent = str_repeat('    ', $indentLevel);
        $closingIndent = str_repeat('    ', max(0, $indentLevel - 1));
        $lines = collect($values)
            ->map(fn ($value, string $key): string => "{$indent}'{$key}' => ".$this->phpValue($value).',')
            ->implode("\n");

        return "[\n{$lines}\n{$closingIndent}]";
    }

    protected function phpValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_array($value)) {
            return $this->assocArray($value, 2);
        }

        return "'".str_replace("'", "\\'", (string) $value)."'";
    }
}
