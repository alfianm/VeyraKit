import { Form, Head } from '@inertiajs/react';
import {
    AlertTriangle,
    DatabaseZap,
    RotateCcw,
    Trash2,
    Workflow,
} from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminPagination } from '@/components/admin/pagination';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/utils';
import type { FailedJobs, JobStats, PendingJob } from '@/types';

type Props = {
    pendingJobs: PendingJob[];
    failedJobs: FailedJobs | null;
    stats: JobStats;
};

export default function JobsIndex({ pendingJobs, failedJobs, stats }: Props) {
    return (
        <>
            <Head title="Jobs" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Background work"
                    title="Jobs"
                    description="Inspect pending and failed background work for the internal system."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Pending"
                        value={stats.pending}
                        icon={Workflow}
                    />
                    <AdminStatCard
                        label="Failed"
                        value={stats.failed}
                        icon={AlertTriangle}
                    />
                    <AdminStatCard
                        label="Batches"
                        value={stats.batches}
                        icon={DatabaseZap}
                    />
                    <AdminStatCard
                        label="Connection"
                        value={stats.connection}
                        icon={Workflow}
                    />
                </section>

                <section className="grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
                    <article className="admin-card rounded-2xl p-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Pending jobs
                        </h2>
                        <div className="mt-5 space-y-3">
                            {pendingJobs.length === 0 ? (
                                <div className="admin-panel rounded-lg p-5 text-sm text-muted-foreground">
                                    No pending jobs.
                                </div>
                            ) : (
                                pendingJobs.map((job) => (
                                    <div
                                        key={job.id}
                                        className="admin-panel rounded-lg p-4"
                                    >
                                        <div className="flex items-center justify-between gap-4">
                                            <div>
                                                <p className="text-sm font-medium">
                                                    #{job.id} · {job.queue}
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    Attempts: {job.attempts}
                                                </p>
                                            </div>
                                            <Badge variant="secondary">
                                                Queued
                                            </Badge>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </article>

                    <article className="admin-card rounded-2xl p-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Failed jobs
                        </h2>
                        <div className="mt-5">
                            <AdminDataTable
                                columns={[
                                    { label: 'Job' },
                                    { label: 'Queue' },
                                    { label: 'Failed' },
                                    {
                                        label: 'Actions',
                                        className: 'text-right',
                                    },
                                ]}
                                isEmpty={
                                    !failedJobs || failedJobs.data.length === 0
                                }
                                emptyMessage="No failed jobs."
                            >
                                {failedJobs?.data.map((job) => (
                                    <tr key={job.uuid} className="align-top">
                                        <td className="px-5 py-4">
                                            <p className="font-medium">
                                                {job.uuid}
                                            </p>
                                            <p className="mt-1 line-clamp-3 text-sm text-muted-foreground">
                                                {job.exception}
                                            </p>
                                        </td>
                                        <td className="px-5 py-4">
                                            <Badge variant="secondary">
                                                {job.queue}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-muted-foreground">
                                            {formatDate(job.failed_at)}
                                        </td>
                                        <td className="px-5 py-4">
                                            <div className="flex justify-end gap-2">
                                                <Form
                                                    action={`/system/jobs/failed/${job.uuid}/retry`}
                                                    method="post"
                                                >
                                                    {({ processing }) => (
                                                        <Button
                                                            type="submit"
                                                            size="sm"
                                                            variant="outline"
                                                            disabled={
                                                                processing
                                                            }
                                                        >
                                                            <RotateCcw className="size-4" />
                                                            Retry
                                                        </Button>
                                                    )}
                                                </Form>
                                                <Form
                                                    action={`/system/jobs/failed/${job.uuid}`}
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
                                                            Delete
                                                        </Button>
                                                    )}
                                                </Form>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </AdminDataTable>

                            {failedJobs && failedJobs.last_page > 1 && (
                                <AdminPagination
                                    from={failedJobs.from}
                                    to={failedJobs.to}
                                    total={failedJobs.total}
                                    label="failed jobs"
                                    links={failedJobs.links}
                                />
                            )}
                        </div>
                    </article>
                </section>
            </div>
        </>
    );
}

JobsIndex.layout = {
    breadcrumbs: [{ title: 'Jobs', href: '/system/jobs' }],
};
