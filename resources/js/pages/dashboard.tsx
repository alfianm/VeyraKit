import { Head, Link, usePage } from '@inertiajs/react';
import {
    Activity,
    Bell,
    FolderKanban,
    KeyRound,
    LayoutPanelTop,
    TriangleAlert,
    Users,
    Workflow,
} from 'lucide-react';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Button } from '@/components/ui/button';
import { formatRelativeTime, headline } from '@/lib/utils';
import { dashboard } from '@/routes';
import type {
    DashboardActivity,
    DashboardQuickAction,
    DashboardStats,
    DashboardStatus,
} from '@/types';

type Props = {
    stats: DashboardStats;
    quickActions: DashboardQuickAction[];
    recentActivity: DashboardActivity[];
    systemStatus: DashboardStatus[];
};

export default function Dashboard({
    stats,
    quickActions,
    recentActivity,
    systemStatus,
}: Props) {
    const { auth } = usePage().props;
    const summaryCards: Array<{
        title: string;
        value: number | null;
        detail: string;
        icon: typeof Users;
    }> = [
        {
            title: 'Users',
            value: stats.users,
            detail: 'Total accounts available inside the admin workspace.',
            icon: Users,
        },
        {
            title: 'Roles',
            value: stats.roles,
            detail: 'Permission bundles available to structure access.',
            icon: KeyRound,
        },
        {
            title: 'Media assets',
            value: stats.media_assets,
            detail: 'Reusable uploads for branding, content, and attachments.',
            icon: FolderKanban,
        },
        {
            title: 'Activity (7 days)',
            value: stats.activity_last_7_days,
            detail: 'Operational changes recorded during the last week.',
            icon: Activity,
        },
        {
            title: 'Permissions',
            value: stats.permissions,
            detail: 'Core and custom permission rules defined for this project.',
            icon: Workflow,
        },
        {
            title: 'Failed jobs',
            value: stats.failed_jobs,
            detail: 'Background jobs that need operational review.',
            icon: TriangleAlert,
        },
        {
            title: 'Unread notifications',
            value: stats.unread_notifications,
            detail: 'Internal notifications waiting for review.',
            icon: Bell,
        },
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Operations overview"
                    title={`Welcome back, ${auth.user.name}`}
                    description="This dashboard is now wired to real admin modules so the starter feels useful on day one for internal systems, SaaS back offices, client portals, and operational tools."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {summaryCards.map(
                        ({ title, value, detail, icon }) =>
                            value !== null && (
                                <AdminStatCard
                                    key={title}
                                    label={title}
                                    value={value}
                                    detail={detail}
                                    icon={icon}
                                />
                            ),
                    )}
                </section>

                <section className="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
                    <article className="admin-card rounded-xl p-6">
                        <div className="mb-5 flex items-center justify-between">
                            <h2 className="text-lg font-semibold tracking-tight">
                                Recent activity
                            </h2>
                            <LayoutPanelTop className="size-4 text-muted-foreground" />
                        </div>

                        {recentActivity.length === 0 ? (
                            <div className="admin-panel rounded-lg p-6 text-sm text-muted-foreground">
                                No recent activity is available yet. Once users,
                                roles, settings, or media assets are changed,
                                the audit trail will start filling this panel.
                            </div>
                        ) : (
                            <div className="space-y-3">
                                {recentActivity.map((item) => (
                                    <div
                                        key={item.id}
                                        className="admin-panel rounded-lg p-4"
                                    >
                                        <div className="flex items-start justify-between gap-4">
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {item.description}
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {headline(item.category)} ·{' '}
                                                    {item.actor}
                                                    {item.subject_label
                                                        ? ` · ${item.subject_label}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <span className="text-xs text-muted-foreground">
                                                {item.created_at
                                                    ? formatRelativeTime(
                                                          item.created_at,
                                                      )
                                                    : '-'}
                                            </span>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </article>

                    <div className="space-y-6">
                        <article className="admin-card rounded-xl p-6">
                            <h2 className="text-lg font-semibold tracking-tight">
                                Quick actions
                            </h2>
                            <div className="mt-5 space-y-3">
                                {quickActions.length === 0 ? (
                                    <div className="admin-panel rounded-lg p-4 text-sm text-muted-foreground">
                                        No admin shortcuts are assigned to your
                                        current access level.
                                    </div>
                                ) : (
                                    quickActions.map((action) => (
                                        <div
                                            key={action.href}
                                            className="admin-panel flex items-start justify-between gap-4 rounded-lg p-4"
                                        >
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {action.title}
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {action.description}
                                                </p>
                                            </div>
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link href={action.href}>
                                                    Open
                                                </Link>
                                            </Button>
                                        </div>
                                    ))
                                )}
                            </div>
                        </article>

                        <article className="admin-card rounded-xl p-6">
                            <h2 className="text-lg font-semibold tracking-tight">
                                System status
                            </h2>
                            <div className="mt-5 space-y-3">
                                {systemStatus.map((item) => (
                                    <div
                                        key={item.label}
                                        className="admin-panel rounded-lg p-4"
                                    >
                                        <p className="text-sm font-medium">
                                            {item.label}
                                        </p>
                                        <p className="mt-1 text-sm text-primary">
                                            {item.value}
                                        </p>
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {item.description}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </article>
                    </div>
                </section>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
