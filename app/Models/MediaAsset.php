<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'disk',
        'path',
        'filename',
        'original_filename',
        'mime_type',
        'extension',
        'size',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public static function tableReady(): bool
    {
        return Schema::hasTable((new static)->getTable());
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return match ($type) {
            'image' => $query->where('mime_type', 'like', 'image/%'),
            'document' => $query->where(function (Builder $query): void {
                $query->where('mime_type', 'like', 'application/%')
                    ->orWhere('mime_type', 'like', 'text/%');
            }),
            'other' => $query->where(function (Builder $query): void {
                $query->where('mime_type', 'not like', 'image/%')
                    ->where('mime_type', 'not like', 'application/%')
                    ->where('mime_type', 'not like', 'text/%');
            }),
            default => $query,
        };
    }

    public function kind(): string
    {
        if (str_starts_with((string) $this->mime_type, 'image/')) {
            return 'image';
        }

        if (
            str_starts_with((string) $this->mime_type, 'application/')
            || str_starts_with((string) $this->mime_type, 'text/')
        ) {
            return 'document';
        }

        return 'other';
    }

    public function url(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
