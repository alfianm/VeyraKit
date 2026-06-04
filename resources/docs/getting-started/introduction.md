# Introduction

**VeyraKit** is a Laravel + Inertia React boilerplate built to skip the boring parts of every new admin project. Clone it, rename it, swap the branding, and you have a working back office with authentication, RBAC, settings, media, audit log, system health, and reports already in place.

## Who is this for?

- Solo developers shipping internal tools, SaaS dashboards, or client back offices.
- Teams that want one opinionated starting point instead of bolting Fortify, Spatie, Inertia, and a UI kit together every time.
- Anyone who plans to use this kit as a **generator** — themes and scaffolding are first-class roadmap items.

## What is included out of the box?

- **Auth** — login, register, password reset, email verification, and two-factor (Fortify).
- **RBAC** — roles, permissions, and a central `Access` constant catalog (Spatie Permission).
- **Users** — list, search, paginate, invite, archive, restore, force delete, CSV export.
- **App Settings** — general, branding, localization, mail sender, notifications.
- **Operational pages** — dashboard, activity log, notifications, reports, system health, jobs, login sessions, recycle bin, media library.
- **Frontend** — Inertia React, TypeScript, Tailwind v4, shadcn-style primitives, Wayfinder route helpers.
- **Tests** — Pest feature coverage for the admin paths.

## What is NOT included (yet)

- A visual page builder.
- A CRUD generator like Filament. _(See the [Roadmap](/docs/generator-vision).)_
- Multi-tenancy.
- A marketing landing page beyond the bundled welcome screen.

## Where to go next

- [Installation](/docs/installation) — get it running locally in under 5 minutes.
- [Project Structure](/docs/project-structure) — orient yourself.
- [Roles & Permissions](/docs/authorization) — understand how access is wired.
- [Generator Vision](/docs/generator-vision) — what this kit is becoming.
