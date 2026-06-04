import { Form, Head, Link } from '@inertiajs/react';
import {
    Boxes,
    ExternalLink,
    FileCode2,
    Plus,
    Table2,
    Trash2,
    WandSparkles,
} from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/utils';
import type { BuilderResourceSummary } from '@/types';

type Props = {
    resources: BuilderResourceSummary[];
    canManage: boolean;
};

export default function BuilderIndex({ resources, canManage }: Props) {
    return (
        <>
            <Head title="CRUD Builder" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Code generation"
                    title="CRUD Builder"
                    description="Generate Laravel, Inertia, route, menu, and permission files from one resource definition."
                    action={
                        canManage && (
                            <div className="flex flex-wrap gap-2">
                                <Button asChild variant="outline">
                                    <Link href="/builder/menus/manage">
                                        <Boxes className="size-4" />
                                        Menus
                                    </Link>
                                </Button>
                                <Button asChild>
                                    <Link href="/builder/create">
                                        <Plus className="size-4" />
                                        New Resource
                                    </Link>
                                </Button>
                            </div>
                        )
                    }
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Resources"
                        value={resources.length}
                        icon={WandSparkles}
                    />
                    <AdminStatCard
                        label="Generated files"
                        value={resources.reduce(
                            (total, resource) =>
                                total + resource.generated_files_count,
                            0,
                        )}
                        icon={FileCode2}
                    />
                    <AdminStatCard
                        label="Tables"
                        value={resources.length}
                        icon={Table2}
                    />
                    <AdminStatCard
                        label="Menus"
                        value={resources.length}
                        icon={Boxes}
                    />
                </section>

                <section className="admin-card rounded-2xl p-6">
                    <AdminDataTable
                        columns={[
                            { label: 'Resource' },
                            { label: 'Table' },
                            { label: 'Route' },
                            { label: 'Files' },
                            { label: 'Created' },
                            { label: 'Actions', className: 'text-right' },
                        ]}
                        isEmpty={resources.length === 0}
                        emptyMessage="No builder resources have been generated yet."
                    >
                        {resources.map((resource) => (
                            <tr key={resource.id} className="align-middle">
                                <td className="px-5 py-4">
                                    <div>
                                        <p className="font-medium">
                                            {resource.plural_display_name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {resource.display_name}
                                        </p>
                                    </div>
                                </td>
                                <td className="px-5 py-4">
                                    <Badge variant="secondary">
                                        {resource.table_name}
                                    </Badge>
                                </td>
                                <td className="px-5 py-4 text-sm">
                                    /{resource.route_prefix}
                                </td>
                                <td className="px-5 py-4 text-sm text-muted-foreground">
                                    {resource.generated_files_count}
                                </td>
                                <td className="px-5 py-4 text-sm text-muted-foreground">
                                    {resource.created_at
                                        ? formatDate(resource.created_at)
                                        : '-'}
                                </td>
                                <td className="px-5 py-4">
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Link
                                                href={`/${resource.route_prefix}`}
                                            >
                                                <ExternalLink className="size-4" />
                                                Open
                                            </Link>
                                        </Button>
                                        {canManage && (
                                            <Form
                                                action={`/builder/${resource.id}`}
                                                method="delete"
                                            >
                                                {({ processing }) => (
                                                    <Button
                                                        type="submit"
                                                        variant="destructive"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        <Trash2 className="size-4" />
                                                        Delete
                                                    </Button>
                                                )}
                                            </Form>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </AdminDataTable>
                </section>
            </div>
        </>
    );
}

BuilderIndex.layout = {
    breadcrumbs: [
        {
            title: 'CRUD Builder',
            href: '/builder',
        },
    ],
};
