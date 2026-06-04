<?php

namespace App\Models\Builder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuilderField extends Model
{
    protected $fillable = [
        'resource_id',
        'name',
        'label',
        'type',
        'config',
        'validation',
        'flags',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
            'validation' => 'array',
            'flags' => 'array',
        ];
    }

    public function resource(): BelongsTo
    {
        return $this->belongsTo(BuilderResource::class, 'resource_id');
    }
}
