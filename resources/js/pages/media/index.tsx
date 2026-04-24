import { Form, Head, Link } from '@inertiajs/react';
import {
    Check,
    Copy,
    ExternalLink,
    FileImage,
    FileText,
    HardDriveUpload,
    Images,
    Search,
    Trash2,
} from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminPagination } from '@/components/admin/pagination';
import { AdminStatCard } from '@/components/admin/stat-card';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { formatBytes, formatDate, headline } from '@/lib/utils';
import type { MediaStats, PaginatedMediaAssets } from '@/types';

type Props = {
    assets: PaginatedMediaAssets;
    stats: MediaStats;
    filters: {
        search: string;
        type: string;
    };
};

export default function MediaIndex({ assets, stats, filters }: Props) {
    const [copiedText, copy] = useClipboard();

    return (
        <>
            <Head title="Media Library" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="Shared assets"
                    title="Media Library"
                    description="Upload reusable images and documents for logos, favicons, attachments, or other global assets across projects."
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminStatCard
                        label="Total assets"
                        value={stats.total}
                        icon={Images}
                    />
                    <AdminStatCard
                        label="Images"
                        value={stats.images}
                        icon={FileImage}
                    />
                    <AdminStatCard
                        label="Documents"
                        value={stats.documents}
                        icon={FileText}
                    />
                    <AdminStatCard
                        label="Storage used"
                        value={formatBytes(stats.storage_used)}
                        icon={HardDriveUpload}
                    />
                </section>

                <section className="grid gap-6 2xl:grid-cols-[minmax(22rem,24rem)_minmax(0,1fr)]">
                    <article className="admin-card h-fit rounded-2xl p-6 2xl:sticky 2xl:top-6">
                        <h2 className="text-lg font-semibold tracking-tight">
                            Upload asset
                        </h2>
                        <p className="mt-2 text-sm leading-6 text-muted-foreground">
                            Uploaded files are stored on the public disk and can
                            be reused inside branding, emails, or any future
                            module that needs media attachments.
                        </p>

                        <Form
                            action="/media"
                            method="post"
                            encType="multipart/form-data"
                            className="mt-6 space-y-4"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <label
                                            htmlFor="file"
                                            className="text-sm font-medium"
                                        >
                                            Choose file
                                        </label>
                                        <Input
                                            id="file"
                                            name="file"
                                            type="file"
                                            required
                                        />
                                        <p className="text-sm leading-6 text-muted-foreground">
                                            Best for logos, favicons, PDFs, and
                                            shared admin assets up to 10 MB.
                                        </p>
                                        <InputError message={errors.file} />
                                    </div>

                                    <Button
                                        disabled={processing}
                                        className="w-full sm:w-auto"
                                    >
                                        Upload asset
                                    </Button>
                                </>
                            )}
                        </Form>
                    </article>

                    <article className="admin-card min-w-0 rounded-2xl p-6">
                        <Form
                            action="/media"
                            method="get"
                            className="grid gap-3 md:grid-cols-[minmax(0,1fr)_12rem] xl:grid-cols-[minmax(0,1fr)_12rem_auto_auto]"
                        >
                            {({ processing }) => (
                                <>
                                    <div className="relative flex-1">
                                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input
                                            name="search"
                                            defaultValue={filters.search}
                                            placeholder="Search by file name"
                                            className="pl-9"
                                        />
                                    </div>
                                    <select
                                        name="type"
                                        defaultValue={filters.type}
                                        className="h-10 rounded-xl border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    >
                                        <option value="">All types</option>
                                        <option value="image">Images</option>
                                        <option value="document">
                                            Documents
                                        </option>
                                        <option value="other">Other</option>
                                    </select>
                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        variant="secondary"
                                    >
                                        Filter
                                    </Button>
                                    {(filters.search || filters.type) && (
                                        <Button
                                            asChild
                                            variant="ghost"
                                            className="w-full xl:w-auto"
                                        >
                                            <Link href="/media">Reset</Link>
                                        </Button>
                                    )}
                                </>
                            )}
                        </Form>

                        <div className="mt-6 space-y-4 2xl:hidden">
                            {assets.data.length === 0 ? (
                                <div className="admin-panel rounded-xl px-5 py-16 text-center text-sm text-muted-foreground">
                                    No assets found for the current filter.
                                </div>
                            ) : (
                                assets.data.map((asset) => (
                                    <article
                                        key={asset.id}
                                        className="admin-panel space-y-4 rounded-xl p-4"
                                    >
                                        <div className="flex items-start gap-3">
                                            <div className="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-secondary">
                                                {asset.kind === 'image' ? (
                                                    <img
                                                        src={asset.url}
                                                        alt={
                                                            asset.original_filename
                                                        }
                                                        className="size-full object-cover"
                                                    />
                                                ) : (
                                                    <FileText className="size-5 text-primary" />
                                                )}
                                            </div>

                                            <div className="min-w-0 flex-1">
                                                <p className="truncate font-medium">
                                                    {asset.original_filename}
                                                </p>
                                                <p className="mt-1 text-sm break-all text-muted-foreground">
                                                    {asset.path}
                                                </p>
                                                <p className="mt-2 text-xs text-muted-foreground">
                                                    {formatBytes(asset.size)}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge variant="secondary">
                                                {headline(asset.kind)}
                                            </Badge>
                                            {asset.mime_type && (
                                                <Badge variant="outline">
                                                    {asset.mime_type}
                                                </Badge>
                                            )}
                                        </div>

                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div className="rounded-lg border border-border bg-background/65 p-3">
                                                <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                                                    Uploaded by
                                                </p>
                                                <p className="mt-2 text-sm font-medium">
                                                    {asset.uploader?.name ??
                                                        'System'}
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {asset.created_at
                                                        ? formatDate(
                                                              asset.created_at,
                                                          )
                                                        : '-'}
                                                </p>
                                            </div>

                                            <div className="rounded-lg border border-border bg-background/65 p-3">
                                                <p className="text-xs font-semibold tracking-[0.18em] text-muted-foreground uppercase">
                                                    Public URL
                                                </p>
                                                <p className="mt-2 text-sm break-all text-muted-foreground">
                                                    {asset.url}
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap gap-2">
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <a
                                                    href={asset.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    <ExternalLink className="size-4" />
                                                    Open
                                                </a>
                                            </Button>

                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => copy(asset.url)}
                                            >
                                                {copiedText === asset.url ? (
                                                    <Check className="size-4" />
                                                ) : (
                                                    <Copy className="size-4" />
                                                )}
                                                {copiedText === asset.url
                                                    ? 'Copied'
                                                    : 'Copy URL'}
                                            </Button>

                                            <Form
                                                action={`/media/${asset.id}`}
                                                method="delete"
                                                className="sm:ml-auto"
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
                                        </div>
                                    </article>
                                ))
                            )}

                            {assets.last_page > 1 && (
                                <AdminPagination
                                    from={assets.from}
                                    to={assets.to}
                                    total={assets.total}
                                    label="assets"
                                    links={assets.links}
                                />
                            )}
                        </div>

                        <div className="mt-6 hidden 2xl:block">
                            <AdminDataTable
                                className="overflow-x-auto"
                                columns={[
                                    { label: 'Asset' },
                                    { label: 'Type' },
                                    { label: 'Public URL' },
                                    { label: 'Uploaded' },
                                    {
                                        label: 'Actions',
                                        className: 'text-right',
                                    },
                                ]}
                                isEmpty={assets.data.length === 0}
                                emptyMessage="No assets found for the current filter."
                            >
                                {assets.data.map((asset) => (
                                    <tr key={asset.id} className="align-top">
                                        <td className="w-[38%] px-5 py-4">
                                            <div className="flex items-start gap-3">
                                                <div className="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-secondary">
                                                    {asset.kind === 'image' ? (
                                                        <img
                                                            src={asset.url}
                                                            alt={
                                                                asset.original_filename
                                                            }
                                                            className="size-full object-cover"
                                                        />
                                                    ) : (
                                                        <FileText className="size-5 text-primary" />
                                                    )}
                                                </div>
                                                <div className="min-w-0">
                                                    <p className="truncate font-medium">
                                                        {
                                                            asset.original_filename
                                                        }
                                                    </p>
                                                    <p className="mt-1 text-sm break-all text-muted-foreground">
                                                        {asset.path}
                                                    </p>
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        {formatBytes(
                                                            asset.size,
                                                        )}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="w-[14%] px-5 py-4">
                                            <div className="space-y-2">
                                                <Badge variant="secondary">
                                                    {headline(asset.kind)}
                                                </Badge>
                                                {asset.mime_type && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {asset.mime_type}
                                                    </p>
                                                )}
                                            </div>
                                        </td>
                                        <td className="w-[24%] px-5 py-4">
                                            <div className="space-y-2">
                                                <div className="rounded-lg border border-border bg-background/65 px-3 py-2">
                                                    <p className="truncate text-xs text-muted-foreground">
                                                        {asset.url}
                                                    </p>
                                                </div>
                                                <div className="flex flex-wrap gap-2">
                                                    <Button
                                                        asChild
                                                        variant="outline"
                                                        size="sm"
                                                    >
                                                        <a
                                                            href={asset.url}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            <ExternalLink className="size-4" />
                                                            Open
                                                        </a>
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            copy(asset.url)
                                                        }
                                                    >
                                                        {copiedText ===
                                                        asset.url ? (
                                                            <Check className="size-4" />
                                                        ) : (
                                                            <Copy className="size-4" />
                                                        )}
                                                        {copiedText ===
                                                        asset.url
                                                            ? 'Copied'
                                                            : 'Copy'}
                                                    </Button>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="w-[14%] px-5 py-4">
                                            <div>
                                                <p className="text-sm font-medium">
                                                    {asset.uploader?.name ??
                                                        'System'}
                                                </p>
                                                <p className="mt-1 text-sm text-muted-foreground">
                                                    {asset.created_at
                                                        ? formatDate(
                                                              asset.created_at,
                                                          )
                                                        : '-'}
                                                </p>
                                            </div>
                                        </td>
                                        <td className="w-[10%] px-5 py-4">
                                            <div className="flex items-center justify-end">
                                                <Form
                                                    action={`/media/${asset.id}`}
                                                    method="delete"
                                                >
                                                    {({ processing }) => (
                                                        <Button
                                                            type="submit"
                                                            variant="destructive"
                                                            size="sm"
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

                            {assets.last_page > 1 && (
                                <AdminPagination
                                    from={assets.from}
                                    to={assets.to}
                                    total={assets.total}
                                    label="assets"
                                    links={assets.links}
                                />
                            )}
                        </div>
                    </article>
                </section>
            </div>
        </>
    );
}

MediaIndex.layout = {
    breadcrumbs: [
        {
            title: 'Media',
            href: '/media',
        },
    ],
};
