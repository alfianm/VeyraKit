import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, BookOpen, Menu, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { dashboard, login } from '@/routes';
import type { SharedAppSettings } from '@/types';

type NavPage = { slug: string; title: string };
type NavSection = { title: string; pages: NavPage[] };
type TocEntry = { level: number; text: string; anchor: string };

type DocsPageProps = {
    navigation: NavSection[];
    page: {
        slug: string;
        title: string;
        section: string;
        html: string;
        toc: TocEntry[];
        prev: NavPage | null;
        next: NavPage | null;
    };
    inAdmin: boolean;
};

function buildHref(slug: string, inAdmin: boolean): string {
    return inAdmin ? `/admin/docs/${slug}` : `/docs/${slug}`;
}

function DocsSidebar({
    navigation,
    currentSlug,
    inAdmin,
    onNavigate,
}: {
    navigation: NavSection[];
    currentSlug: string;
    inAdmin: boolean;
    onNavigate?: () => void;
}) {
    return (
        <nav className="space-y-6 text-sm">
            {navigation.map((section) => (
                <div key={section.title}>
                    <div className="mb-2 px-2 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                        {section.title}
                    </div>
                    <ul className="space-y-0.5">
                        {section.pages.map((page) => {
                            const active = page.slug === currentSlug;

                            return (
                                <li key={page.slug}>
                                    <Link
                                        href={buildHref(page.slug, inAdmin)}
                                        onClick={onNavigate}
                                        className={cn(
                                            'block rounded-md px-2 py-1.5 leading-tight transition-colors',
                                            active
                                                ? 'bg-primary/10 font-medium text-primary'
                                                : 'text-foreground/80 hover:bg-muted hover:text-foreground',
                                        )}
                                    >
                                        {page.title}
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );
}

function DocsToc({ toc }: { toc: TocEntry[] }) {
    const [active, setActive] = useState<string | null>(toc[0]?.anchor ?? null);

    useEffect(() => {
        if (toc.length === 0) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                const visible = entries
                    .filter((e) => e.isIntersecting)
                    .sort(
                        (a, b) =>
                            a.boundingClientRect.top - b.boundingClientRect.top,
                    );

                if (visible[0]) {
                    setActive(visible[0].target.id);
                }
            },
            { rootMargin: '-80px 0px -70% 0px', threshold: 0 },
        );
        toc.forEach((entry) => {
            const el = document.getElementById(entry.anchor);

            if (el) {
                observer.observe(el);
            }
        });

        return () => observer.disconnect();
    }, [toc]);

    if (toc.length === 0) {
        return null;
    }

    return (
        <nav className="text-sm">
            <div className="mb-3 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                On this page
            </div>
            <ul className="space-y-1.5">
                {toc.map((entry) => (
                    <li
                        key={entry.anchor}
                        style={{
                            paddingLeft: entry.level === 3 ? '0.75rem' : '0',
                        }}
                    >
                        <a
                            href={`#${entry.anchor}`}
                            className={cn(
                                'block leading-tight transition-colors',
                                active === entry.anchor
                                    ? 'font-medium text-primary'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {entry.text}
                        </a>
                    </li>
                ))}
            </ul>
        </nav>
    );
}

function PageJumpSelect({
    navigation,
    currentSlug,
    inAdmin,
}: {
    navigation: NavSection[];
    currentSlug: string;
    inAdmin: boolean;
}) {
    return (
        <select
            value={currentSlug}
            onChange={(event) =>
                router.visit(buildHref(event.target.value, inAdmin))
            }
            className="h-9 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground shadow-sm focus:border-primary focus:outline-none"
        >
            {navigation.map((section) => (
                <optgroup key={section.title} label={section.title}>
                    {section.pages.map((page) => (
                        <option key={page.slug} value={page.slug}>
                            {page.title}
                        </option>
                    ))}
                </optgroup>
            ))}
        </select>
    );
}

function DocsContent({
    page,
    inAdmin,
}: {
    page: DocsPageProps['page'];
    inAdmin: boolean;
}) {
    return (
        <div className="min-w-0">
            <div className="mb-2 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                {page.section}
            </div>
            <h1 className="mb-8 text-4xl font-semibold tracking-tight">
                {page.title}
            </h1>
            <article
                className="docs-prose max-w-none"
                dangerouslySetInnerHTML={{ __html: page.html }}
            />

            <div className="mt-12 grid gap-3 border-t pt-6 sm:grid-cols-2">
                <div>
                    {page.prev && (
                        <Link
                            href={buildHref(page.prev.slug, inAdmin)}
                            className="group flex flex-col rounded-lg border border-border px-4 py-3 hover:border-primary/60"
                        >
                            <span className="flex items-center gap-2 text-xs text-muted-foreground">
                                <ArrowLeft className="size-3" /> Previous
                            </span>
                            <span className="mt-0.5 text-sm font-medium text-foreground group-hover:text-primary">
                                {page.prev.title}
                            </span>
                        </Link>
                    )}
                </div>
                <div className="sm:text-right">
                    {page.next && (
                        <Link
                            href={buildHref(page.next.slug, inAdmin)}
                            className="group flex flex-col rounded-lg border border-border px-4 py-3 hover:border-primary/60 sm:items-end"
                        >
                            <span className="flex items-center gap-2 text-xs text-muted-foreground">
                                Next <ArrowRight className="size-3" />
                            </span>
                            <span className="mt-0.5 text-sm font-medium text-foreground group-hover:text-primary">
                                {page.next.title}
                            </span>
                        </Link>
                    )}
                </div>
            </div>
        </div>
    );
}

function PublicDocsLayout({
    children,
    navigation,
    currentSlug,
    pageTitle,
}: {
    children: React.ReactNode;
    navigation: NavSection[];
    currentSlug: string;
    pageTitle: string;
}) {
    const { auth, appSettings, name } = usePage().props as {
        auth: { user?: unknown };
        appSettings?: SharedAppSettings;
        name: string;
    };
    const [open, setOpen] = useState(false);
    const shortName = appSettings?.branding.app_short_name || 'AT';

    return (
        <>
            <Head title={`${pageTitle} · Docs`} />

            <header className="sticky top-0 z-30 border-b border-border bg-background/80 backdrop-blur">
                <div className="max-w-8xl mx-auto flex w-full items-center justify-between gap-4 px-6 py-3 sm:px-8 lg:px-12">
                    <Link href="/" className="flex items-center gap-3">
                        <span className="grid size-9 place-items-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
                            {shortName}
                        </span>
                        <span className="leading-tight">
                            <span className="block text-sm font-semibold tracking-tight">
                                {name}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                Documentation
                            </span>
                        </span>
                    </Link>
                    <div className="flex items-center gap-2">
                        <Link
                            href={auth.user ? dashboard() : login()}
                            className="hidden rounded-md px-3 py-2 text-sm font-medium hover:bg-secondary sm:inline-flex"
                        >
                            {auth.user ? 'Dashboard' : 'Log in'}
                        </Link>
                        <button
                            type="button"
                            className="inline-flex items-center justify-center rounded-md border border-border p-2 lg:hidden"
                            onClick={() => setOpen(true)}
                            aria-label="Open navigation"
                        >
                            <Menu className="size-4" />
                        </button>
                    </div>
                </div>
            </header>

            <div className="max-w-8xl mx-auto w-full px-6 pb-20 sm:px-8 lg:px-12">
                <div className="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
                    <aside className="hidden lg:block">
                        <div className="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto pr-2">
                            <DocsSidebar
                                navigation={navigation}
                                currentSlug={currentSlug}
                                inAdmin={false}
                            />
                        </div>
                    </aside>

                    <main className="min-w-0 pt-8">{children}</main>
                </div>
            </div>

            {open && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div
                        className="absolute inset-0 bg-foreground/40 backdrop-blur-sm"
                        onClick={() => setOpen(false)}
                    />
                    <aside className="absolute top-0 left-0 h-full w-80 max-w-[85%] overflow-y-auto bg-background p-6 shadow-xl">
                        <div className="mb-6 flex items-center justify-between">
                            <span className="flex items-center gap-2 text-sm font-semibold">
                                <BookOpen className="size-4 text-primary" />
                                Documentation
                            </span>
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                aria-label="Close navigation"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <DocsSidebar
                            navigation={navigation}
                            currentSlug={currentSlug}
                            inAdmin={false}
                            onNavigate={() => setOpen(false)}
                        />
                    </aside>
                </div>
            )}
        </>
    );
}

export default function DocsShow({ navigation, page, inAdmin }: DocsPageProps) {
    if (inAdmin) {
        return (
            <AppLayout
                breadcrumbs={[
                    { title: 'Documentation', href: '/admin/docs' },
                    { title: page.title, href: `/admin/docs/${page.slug}` },
                ]}
            >
                <Head title={`${page.title} · Docs`} />
                <div className="w-full px-6 pt-6 pb-16">
                    <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2 text-sm text-muted-foreground">
                            <BookOpen className="size-4 text-primary" />
                            <span>Browse the documentation</span>
                        </div>
                        <PageJumpSelect
                            navigation={navigation}
                            currentSlug={page.slug}
                            inAdmin
                        />
                    </div>

                    <div className="grid gap-10 xl:grid-cols-[minmax(0,1fr)_14rem]">
                        <DocsContent page={page} inAdmin />
                        <aside className="hidden xl:block">
                            <div className="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto pl-2">
                                <DocsToc toc={page.toc} />
                            </div>
                        </aside>
                    </div>
                </div>
            </AppLayout>
        );
    }

    return (
        <PublicDocsLayout
            navigation={navigation}
            currentSlug={page.slug}
            pageTitle={page.title}
        >
            <div className="grid gap-10 xl:grid-cols-[minmax(0,1fr)_12rem]">
                <DocsContent page={page} inAdmin={false} />
                <aside className="hidden xl:block">
                    <div className="sticky top-20 max-h-[calc(100vh-6rem)] overflow-y-auto pl-2">
                        <DocsToc toc={page.toc} />
                    </div>
                </aside>
            </div>
        </PublicDocsLayout>
    );
}
