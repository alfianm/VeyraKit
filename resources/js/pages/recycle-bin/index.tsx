import { Form, Head } from '@inertiajs/react';
import { ArchiveRestore, FileText, Trash2, Users } from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatBytes, formatRelativeTime, headline } from '@/lib/utils';
import type { RecycleBinStats, TrashedMedia, TrashedUser } from '@/types';

type Props = {
    users: TrashedUser[];
    media: TrashedMedia[];
    stats: RecycleBinStats;
};

export default function RecycleBinIndex({ users, media, stats }: Props) {
    return (
        <>
            <Head title="Recycle Bin" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Retention"
                    title="Recycle Bin"
                    description="Restore archived records or permanently remove them when retention is no longer required."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Archived users"
                        value={stats.users}
                        icon={Users}
                    />
                    <AdminStatCard
                        label="Archived media"
                        value={stats.media}
                        icon={FileText}
                    />
                    <AdminStatCard
                        label="Restorable records"
                        value={stats.users + stats.media}
                        icon={ArchiveRestore}
                    />
                    <AdminStatCard
                        label="Permanent delete"
                        value="Manual"
                        icon={Trash2}
                    />
                </section>

                <section className="grid gap-6 xl:grid-cols-2">
                    <article className="admin-card rounded-2xl p-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Users
                        </h2>
                        <div className="mt-5">
                            <AdminDataTable
                                columns={[
                                    { label: 'User' },
                                    { label: 'Deleted' },
                                    {
                                        label: 'Actions',
                                        className: 'text-right',
                                    },
                                ]}
                                isEmpty={users.length === 0}
                                emptyMessage="No archived users."
                            >
                                {users.map((user) => (
                                    <tr key={user.id}>
                                        <td className="px-5 py-4">
                                            <p className="font-medium">
                                                {user.name}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {user.email}
                                            </p>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-muted-foreground">
                                            {user.deleted_at
                                                ? formatRelativeTime(
                                                      user.deleted_at,
                                                  )
                                                : '-'}
                                        </td>
                                        <td className="px-5 py-4">
                                            <div className="flex justify-end gap-2">
                                                <Form
                                                    action={`/recycle-bin/users/${user.id}/restore`}
                                                    method="patch"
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
                                                            <ArchiveRestore className="size-4" />
                                                            Restore
                                                        </Button>
                                                    )}
                                                </Form>
                                                <Form
                                                    action={`/recycle-bin/users/${user.id}`}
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
                        </div>
                    </article>

                    <article className="admin-card rounded-2xl p-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Media
                        </h2>
                        <div className="mt-5">
                            <AdminDataTable
                                columns={[
                                    { label: 'Asset' },
                                    { label: 'Deleted' },
                                    {
                                        label: 'Actions',
                                        className: 'text-right',
                                    },
                                ]}
                                isEmpty={media.length === 0}
                                emptyMessage="No archived media assets."
                            >
                                {media.map((asset) => (
                                    <tr key={asset.id}>
                                        <td className="px-5 py-4">
                                            <p className="font-medium">
                                                {asset.original_filename}
                                            </p>
                                            <div className="mt-2 flex flex-wrap gap-2">
                                                <Badge variant="secondary">
                                                    {headline(asset.kind)}
                                                </Badge>
                                                <Badge variant="outline">
                                                    {formatBytes(asset.size)}
                                                </Badge>
                                            </div>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-muted-foreground">
                                            {asset.deleted_at
                                                ? formatRelativeTime(
                                                      asset.deleted_at,
                                                  )
                                                : '-'}
                                        </td>
                                        <td className="px-5 py-4">
                                            <div className="flex justify-end gap-2">
                                                <Form
                                                    action={`/recycle-bin/media/${asset.id}/restore`}
                                                    method="patch"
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
                                                            <ArchiveRestore className="size-4" />
                                                            Restore
                                                        </Button>
                                                    )}
                                                </Form>
                                                <Form
                                                    action={`/recycle-bin/media/${asset.id}`}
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
                        </div>
                    </article>
                </section>
            </div>
        </>
    );
}

RecycleBinIndex.layout = {
    breadcrumbs: [{ title: 'Recycle Bin', href: '/recycle-bin' }],
};
