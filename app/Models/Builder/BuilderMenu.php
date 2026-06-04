<?php

namespace App\Models\Builder;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class BuilderMenu extends Model
{
    protected $fillable = [
        'parent_id',
        'label',
        'icon',
        'order',
        'permission',
        'route_name',
        'is_builder_generated',
        'is_locked',
    ];

    protected function casts(): array
    {
        return [
            'is_builder_generated' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order')->orderBy('label');
    }

    public function visibleTo(?User $user): bool
    {
        if (! $this->permission) {
            return true;
        }

        return (bool) $user?->can($this->permission);
    }
}
