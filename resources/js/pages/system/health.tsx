import { Head } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    CircleDashed,
    XCircle,
} from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { headline } from '@/lib/utils';
import type { HealthCheck, HealthEnvironment } from '@/types';

type Props = {
    checks: HealthCheck[];
    environment: HealthEnvironment;
};

const statusIcon = {
    healthy: CheckCircle2,
    warning: AlertTriangle,
    critical: XCircle,
    info: CircleDashed,
};

export default function SystemHealth({ checks, environment }: Props) {
    const statusCounts = checks.reduce<Record<string, number>>(
        (acc, check) => ({
            ...acc,
            [check.status]: (acc[check.status] ?? 0) + 1,
        }),
        {},
    );

    return (
        <>
            <Head title="System Health" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Operations"
                    title="System Health"
                    description="Review infrastructure readiness for the internal admin application."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Healthy"
                        value={statusCounts.healthy ?? 0}
                        icon={CheckCircle2}
                    />
                    <AdminStatCard
                        label="Warnings"
                        value={statusCounts.warning ?? 0}
                        icon={AlertTriangle}
                    />
                    <AdminStatCard
                        label="Critical"
                        value={statusCounts.critical ?? 0}
                        icon={XCircle}
                    />
                    <AdminStatCard
                        label="Environment"
                        value={environment.app_env}
                        detail={`Laravel ${environment.laravel_version}`}
                        icon={CircleDashed}
                    />
                </section>

                <section className="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                    <article className="admin-card rounded-2xl p-6">
                        <AdminDataTable
                            columns={[
                                { label: 'Check' },
                                { label: 'Status' },
                                { label: 'Message' },
                            ]}
                            isEmpty={checks.length === 0}
                            emptyMessage="No checks configured."
                        >
                            {checks.map((check) => {
                                const Icon = statusIcon[check.status];

                                return (
                                    <tr key={check.name}>
                                        <td className="px-5 py-4">
                                            <div className="flex items-center gap-3">
                                                <Icon className="size-5 text-primary" />
                                                <span className="font-medium">
                                                    {check.name}
                                                </span>
                                            </div>
                                        </td>
                                        <td className="px-5 py-4">
                                            <Badge
                                                variant={
                                                    check.status === 'healthy'
                                                        ? 'outline'
                                                        : 'secondary'
                                                }
                                            >
                                                {headline(check.status)}
                                            </Badge>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-muted-foreground">
                                            {check.message}
                                        </td>
                                    </tr>
                                );
                            })}
                        </AdminDataTable>
                    </article>

                    <article className="admin-card rounded-2xl p-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Runtime
                        </h2>
                        <div className="mt-5 grid gap-3">
                            {Object.entries(environment).map(([key, value]) => (
                                <div
                                    key={key}
                                    className="admin-panel flex items-center justify-between gap-4 rounded-lg p-4"
                                >
                                    <span className="text-sm text-muted-foreground">
                                        {headline(key)}
                                    </span>
                                    <span className="text-right text-sm font-medium">
                                        {String(value)}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </article>
                </section>
            </div>
        </>
    );
}

SystemHealth.layout = {
    breadcrumbs: [{ title: 'System Health', href: '/system/health' }],
};
