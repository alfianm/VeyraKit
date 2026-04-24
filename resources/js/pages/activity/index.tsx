import { Form, Head, Link } from '@inertiajs/react';
import {
    Clock3,
    Search,
    ShieldCheck,
    UserRoundCheck,
    Workflow,
} from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminPagination } from '@/components/admin/pagination';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatRelativeTime, headline } from '@/lib/utils';
import type { ActivityStats, PaginatedActivities } from '@/types';

type Props = {
    activities: PaginatedActivities;
    stats: ActivityStats;
    categories: string[];
    filters: {
        search: string;
        category: string;
    };
};

export default function ActivityIndex({
    activities,
    stats,
    categories,
    filters,
}: Props) {
    return (
        <>
            <Head title="Activity Log" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Audit trail"
                    title="Activity Log"
                    description="Review important administrative actions across users, roles, permissions, media uploads, and app configuration."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Total events"
                        value={stats.total}
                        icon={Workflow}
                    />
                    <AdminStatCard
                        label="Logged today"
                        value={stats.today}
                        icon={Clock3}
                    />
                    <AdminStatCard
                        label="Last 7 days"
                        value={stats.last_7_days}
                        icon={ShieldCheck}
                    />
                    <AdminStatCard
                        label="Active actors"
                        value={stats.actors}
                        icon={UserRoundCheck}
                    />
                </section>

                <section className="admin-card rounded-2xl p-6">
                    <Form
                        action="/activity"
                        method="get"
                        className="flex flex-col gap-3 lg:flex-row"
                    >
                        {({ processing }) => (
                            <>
                                <div className="relative flex-1">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        name="search"
                                        defaultValue={filters.search}
                                        placeholder="Search by description, subject, or actor"
                                        className="pl-9"
                                    />
                                </div>
                                <select
                                    name="category"
                                    defaultValue={filters.category}
                                    className="h-10 rounded-xl border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 lg:w-56"
                                >
                                    <option value="">All categories</option>
                                    {categories.map((category) => (
                                        <option key={category} value={category}>
                                            {headline(category)}
                                        </option>
                                    ))}
                                </select>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    variant="secondary"
                                >
                                    Filter
                                </Button>
                                {(filters.search || filters.category) && (
                                    <Button asChild variant="ghost">
                                        <Link href="/activity">Reset</Link>
                                    </Button>
                                )}
                            </>
                        )}
                    </Form>

                    <div className="mt-6">
                        <AdminDataTable
                            columns={[
                                { label: 'Activity' },
                                { label: 'Category' },
                                { label: 'Actor' },
                                { label: 'Logged' },
                            ]}
                            isEmpty={activities.data.length === 0}
                            emptyMessage="No activity found for the current filter."
                        >
                            {activities.data.map((activity) => (
                                <tr key={activity.id} className="align-top">
                                    <td className="px-5 py-4">
                                        <p className="font-medium">
                                            {activity.description}
                                        </p>
                                        {activity.subject_label && (
                                            <p className="mt-1 text-sm text-muted-foreground">
                                                Subject:{' '}
                                                {activity.subject_label}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-5 py-4">
                                        <div className="flex flex-wrap gap-2">
                                            <Badge variant="secondary">
                                                {headline(activity.category)}
                                            </Badge>
                                            <Badge variant="outline">
                                                {headline(activity.event)}
                                            </Badge>
                                        </div>
                                    </td>
                                    <td className="px-5 py-4">
                                        {activity.actor ? (
                                            <div>
                                                <p className="font-medium">
                                                    {activity.actor.name}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {activity.actor.email}
                                                </p>
                                            </div>
                                        ) : (
                                            <span className="text-sm text-muted-foreground">
                                                System
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-5 py-4 text-sm text-muted-foreground">
                                        {activity.created_at
                                            ? formatRelativeTime(
                                                  activity.created_at,
                                              )
                                            : '-'}
                                    </td>
                                </tr>
                            ))}
                        </AdminDataTable>

                        {activities.last_page > 1 && (
                            <AdminPagination
                                from={activities.from}
                                to={activities.to}
                                total={activities.total}
                                label="events"
                                links={activities.links}
                            />
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}

ActivityIndex.layout = {
    breadcrumbs: [
        {
            title: 'Activity',
            href: '/activity',
        },
    ],
};
