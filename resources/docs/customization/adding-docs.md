# Adding Docs Pages

This very documentation site is generated from markdown files in `resources/docs/`. Adding a page is two steps.

## 1. Create the markdown file

Pick the right subdirectory (or create a new one) under `resources/docs/`:

```
resources/docs/
├── getting-started/
├── architecture/
├── access/
├── modules/
├── customization/        ← e.g. add new how-to pages here
├── ops/
└── roadmap/
```

Write your content. Markdown supported:

- Standard CommonMark (headings, lists, links, images, blockquotes).
- Fenced code blocks with language hints (` ```php`, ` ```tsx`, ` ```bash`).
- Tables (GFM).
- Auto-linked headings — every `## Heading` becomes an anchor in the table of contents on the right.

Cross-link other docs pages with `/docs/{slug}`:

```markdown
See [the roadmap](/docs/generator-vision) for what's planned.
```

## 2. Register it in the manifest

Open `resources/docs/_manifest.php` and add an entry to the right section:

```php
[
    'title' => 'Customization',
    'pages' => [
        // ...
        ['slug' => 'my-new-page', 'title' => 'My New Page', 'file' => 'customization/my-new-page.md'],
    ],
],
```

- `slug` — what appears in the URL (`/docs/my-new-page`). Must be unique across the whole manifest.
- `title` — what appears in the sidebar.
- `file` — path relative to `resources/docs/`.

No code change, no migration. Refresh the page and the new entry appears in the sidebar.

## Section ordering

Sections render in the order they appear in `_manifest.php`. Move them up or down to reorder.

## Why a manifest instead of auto-discovery?

So you can control sidebar order, group pages into sections, and use slugs that don't have to match file paths. Auto-discovery would have been less code but more rigid.

## Code highlighting

Today the kit renders fenced code as plain `<pre><code>` with the language as a CSS class hint. If you want real syntax highlighting:

1. `npm install shiki` (or `highlight.js`).
2. Highlight server-side in the `DocsController` (cache the result).
3. Or hydrate client-side on the docs page mount.

The roadmap calls for server-side Shiki rendering with a build-time cache.

Next: [Testing with Pest](/docs/testing).
