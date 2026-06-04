<?php

namespace App\Models\Builder;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class BuilderResource extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'plural_display_name',
        'table_name',
        'route_prefix',
        'icon',
        'options',
        'menu_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    public function fields(): HasMany
    {
        return $this->hasMany(BuilderField::class, 'resource_id')->orderBy('order')->orderBy('id');
    }

    public function relations(): HasMany
    {
        return $this->hasMany(BuilderRelation::class, 'resource_id');
    }

    public function generatedFiles(): HasMany
    {
        return $this->hasMany(BuilderGeneratedFile::class, 'resource_id');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(BuilderMenu::class, 'menu_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
