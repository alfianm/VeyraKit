# Login Sessions

**Routes:** `security.sessions.*` under `/security/sessions`.
**Permission:** `view login history`.

A list of recent login events recorded by `App\Support\LoginEventRecorder` (hooked into Fortify's `Login` and `Logout` events).

## Captured fields

- User
- IP address
- User agent (browser/OS)
- `created_at` (login time)
- `expired_at` (set on logout or session timeout)
- `is_successful` (false rows are failed login attempts)

## Use cases

- "Where did I last log in from?" — for the user.
- "Did someone log in from an unexpected IP?" — for the admin.
- Force-logout someone by deleting their active session row (`DELETE /security/sessions/{id}`) — this nukes the underlying Laravel session row as well.

## Failed login attempts

By default Fortify rate-limits failed logins. Failed attempts also land in `login_events` so you can spot brute-force attempts on the same email.

## Retention

Like activity logs, this table grows over time. For long-running installs, add a scheduled prune of rows older than ~90 days.

Next: [Rename & Rebrand](/docs/rename-rebrand).
