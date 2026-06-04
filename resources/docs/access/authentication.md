# Authentication (Fortify)

Authentication is fully handled by Laravel Fortify. VeyraKit ships the React frontend for it — Fortify provides the backend endpoints, and the kit provides the views, validation flow, and Inertia plumbing.

## Enabled features

`config/fortify.php` enables:

- Registration
- Password reset
- Email verification
- Two-factor authentication
- Profile information updates
- Password updates

To **disable registration** in production, comment out `Features::registration()` in `config/fortify.php`. The welcome and login pages read this and hide the button automatically (`$canRegister` shared prop on the welcome route).

## Pages

| URL                       | Page component              | Purpose                                        |
| ------------------------- | --------------------------- | ---------------------------------------------- |
| `/login`                  | `auth/login.tsx`            | Email + password (with optional 2FA challenge) |
| `/register`               | `auth/register.tsx`         | Self-service signup                            |
| `/forgot-password`        | `auth/forgot-password.tsx`  | Request a reset link                           |
| `/reset-password/{token}` | `auth/reset-password.tsx`   | Set a new password                             |
| `/verify-email`           | `auth/verify-email.tsx`     | Email verification notice + resend             |
| `/confirm-password`       | `auth/confirm-password.tsx` | Re-confirm before sensitive actions            |

All of these wrap `auth-layout.tsx`.

## Login events

`App\Support\LoginEventRecorder` listens for Fortify's login/logout events and writes a row to the `login_events` table. The admin **Sessions** page reads from there — see [Login Sessions](/docs/sessions).

## Sending invitations

Admins can invite users from **Users → row menu → Send invitation**, which posts to `users/{user}/invitation` and dispatches `App\Actions\SendUserInvitation`. The action sends a password-reset email so the recipient can set their own password.

## After login: where to?

`config/fortify.php`'s `home` and `redirects` decide. Defaults send everyone to `/dashboard`. The dashboard then renders different quick actions based on permissions — see [Dashboard](/docs/dashboard).

Next: [Two-Factor Auth](/docs/two-factor).
