# Stack Overview

VeyraKit picks one library per job and sticks with it.

## Backend

| Package                     | Version | Role                                                                     |
| --------------------------- | ------- | ------------------------------------------------------------------------ |
| `laravel/framework`         | ^13.0   | The framework.                                                           |
| `laravel/fortify`           | ^1.34   | Headless auth: register, login, password reset, email verification, 2FA. |
| `spatie/laravel-permission` | ^7.3    | Roles & permissions.                                                     |
| `inertiajs/inertia-laravel` | ^3.0    | Server-side Inertia adapter.                                             |
| `laravel/wayfinder`         | ^0.1.14 | Generates typed route helpers consumed by the React client.              |
| `league/commonmark`         | ^2.8    | Renders the markdown documentation site (this page).                     |
| `pestphp/pest`              | ^4.6    | Test runner.                                                             |

## Frontend

| Package            | Role                                                    |
| ------------------ | ------------------------------------------------------- |
| `@inertiajs/react` | Inertia client.                                         |
| `react` 19         | UI runtime.                                             |
| `typescript`       | Static typing.                                          |
| `tailwindcss` v4   | Utility-first styling.                                  |
| `@radix-ui/*`      | Headless primitives behind the shadcn-style components. |
| `lucide-react`     | Icon set.                                               |
| `sonner`           | Toast notifications.                                    |
| `vite`             | Bundler.                                                |

## Why this combination?

- **Inertia + React + TypeScript** keeps you on the Laravel routing model while letting the UI be modern and typed.
- **Fortify + Spatie** is the canonical Laravel auth/authz combo and avoids reinventing primitives.
- **Wayfinder** removes the "string-typed URL" problem — `dashboard()` instead of `"/dashboard"`.
- **Tailwind v4 + Radix + shadcn-style primitives** gives you a fast, accessible UI baseline without committing to a full design framework.

## Why not Filament?

Filament is excellent, but it's its own ecosystem (PHP-rendered, Livewire-based, Filament-specific components). VeyraKit targets teams that want a React frontend and don't want Filament's gravity in their codebase. The roadmap includes a [Filament-like CRUD generator](/docs/crud-generator) that produces Inertia React pages instead.

Next: [Frontend architecture](/docs/frontend).
