<?php

namespace App\Support;

use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Inline\Text;

/**
 * Resolves and renders the markdown documentation under resources/docs/.
 *
 * The manifest at resources/docs/_manifest.php is the source of truth for
 * which pages exist, what slug they use, and the sidebar order. Each page is
 * parsed once per request (no caching yet — add a file-mtime cache once the
 * docs stabilize).
 */
class Docs
{
    /**
     * @return list<array{title: string, pages: list<array{slug: string, title: string, file: string}>}>
     */
    public static function manifest(): array
    {
        $path = resource_path('docs/_manifest.php');

        if (! is_file($path)) {
            return [];
        }

        /** @var list<array{title: string, pages: list<array{slug: string, title: string, file: string}>}> $manifest */
        $manifest = require $path;

        return $manifest;
    }

    /**
     * @return list<array{title: string, pages: list<array{slug: string, title: string}>}>
     */
    public static function navigation(): array
    {
        return array_map(
            static fn (array $section): array => [
                'title' => $section['title'],
                'pages' => array_map(
                    static fn (array $page): array => [
                        'slug' => $page['slug'],
                        'title' => $page['title'],
                    ],
                    $section['pages'],
                ),
            ],
            self::manifest(),
        );
    }

    /**
     * Find a page in the manifest by slug.
     *
     * @return array{slug: string, title: string, file: string, section: string, prev: ?array{slug: string, title: string}, next: ?array{slug: string, title: string}}|null
     */
    public static function findPage(string $slug): ?array
    {
        $flat = [];

        foreach (self::manifest() as $section) {
            foreach ($section['pages'] as $page) {
                $flat[] = $page + ['section' => $section['title']];
            }
        }

        foreach ($flat as $i => $page) {
            if ($page['slug'] === $slug) {
                return [
                    'slug' => $page['slug'],
                    'title' => $page['title'],
                    'file' => $page['file'],
                    'section' => $page['section'],
                    'prev' => isset($flat[$i - 1])
                        ? ['slug' => $flat[$i - 1]['slug'], 'title' => $flat[$i - 1]['title']]
                        : null,
                    'next' => isset($flat[$i + 1])
                        ? ['slug' => $flat[$i + 1]['slug'], 'title' => $flat[$i + 1]['title']]
                        : null,
                ];
            }
        }

        return null;
    }

    public static function defaultSlug(): string
    {
        $manifest = self::manifest();

        return $manifest[0]['pages'][0]['slug'] ?? 'introduction';
    }

    /**
     * Render a markdown file to HTML plus extract the heading table of contents.
     *
     * @return array{html: string, toc: list<array{level: int, text: string, anchor: string}>}
     */
    public static function render(string $relativePath): array
    {
        $abs = resource_path('docs/'.$relativePath);

        if (! is_file($abs)) {
            return ['html' => '', 'toc' => []];
        }

        $markdown = file_get_contents($abs);

        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension);
        $environment->addExtension(new GithubFlavoredMarkdownExtension);

        $converter = new MarkdownConverter($environment);
        $rendered = $converter->convert($markdown);

        $html = $rendered->getContent();
        $html = self::stripFirstH1($html);
        $toc = self::extractToc($markdown);
        $html = self::injectHeadingAnchors($html, $toc);

        return ['html' => $html, 'toc' => $toc];
    }

    /**
     * Drop the leading H1 from rendered HTML.
     *
     * Markdown files keep `# Title` so they render correctly outside this app
     * (e.g. on GitHub), but the docs page already renders the title from the
     * manifest, so showing the H1 again would duplicate it.
     */
    protected static function stripFirstH1(string $html): string
    {
        return preg_replace('/^\s*<h1>.*?<\/h1>\s*/is', '', $html, 1) ?? $html;
    }

    /**
     * Pull the H2/H3 headings out so the docs page can render a right-side TOC.
     *
     * @return list<array{level: int, text: string, anchor: string}>
     */
    protected static function extractToc(string $markdown): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $markdown) ?: [];
        $toc = [];
        $inCode = false;
        $slugCounts = [];

        foreach ($lines as $line) {
            if (str_starts_with(trim($line), '```')) {
                $inCode = ! $inCode;

                continue;
            }

            if ($inCode) {
                continue;
            }

            if (preg_match('/^(#{2,3})\s+(.+?)\s*$/', $line, $m) === 1) {
                $level = strlen($m[1]);
                $text = trim($m[2]);
                $anchor = Str::slug($text);

                if (isset($slugCounts[$anchor])) {
                    $slugCounts[$anchor]++;
                    $anchor .= '-'.$slugCounts[$anchor];
                } else {
                    $slugCounts[$anchor] = 0;
                }

                $toc[] = ['level' => $level, 'text' => $text, 'anchor' => $anchor];
            }
        }

        return $toc;
    }

    /**
     * Inject id="..." into the HTML headings so anchor links work.
     *
     * Walks the rendered HTML in order and pairs each H2/H3 with the next
     * unused entry in $toc.
     */
    protected static function injectHeadingAnchors(string $html, array $toc): string
    {
        $i = 0;

        return preg_replace_callback(
            '/<(h[23])>(.*?)<\/\1>/i',
            function (array $m) use (&$i, $toc): string {
                $tag = $m[1];
                $inner = $m[2];

                if (! isset($toc[$i])) {
                    return $m[0];
                }

                $anchor = $toc[$i]['anchor'];
                $i++;

                return sprintf(
                    '<%1$s id="%2$s"><a class="docs-anchor" href="#%2$s" aria-hidden="true">#</a>%3$s</%1$s>',
                    $tag,
                    htmlspecialchars($anchor, ENT_QUOTES, 'UTF-8'),
                    $inner,
                );
            },
            $html,
        ) ?? $html;
    }
}
