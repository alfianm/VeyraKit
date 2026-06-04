# Theming & Branding

VeyraKit separates **brand** (what users see) from **theme** (light/dark + color tokens).

## Brand: configured at runtime

Brand values live in `app_settings` and are editable from **App Settings → Branding** in the admin UI:

- App name & short name
- Logo URL & favicon URL
- Accent color (planned: full color token override)
- Tagline

The Inertia middleware exposes them as `usePage().props.appSettings.branding`, so any component can render the current brand without an extra fetch.

```tsx
const { appSettings } = usePage().props;
const logo = appSettings?.branding.logo_url;
```

## Theme: light, dark, system

The kit uses the standard shadcn token approach:

- CSS variables (`--background`, `--foreground`, `--primary`, ...) defined for both light and dark in `resources/css/`.
- A `useAppearance()` hook + `HandleAppearance` middleware coordinate the chosen mode without a flash on initial paint.
- The toggle UI is in `resources/js/components/appearance-tabs.tsx`.

To change the palette globally, edit the CSS variables — every component will follow.

## What the generator vision adds

The roadmap turns theming into a first-class feature:

- **Theme switcher in admin** — pick from prebuilt themes (Neutral, Slate, Rose, Emerald, …), persisted to `app_settings`.
- **Custom theme editor** — pick a primary color and the kit derives a full token set.
- **Per-tenant theming** — if multi-tenancy is added later, each tenant owns its own theme.

See [Theme Switcher Plan](/docs/theme-switcher) for the design sketch.

## Today's customization checklist

Until the generator lands, customize the brand by hand:

1. Edit branding in **App Settings → Branding** for runtime-changeable values.
2. Replace `public/favicon.ico` and any logo files.
3. Tweak CSS variables in `resources/css/` for color tokens.
4. Adjust `resources/js/components/app-logo.tsx` if you want a custom logo render.

Next: [Authentication (Fortify)](/docs/authentication).
