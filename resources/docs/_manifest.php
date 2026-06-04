<?php

/**
 * Documentation manifest.
 *
 * Each section groups one or more pages. The `slug` is what appears in the URL
 * (/docs/{slug}), and the `file` is the markdown file relative to resources/docs.
 *
 * Add new pages by appending to a section's `pages` array. To add a brand-new
 * section, append a new entry to the top-level array.
 */

return [
    [
        'title' => 'Getting Started',
        'pages' => [
            ['slug' => 'introduction', 'title' => 'Introduction', 'file' => 'getting-started/introduction.md'],
            ['slug' => 'installation', 'title' => 'Installation', 'file' => 'getting-started/installation.md'],
            ['slug' => 'project-structure', 'title' => 'Project Structure', 'file' => 'getting-started/project-structure.md'],
            ['slug' => 'configuration', 'title' => 'Configuration', 'file' => 'getting-started/configuration.md'],
        ],
    ],
    [
        'title' => 'Architecture',
        'pages' => [
            ['slug' => 'stack', 'title' => 'Stack Overview', 'file' => 'architecture/stack.md'],
            ['slug' => 'frontend', 'title' => 'Frontend (Inertia + React)', 'file' => 'architecture/frontend.md'],
            ['slug' => 'backend', 'title' => 'Backend (Laravel 13)', 'file' => 'architecture/backend.md'],
            ['slug' => 'theming', 'title' => 'Theming & Branding', 'file' => 'architecture/theming.md'],
        ],
    ],
    [
        'title' => 'Authentication & Access',
        'pages' => [
            ['slug' => 'authentication', 'title' => 'Authentication (Fortify)', 'file' => 'access/authentication.md'],
            ['slug' => 'two-factor', 'title' => 'Two-Factor Auth', 'file' => 'access/two-factor.md'],
            ['slug' => 'authorization', 'title' => 'Roles & Permissions', 'file' => 'access/authorization.md'],
        ],
    ],
    [
        'title' => 'Modules',
        'pages' => [
            ['slug' => 'dashboard', 'title' => 'Dashboard', 'file' => 'modules/dashboard.md'],
            ['slug' => 'users', 'title' => 'User Management', 'file' => 'modules/users.md'],
            ['slug' => 'app-settings', 'title' => 'App Settings', 'file' => 'modules/app-settings.md'],
            ['slug' => 'media', 'title' => 'Media Manager', 'file' => 'modules/media.md'],
            ['slug' => 'activity-log', 'title' => 'Activity Log', 'file' => 'modules/activity-log.md'],
            ['slug' => 'notifications', 'title' => 'Internal Notifications', 'file' => 'modules/notifications.md'],
            ['slug' => 'reports', 'title' => 'Reports', 'file' => 'modules/reports.md'],
            ['slug' => 'system-health', 'title' => 'System Health & Jobs', 'file' => 'modules/system-health.md'],
            ['slug' => 'recycle-bin', 'title' => 'Recycle Bin', 'file' => 'modules/recycle-bin.md'],
            ['slug' => 'sessions', 'title' => 'Login Sessions', 'file' => 'modules/sessions.md'],
        ],
    ],
    [
        'title' => 'Customization',
        'pages' => [
            ['slug' => 'rename-rebrand', 'title' => 'Rename & Rebrand', 'file' => 'customization/rename-rebrand.md'],
            ['slug' => 'adding-a-module', 'title' => 'Adding a Module', 'file' => 'customization/adding-a-module.md'],
            ['slug' => 'adding-permissions', 'title' => 'Adding Permissions', 'file' => 'customization/adding-permissions.md'],
            ['slug' => 'adding-docs', 'title' => 'Adding Docs Pages', 'file' => 'customization/adding-docs.md'],
        ],
    ],
    [
        'title' => 'Testing & Deployment',
        'pages' => [
            ['slug' => 'testing', 'title' => 'Testing with Pest', 'file' => 'ops/testing.md'],
            ['slug' => 'deployment', 'title' => 'Deployment', 'file' => 'ops/deployment.md'],
            ['slug' => 'troubleshooting', 'title' => 'Troubleshooting', 'file' => 'ops/troubleshooting.md'],
        ],
    ],
    [
        'title' => 'Roadmap',
        'pages' => [
            ['slug' => 'generator-vision', 'title' => 'Generator Vision', 'file' => 'roadmap/generator-vision.md'],
            ['slug' => 'crud-generator', 'title' => 'CRUD Generator Plan', 'file' => 'roadmap/crud-generator.md'],
            ['slug' => 'theme-switcher', 'title' => 'Theme Switcher Plan', 'file' => 'roadmap/theme-switcher.md'],
        ],
    ],
];
