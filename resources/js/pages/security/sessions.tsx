import { Form, Head, Link } from '@inertiajs/react';
import {
    LogIn,
    MonitorSmartphone,
    Search,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminPagination } from '@/components/admin/pagination';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatRelativeTime, headline } from '@/lib/utils';
import type { ActiveSession, LoginEvents, LoginSessionStats } from '@/types';

type Props = {
    events: LoginEvents;
    sessions: ActiveSession[];
    stats: LoginSessionStats;
    filters: {
        search: string;
    };
};

export default function SessionsIndex({
    events,
    sessions,
    stats,
    filters,
}: Props) {
    return (
        <>
            <Head title="Sessions" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Security"
                    title="Sessions"
                    description="Review active browser sessions and login history across the admin system."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Events"
                        value={stats.events}
                        icon={LogIn}
                    />
                    <AdminStatCard
                        label="Logins today"
                        value={stats.logins_today}
                        icon={MonitorSmartphone}
                    />
                    <AdminStatCard
                        label="Active sessions"
                        value={stats.active_sessions}
                        icon={ShieldAlert}
                    />
                    <AdminStatCard
                        label="Unique users"
                        value={stats.unique_users}
                        icon={MonitorSmartphone}
                    />
                </section>

                <section className="grid gap-6 xl:grid-cols-[0.85fr_1.15fr]">
                    <article className="admin-card rounded-2xl p-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Active sessions
                        </h2>
                        <div className="mt-5 space-y-3">
                            {sessions.length === 0 ? (
                                <div className="admin-panel rounded-lg p-5 text-sm text-muted-foreground">
                                    No active database sessions found.
                                </div>
                            ) : (
                                sessions.map((session) => (
                                    <div
                                        key={session.id}
                                        className="admin-panel rounded-lg p-4"
                                    >
                                        <div className="flex items-start justify-between gap-4">
                                            <div className="min-w-0">
                                                <p className="font-medium">
                                                    {session.user.name}
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {session.user.email}
                                                </p>
                                                <p className="mt-2 text-sm text-muted-foreground">
                                                    {session.ip_address ??
                                                        'Unknown IP'}{' '}
                                                    ·{' '}
                                                    {formatRelativeTime(
                                                        session.last_activity,
                                                    )}
                                                </p>
                                            </div>
                                            {session.is_current ? (
                                                <Badge variant="outline">
                                                    Current
                                                </Badge>
                                            ) : (
                                                <Form
                                                    action={`/security/sessions/${session.id}`}
                                                    method="delete"
                                                >
                                                    {({ processing }) => (
                                                        <Button
                                                            type="submit"
                                                            size="sm"
                                                            variant="destructive"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            <Trash2 className="size-4" />
                                                            Revoke
                                                        </Button>
                                                    )}
                                                </Form>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </article>

                    <article className="admin-card rounded-2xl p-6">
                        <Form
                            action="/security/sessions"
                            method="get"
                            className="flex flex-col gap-3 sm:flex-row"
                        >
                            {({ processing }) => (
                                <>
                                    <div className="relative flex-1">
                                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            name="search"
                                            defaultValue={filters.search}
                                            placeholder="Search user or IP address"
                                            className="pl-9"
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        variant="secondary"
                                        disabled={processing}
                                    >
                                        Search
                                    </Button>
                                    {filters.search && (
                                        <Button asChild variant="ghost">
                                            <Link href="/security/sessions">
                                                Reset
                                            </Link>
                                        </Button>
                                    )}
                                </>
                            )}
                        </Form>

                        <div className="mt-6">
                            <AdminDataTable
                                columns={[
                                    { label: 'User' },
                                    { label: 'Event' },
                                    { label: 'IP' },
                                    { label: 'Time' },
                                ]}
                                isEmpty={events.data.length === 0}
                                emptyMessage="No login history found."
                            >
                                {events.data.map((event) => (
                                    <tr key={event.id}>
                                        <td className="px-5 py-4">
                                            <p className="font-medium">
                                                {event.user?.name ??
                                                    'Unknown user'}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {event.user?.email ?? '-'}
                                            </p>
                                        </td>
                                        <td className="px-5 py-4">
                                            <Badge
                                                variant={
                                                    event.event === 'login'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {headline(event.event)}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-muted-foreground">
                                            {event.ip_address ?? '-'}
                                        </td>
                                        <td className="px-5 py-4 text-sm text-muted-foreground">
                                            {event.created_at
                                                ? formatRelativeTime(
                                                      event.created_at,
                                                  )
                                                : '-'}
                                        </td>
                                    </tr>
                                ))}
                            </AdminDataTable>

                            {events.last_page > 1 && (
                                <AdminPagination
                                    from={events.from}
                                    to={events.to}
                                    total={events.total}
                                    label="events"
                                    links={events.links}
                                />
                            )}
                        </div>
                    </article>
                </section>
            </div>
        </>
    );
}

SessionsIndex.layout = {
    breadcrumbs: [{ title: 'Sessions', href: '/security/sessions' }],
};
