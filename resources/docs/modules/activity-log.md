# Activity Log

**Routes:** `activity.index` at `/activity`.
**Permission:** `view activity logs`.

Auditable trail of admin actions. Every consequential action in the kit calls `ActivityLogger::log(...)`, which writes a row.

## What gets logged

By default:

- User created / updated / archived / restored / force-deleted / invited.
- Role created / updated / deleted; permissions attached / detached.
- App settings updated (per group).
- Media uploaded / archived / restored / force-deleted.
- Failed jobs retried / deleted.

## Shape

```
id              | bigint
causer_id       | nullable, FK to users
causer_type     | nullable (polymorphic — but we always use User)
category        | string — e.g. 'users', 'roles', 'app-settings'
event           | string — e.g. 'created', 'updated', 'archived'
description     | string — human-readable
subject_id      | nullable
subject_type    | nullable
subject_label   | string — denormalized label so deleted subjects still render
properties      | json — extra context
created_at      | timestamp
```

## Calling the logger

```php
use App\Support\ActivityLogger;

ActivityLogger::log(
    category: 'orders',
    event: 'created',
    description: "Order #{$order->id} created for {$order->customer->name}",
    subject: $order,
);
```

The logger reads the current authenticated user as the causer automatically. It also calls `tableReady()` first, so it's safe to invoke even during early setup phases.

## Filters

The page supports:

- Free-text search (description).
- Filter by category.
- Filter by event.
- Date range.

## Retention

There's no automatic pruning. For long-running installs, schedule a job to delete rows older than N days:

```php
// app/Console/Kernel.php — or routes/console.php closure
Schedule::command('model:prune', ['--model' => [\App\Models\ActivityLog::class]])->daily();
```

…and add a `Prunable` trait if you want to use Laravel's pruning feature.

Next: [Internal Notifications](/docs/notifications).
