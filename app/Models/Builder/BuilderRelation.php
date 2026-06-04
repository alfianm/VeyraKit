<?php

namespace App\Models\Builder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuilderRelation extends Model
{
    protected $fillable = [
        'resource_id',
        'type',
        'related_resource_id',
        'related_model_class',
        'foreign_key',
        'local_key',
        'display_field',
        'pivot_table',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
        ];
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(BuilderResource::class, 'resource_id');
    }

    public function relatedResource(): BelongsTo
    {
        return $this->belongsTo(BuilderResource::class, 'related_resource_id');
    }
}
