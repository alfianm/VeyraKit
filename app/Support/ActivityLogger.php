<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public static function log(
        string $category,
        string $event,
        string $description,
        Model|string|null $subject = null,
        array $properties = [],
        ?Authenticatable $causer = null,
        ?string $subjectLabel = null,
    ): void {
        if (! ActivityLog::tableReady()) {
            return;
        }

        $causer ??= auth()->user();

        $subjectType = null;
        $subjectId = null;

        if ($subject instanceof Model) {
            $subjectType = $subject::class;
            $subjectId = $subject->getKey();
            $subjectLabel ??= self::resolveSubjectLabel($subject);
        } elseif (is_string($subject) && $subject !== '') {
            $subjectLabel ??= $subject;
        }

        ActivityLog::query()->create([
            'category' => $category,
            'event' => $event,
            'description' => $description,
            'causer_id' => $causer?->getAuthIdentifier(),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'properties' => $properties,
        ]);

        if (in_array($category, ['jobs', 'system health'], true)) {
            InternalNotifier::notify(
                type: $category,
                title: $description,
                message: $description,
                severity: $category === 'jobs' ? 'warning' : 'info',
                actionUrl: $category === 'jobs' ? '/system/jobs' : '/system/health',
                metadata: $properties,
                creator: $causer,
            );
        }
    }

    protected static function resolveSubjectLabel(Model $subject): string
    {
        foreach (['name', 'email', 'original_filename', 'filename'] as $attribute) {
            $value = $subject->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return (string) $subject->getKey();
    }
}
