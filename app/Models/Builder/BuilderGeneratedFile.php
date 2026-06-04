<?php

namespace App\Models\Builder;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuilderGeneratedFile extends Model
{
    protected $fillable = [
        'resource_id',
        'path',
        'checksum_at_generation',
        'stub_used',
    ];

    public function resource(): BelongsTo
    {
        return $this->belongsTo(BuilderResource::class, 'resource_id');
    }
}
