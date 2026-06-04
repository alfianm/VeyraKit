# Frontend (Inertia + React)

The client-side app lives in `resources/js/`. Inertia is the bridge: Laravel controllers return `Inertia::render('page-name', $props)`, and Inertia mounts the matching React component, passing `$props` as React props.

## Page → component mapping

```
Inertia::render('users/index', [...])
        │
        ▼
resources/js/pages/users/index.tsx
```

Subdirectories nest naturally. A new page is **just a new file** under `pages/`.

## Layouts

```
resources/js/layouts/
├── app-layout.tsx              ← Admin sidebar layout (most pages use this)
├── auth-layout.tsx             ← Login, register, password reset
├── app/
│   ├── app-sidebar-layout.tsx
│   └── app-header-layout.tsx
└── settings/                   ← Wrapped layout for /settings/* pages
```

A typical admin page:

```tsx
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';

export default function MyPage() {
    return (
        <AppLayout breadcrumbs={[{ title: 'My Page', href: '/my-page' }]}>
            <Head title="My Page" />
            {/* ...content... */}
        </AppLayout>
    );
}
```

## Components

```
resources/js/components/
├── ui/                         ← Low-level primitives (button, input, dialog, ...)
├── admin/                      ← Composite admin components (data tables, filters, ...)
└── *.tsx                       ← Shared widgets (app-sidebar, nav-main, nav-user, ...)
```

The `ui/` folder follows the shadcn convention: each file exports a styled, accessible primitive built on Radix. They are **copied into the project** (not imported from a package), so you can edit them directly.

## Wayfinder (typed routes)

Wayfinder generates a typed route helper for every named Laravel route. Instead of:

```tsx
<Link href="/users/42/edit">Edit</Link>
```

write:

```tsx
import { users } from '@/routes';
<Link href={users.edit(42)}>Edit</Link>;
```

The helpers are regenerated automatically by the Vite plugin (`@laravel/vite-plugin-wayfinder`) on each dev run.

## Shared types

`resources/js/types/` is the single source of truth for shared shapes:

- `users.ts` — user, role, permission types.
- `app-settings.ts` — settings prop shape used in `usePage().props.appSettings`.
- `navigation.ts` — `NavItem`, `BreadcrumbItem`.
- `internal-ops.ts` — activity log, notification, job monitor.

Always type your page's props using these — don't `any`-cast `usePage().props`.

## Styling

Tailwind v4 is configured through `@tailwindcss/vite`. Global styles and theme tokens live in `resources/css/`. Color tokens (`--background`, `--foreground`, `--primary`, ...) follow the shadcn convention and switch automatically with the dark mode appearance hook (`useAppearance`).

Next: [Backend (Laravel 13)](/docs/backend).
