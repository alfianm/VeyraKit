# Internal Notifications

**Routes:** `notifications.*` under `/notifications`.
**Permission:** `view notifications`.

In-app notification inbox. Separate from Laravel's built-in `notifications` table because the kit wanted a simpler, opinionated shape and a UI tuned for it.

## Use cases

- Tell admins about a failed job they should review.
- Surface "X invited Y", "settings changed", etc.
- Anything you'd otherwise show as a banner that needs to persist across page loads.

## Calling the notifier

```php
use App\Support\InternalNotifier;

InternalNotifier::notify(
    $usersOrRoleQuery,
    title: 'Failed job spotted',
    body: 'The daily import failed at 03:00. Visit /system/jobs to retry.',
    link: '/system/jobs',
);
```

`$usersOrRoleQuery` accepts a User, a collection of Users, a User query, or a role name string.

## Surfacing the unread count

The Inertia shared prop `adminNotifications.unread` is updated on every request. Render a badge in the header or sidebar against `usePage().props.adminNotifications.unread`.

## Filters

- `?status=unread|read`
- Free-text search

## Lifecycle

- Mark one as read: `PATCH /notifications/{id}/read`
- Mark all as read: `PATCH /notifications/read-all`
- Delete: `DELETE /notifications/{id}`

There's no soft-delete here — deletion is permanent. (We treated unread/read as the soft-state.)

Next: [Reports](/docs/reports).
