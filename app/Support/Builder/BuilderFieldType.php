<?php

namespace App\Support\Builder;

enum BuilderFieldType: string
{
    case String = 'string';
    case Text = 'text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case Date = 'date';
    case DateTime = 'datetime';
    case Select = 'select';
    case RelationBelongsTo = 'relation_belongs_to';
    case File = 'file';
    case Image = 'image';
    case MultiFile = 'multi_file';
    case RichText = 'rich_text';
    case Json = 'json';

    public static function values(): array
    {
        return array_map(fn (self $type): string => $type->value, self::cases());
    }

    public function cast(?array $config = null): ?string
    {
        return match ($this) {
            self::Integer => 'integer',
            self::Decimal => 'decimal:'.(int) ($config['scale'] ?? 2),
            self::Boolean => 'boolean',
            self::Date => 'date',
            self::DateTime => 'datetime',
            self::MultiFile, self::Json => 'array',
            default => null,
        };
    }

    public function defaultSearchable(): bool
    {
        return in_array($this, [self::String, self::Text, self::Select], true);
    }

    public function defaultSortable(): bool
    {
        return ! in_array($this, [self::Text, self::RichText, self::Json, self::MultiFile], true);
    }
}
