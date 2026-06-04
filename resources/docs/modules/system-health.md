# System Health & Jobs

Two related operational pages.

## System Health

**Route:** `system.health` at `/system/health`.
**Permission:** `view system health`.

A read-only snapshot of subsystem readiness:

- **PHP runtime** — version, extensions.
- **Storage** — disk writeable, free space.
- **Cache** — driver, write-then-read smoke test.
- **Queue** — driver, queue worker status (best-effort).
- **Mail** — driver, configured sender.

Each check returns a status string (`ok`, `warning`, `error`) with a description. Use this as the first place to look when something feels off.

### Adding a check

Edit `SystemHealthController` and append to the `$checks` array. Each check is a closure returning `['label' => ..., 'value' => ..., 'status' => ..., 'description' => ...]`.

## Jobs Monitor

**Routes:** `system.jobs.*` under `/system/jobs`.
**Permission:** `manage jobs`.

A view into the standard `failed_jobs` table. Two actions per row:

- **Retry** — re-pushes the job to the queue.
- **Delete** — removes the row.

There is **no view into pending or processing jobs** — that requires Horizon or a similar tool. The kit intentionally stays standard-Laravel here. If you need a deeper view, layer Laravel Horizon on top.

### Triggering work for failures

If you want a notification when a job fails:

```php
// app/Providers/AppServiceProvider.php — boot()
Queue::failing(function (JobFailed $event) {
    InternalNotifier::notify(
        User::role('admin')->get(),
        title: 'Background job failed',
        body: $event->exception->getMessage(),
        link: '/system/jobs',
    );
});
```

Next: [Recycle Bin](/docs/recycle-bin).
