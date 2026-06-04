import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    CheckCircle2,
    LayoutDashboard,
    Shield,
} from 'lucide-react';
import { dashboard, login, register } from '@/routes';
import type { SharedAppSettings } from '@/types';

const featureList = [
    'Laravel 13 + Inertia React + TypeScript',
    'Authentication, settings, and dark mode ready',
    'Neutral professional admin style for any website',
];

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth, appSettings, name } = usePage().props as {
        auth: { user?: unknown };
        appSettings?: SharedAppSettings;
        name: string;
    };
    const shortName = appSettings?.branding.app_short_name || 'AT';
    const tagline =
        appSettings?.general.app_tagline ||
        'Professional Laravel Inertia React admin starter';

    return (
        <>
            <Head title={`${name} Starter`}>
                <meta name="description" content={tagline} />
            </Head>

            <main className="marketing-shell min-h-screen text-foreground">
                <section className="mx-auto flex w-full max-w-7xl flex-col px-6 py-6 sm:px-8 lg:px-12">
                    <header className="flex items-center justify-between gap-6">
                        <Link
                            href="/"
                            className="flex items-center gap-3 rounded-lg border border-border bg-card px-3 py-2 shadow-sm"
                        >
                            <span className="grid size-10 place-items-center rounded-lg bg-primary text-sm font-bold text-primary-foreground">
                                {shortName}
                            </span>
                            <span className="leading-tight">
                                <span className="block text-base font-semibold tracking-tight">
                                    {name}
                                </span>
                                <span className="text-xs text-muted-foreground">
                                    {tagline}
                                </span>
                            </span>
                        </Link>

                        <nav className="flex items-center gap-2 text-sm font-semibold">
                            <Link
                                href="/docs"
                                className="hidden rounded-lg px-4 py-2.5 text-foreground hover:bg-secondary sm:inline-flex"
                            >
                                Documentation
                            </Link>
                            {auth.user ? (
                                <Link
                                    href={dashboard()}
                                    className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-primary-foreground shadow-sm"
                                >
                                    Dashboard
                                    <ArrowRight className="size-4" />
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={login()}
                                        className="rounded-lg px-4 py-2.5 text-foreground hover:bg-secondary"
                                    >
                                        Log in
                                    </Link>
                                    {canRegister && (
                                        <Link
                                            href={register()}
                                            className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-primary-foreground shadow-sm"
                                        >
                                            Get started
                                            <ArrowRight className="size-4" />
                                        </Link>
                                    )}
                                </>
                            )}
                        </nav>
                    </header>

                    <div className="grid flex-1 items-center gap-10 py-16 lg:grid-cols-[1.05fr_0.95fr]">
                        <section className="max-w-3xl">
                            <p className="text-sm font-semibold text-primary">
                                Professional and reusable
                            </p>
                            <h1 className="mt-4 text-5xl leading-tight font-semibold tracking-tight sm:text-6xl">
                                Laravel boilerplate admin yang lebih clean untuk
                                project apa saja.
                            </h1>
                            <p className="mt-6 max-w-2xl text-lg leading-8 text-muted-foreground">
                                Desain dibuat netral dan modern agar mudah
                                dipakai untuk website company profile,
                                ecommerce, SaaS, portal internal, maupun sistem
                                custom lainnya.
                            </p>

                            <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                {auth.user ? (
                                    <Link
                                        href={dashboard()}
                                        className="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground shadow-sm"
                                    >
                                        Open dashboard
                                        <ArrowRight className="size-4" />
                                    </Link>
                                ) : (
                                    <>
                                        {canRegister && (
                                            <Link
                                                href={register()}
                                                className="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground shadow-sm"
                                            >
                                                Create account
                                                <ArrowRight className="size-4" />
                                            </Link>
                                        )}
                                        <Link
                                            href={login()}
                                            className="inline-flex items-center justify-center rounded-lg border border-border bg-card px-6 py-3 text-sm font-semibold text-foreground"
                                        >
                                            View login flow
                                        </Link>
                                    </>
                                )}
                            </div>
                        </section>

                        <section className="admin-card rounded-2xl p-6 sm:p-8">
                            <div className="flex items-center justify-between gap-3">
                                <h2 className="text-xl font-semibold tracking-tight">
                                    Starter highlights
                                </h2>
                                <LayoutDashboard className="size-5 text-primary" />
                            </div>

                            <div className="mt-6 space-y-4">
                                {featureList.map((feature) => (
                                    <div
                                        key={feature}
                                        className="flex items-start gap-3 text-sm text-muted-foreground"
                                    >
                                        <CheckCircle2 className="mt-0.5 size-4 text-primary" />
                                        <span>{feature}</span>
                                    </div>
                                ))}
                            </div>

                            <div className="admin-panel mt-8 rounded-lg p-4">
                                <div className="mb-2 flex items-center gap-2 text-sm font-semibold">
                                    <Shield className="size-4 text-primary" />
                                    Production-ready foundation
                                </div>
                                <p className="text-sm leading-6 text-muted-foreground">
                                    Gunakan sebagai base UI admin, lalu tinggal
                                    sesuaikan brand, role, dan data bisnis
                                    sesuai kebutuhan project.
                                </p>
                            </div>
                        </section>
                    </div>
                </section>
            </main>
        </>
    );
}
