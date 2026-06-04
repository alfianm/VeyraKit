# Theme Switcher Plan

> Status: planned. Not yet implemented in this version of the kit.

The goal: let an admin pick from a small set of prebuilt themes — or define a custom one — without editing CSS files.

## How it'll work

### 1. Prebuilt themes

A registry of themes lives in `config/themes.php`:

```php
return [
    'neutral' => [
        'label' => 'Neutral',
        'tokens' => [
            'primary' => 'oklch(0.45 0.18 250)',
            'primary-foreground' => 'oklch(0.99 0 0)',
            // ...full token set
        ],
        'tokens_dark' => [ /* dark mode overrides */ ],
    ],
    'rose' => [ /* ... */ ],
    'emerald' => [ /* ... */ ],
    'slate' => [ /* ... */ ],
];
```

### 2. Admin picker

A new tab in **App Settings → Branding** lists the themes with a preview tile. Picking one writes `branding.theme = 'rose'` to `app_settings`.

### 3. Runtime application

`HandleInertiaRequests` already shares `appSettings`. The root Blade template reads the chosen theme and writes the token overrides into a `<style>` block in `<head>`:

```blade
<style>
    :root {
        --primary: {{ $themeTokens['primary'] }};
        --primary-foreground: {{ $themeTokens['primary-foreground'] }};
        /* ... */
    }
    .dark {
        --primary: {{ $themeTokensDark['primary'] }};
        /* ... */
    }
</style>
```

This avoids any FOUC because the tokens are server-rendered into the initial HTML.

### 4. Custom theme

A second option: pick a primary color (color picker), and the kit derives the full token set algorithmically (lighter/darker variants, hover, foreground contrast).

The derivation can use:

- A simple HSL/OKLCH manipulation library, or
- Hand-tuned ramps (`50 → 950`) inspired by Radix Colors / Tailwind palette.

## Open design questions

- **Per-user theme vs per-app theme?** Initial release: per-app only. Per-user is a settings-page nice-to-have.
- **Light & dark in one switch?** Yes — each theme defines both. The user still picks light/dark independently via the existing appearance toggle.
- **How do we preview a theme without committing?** The picker uses `data-theme="rose"` on `<html>` and swaps CSS at runtime; saving persists it.

## Why bother?

Three reasons:

1. **Per-product branding without editing CSS.** Clone the kit, pick a theme that matches the product, ship.
2. **Visual consistency.** Each prebuilt theme is hand-tuned — picking from a palette is better than ad-hoc CSS variable edits.
3. **Demo polish.** A theme switcher is the easiest "wow" demo for a generator product.

## Implementation order

Once the work starts:

1. Define the token shape & build 4–6 hand-tuned themes.
2. Persist `branding.theme` in `app_settings`.
3. Render token overrides server-side in the root template.
4. Build the picker UI.
5. Add custom primary-color derivation.

This page will become the usage doc once implementation lands.
