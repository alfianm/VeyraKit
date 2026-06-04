# Two-Factor Auth

Fortify provides TOTP-based 2FA. The React frontend lives in two components:

- `components/two-factor-setup-modal.tsx` — QR code, manual key, confirm flow.
- `components/two-factor-recovery-codes.tsx` — display & regenerate recovery codes.

## User flow

1. User goes to **Settings → Two-factor authentication**.
2. They click **Enable**. The modal shows a QR code + manual setup key.
3. They scan it with an authenticator app, enter a 6-digit code, and click **Confirm**.
4. The kit displays the recovery codes — they must save these before closing.
5. On the next login, after entering email/password, they hit a challenge screen asking for the 6-digit code (or a recovery code).

## Storage

- `users.two_factor_secret` — encrypted shared secret.
- `users.two_factor_recovery_codes` — encrypted recovery codes.
- `users.two_factor_confirmed_at` — timestamp set once setup is confirmed.

These columns are added by Fortify's migration. They are encrypted at rest using `APP_KEY`, so keep that key safe.

## Surfacing 2FA status

`HandleInertiaRequests` exposes `auth.user.two_factor_enabled`, so the sidebar or dashboard can show whether a user has 2FA on.

## Disabling 2FA platform-wide

Comment out `Features::twoFactorAuthentication()` in `config/fortify.php`. Existing data stays in the DB but no challenge is enforced.

Next: [Roles & Permissions](/docs/authorization).
