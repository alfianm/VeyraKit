import { Head, Link } from '@inertiajs/react';
import { Activity, Download, FileText, LogIn, Users } from 'lucide-react';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/utils';
import type { ReportSeriesPoint, ReportSummary } from '@/types';

type Props = {
    filters: {
        days: number;
    };
    summary: ReportSummary;
    activityByDay: ReportSeriesPoint[];
    loginsByDay: ReportSeriesPoint[];
};

function maxValue(series: ReportSeriesPoint[]) {
    return Math.max(1, ...series.map((item) => item.total));
}

export default function ReportsIndex({
    filters,
    summary,
    activityByDay,
    loginsByDay,
}: Props) {
    const activityMax = maxValue(activityByDay);
    const loginMax = maxValue(loginsByDay);

    return (
        <>
            <Head title="Reports" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Operational reports"
                    title="Reports"
                    description="Review usage and operations summaries for the internal admin system."
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <Link href="/reports/export/users">
                                    <Download className="size-4" />
                                    Users CSV
                                </Link>
                            </Button>
                            <Button asChild variant="outline">
                                <Link href="/reports/export/activity">
                                    <Download className="size-4" />
                                    Activity CSV
                                </Link>
                            </Button>
                            <Button asChild variant="outline">
                                <Link href="/reports/export/logins">
                                    <Download className="size-4" />
                                    Logins CSV
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Users"
                        value={summary.users}
                        icon={Users}
                    />
                    <AdminStatCard
                        label="Archived users"
                        value={summary.archived_users}
                        icon={Users}
                    />
                    <AdminStatCard
                        label="Activity events"
                        value={summary.activity_events}
                        icon={Activity}
                    />
                    <AdminStatCard
                        label="Logins"
                        value={summary.logins}
                        icon={LogIn}
                    />
                    <AdminStatCard
                        label="Media assets"
                        value={summary.media_assets}
                        icon={FileText}
                    />
                    <AdminStatCard
                        label="Failed jobs"
                        value={summary.failed_jobs}
                        icon={Activity}
                    />
                    <AdminStatCard
                        label="Unread notifications"
                        value={summary.unread_notifications}
                        icon={FileText}
                    />
                    <AdminStatCard
                        label="Window"
                        value={`${filters.days} days`}
                        icon={Activity}
                    />
                </section>

                <section className="grid gap-6 xl:grid-cols-2">
                    {[
                        {
                            title: 'Activity by day',
                            series: activityByDay,
                            max: activityMax,
                        },
                        {
                            title: 'Logins by day',
                            series: loginsByDay,
                            max: loginMax,
                        },
                    ].map((chart) => (
                        <article
                            key={chart.title}
                            className="admin-card rounded-2xl p-6"
                        >
                            <h2 className="text-lg font-semibold tracking-tight">
                                {chart.title}
                            </h2>
                            <div className="mt-6 space-y-3">
                                {chart.series.map((point) => (
                                    <div
                                        key={`${chart.title}-${point.date}`}
                                        className="grid grid-cols-[6rem_1fr_2rem] items-center gap-3"
                                    >
                                        <span className="text-xs text-muted-foreground">
                                            {formatDate(point.date, {
                                                month: 'short',
                                                day: 'numeric',
                                            })}
                                        </span>
                                        <div className="h-2 overflow-hidden rounded-full bg-secondary">
                                            <div
                                                className="h-full rounded-full bg-primary"
                                                style={{
                                                    width: `${Math.max(4, (point.total / chart.max) * 100)}%`,
                                                }}
                                            />
                                        </div>
                                        <span className="text-right text-xs font-medium">
                                            {point.total}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        </article>
                    ))}
                </section>
            </div>
        </>
    );
}

ReportsIndex.layout = {
    breadcrumbs: [{ title: 'Reports', href: '/reports' }],
};
