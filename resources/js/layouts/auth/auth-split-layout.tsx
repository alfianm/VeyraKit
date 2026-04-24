import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, ShieldCheck } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

const authSignals = [
    'Secure authentication with Laravel Fortify',
    'Dark mode and system mode support',
    'Ready to scale for any project domain',
];

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <main className="marketing-shell grid min-h-svh lg:grid-cols-[1.05fr_0.95fr]">
            <aside className="hidden border-r border-border/70 px-10 py-12 lg:flex lg:flex-col lg:justify-between">
                <Link
                    href={home()}
                    className="inline-flex w-fit items-center gap-3 rounded-lg border border-border bg-card px-3 py-2 text-sm font-semibold shadow-sm"
                >
                    <span className="grid size-10 place-items-center rounded-lg bg-primary text-primary-foreground">
                        <AppLogoIcon className="size-6" />
                    </span>
                    <span>{name}</span>
                </Link>

                <section className="max-w-xl">
                    <p className="text-sm font-semibold text-primary">
                        Professional admin template
                    </p>
                    <h1 className="mt-3 text-5xl leading-tight font-semibold tracking-tight">
                        Clean authentication flow for production apps.
                    </h1>
                    <p className="mt-5 text-base leading-7 text-muted-foreground">
                        Minimal, focused, and reusable layout that fits company
                        websites, ecommerce, SaaS platforms, and internal
                        portals.
                    </p>

                    <div className="mt-8 space-y-3">
                        {authSignals.map((signal) => (
                            <div
                                key={signal}
                                className="flex items-center gap-3 text-sm text-muted-foreground"
                            >
                                <CheckCircle2 className="size-4 text-primary" />
                                {signal}
                            </div>
                        ))}
                    </div>
                </section>

                <div className="admin-panel rounded-xl p-4 text-sm text-muted-foreground">
                    <div className="mb-2 flex items-center gap-2 text-foreground">
                        <ShieldCheck className="size-4 text-primary" />
                        Security first
                    </div>
                    Use this page as your base auth shell and customize branding
                    without changing core flow.
                </div>
            </aside>

            <section className="flex min-h-svh items-center justify-center px-6 py-10 sm:px-10">
                <div className="w-full max-w-md">
                    <Link
                        href={home()}
                        className="mb-8 inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition hover:text-foreground lg:hidden"
                    >
                        <ArrowLeft className="size-4" />
                        Back to home
                    </Link>

                    <div className="admin-card rounded-xl p-6 sm:p-8">
                        <div className="mb-8">
                            <p className="text-xs font-semibold tracking-[0.12em] text-primary uppercase">
                                Account access
                            </p>
                            <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                                {title}
                            </h1>
                            <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                {description}
                            </p>
                        </div>

                        {children}
                    </div>
                </div>
            </section>
        </main>
    );
}
