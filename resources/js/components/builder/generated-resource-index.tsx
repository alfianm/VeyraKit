import { Form, Link } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminPagination } from '@/components/admin/pagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/utils';
import type { PaginatedCollection } from '@/types';

export type GeneratedField = {
    name: string;
    label: string;
    type: string;
    inList: boolean;
    inForm: boolean;
    required: boolean;
    relationName?: string | null;
    options?: Array<{ value: string; label: string }> | null;
};

type GeneratedItem = {
    id: number;
    created_at?: string | null;
    updated_at?: string | null;
    [key: string]: unknown;
};

type Props = {
    title: string;
    description: string;
    routePrefix: string;
    createLabel: string;
    items: PaginatedCollection<GeneratedItem>;
    fields: GeneratedField[];
    filters: {
        search: string;
    };
};

function displayValue(item: GeneratedItem, field: GeneratedField) {
    if (field.relationName) {
        const relation = item[field.relationName];

        if (
            relation &&
            typeof relation === 'object' &&
            'label' in relation
        ) {
            return String(relation.label);
        }
    }

    const value = item[field.name];

    if (value === null || value === undefined || value === '') {
        return <span className="text-muted-foreground">-</span>;
    }

    if (field.type === 'boolean') {
        return (
            <Badge variant={value ? 'default' : 'secondary'}>
                {value ? 'Yes' : 'No'}
            </Badge>
        );
    }

    if (
        typeof value === 'string' &&
        ['date', 'datetime'].includes(field.type)
    ) {
        return formatDate(value);
    }

    if (Array.isArray(value)) {
        return <Badge variant="secondary">{value.length} items</Badge>;
    }

    return String(value);
}

export function GeneratedResourceIndex({
    title,
    description,
    routePrefix,
    createLabel,
    items,
    fields,
    filters,
}: Props) {
    const visibleFields = fields.filter((field) => field.inList);

    return (
        <div className="space-y-6 p-4 sm:p-6 lg:p-8">
            <AdminPageHeader
                kicker="Builder resource"
                title={title}
                description={description}
                action={
                    <Button asChild>
                        <Link href={`/${routePrefix}/create`}>
                            <Plus className="size-4" />
                            {createLabel}
                        </Link>
                    </Button>
                }
            />

            <section className="admin-card rounded-2xl p-6">
                <Form
                    action={`/${routePrefix}`}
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
                                    placeholder={`Search ${title.toLowerCase()}`}
                                    className="pl-9"
                                />
                            </div>
                            <Button
                                type="submit"
                                disabled={processing}
                                variant="secondary"
                            >
                                Search
                            </Button>
                            {filters.search && (
                                <Button asChild variant="ghost">
                                    <Link href={`/${routePrefix}`}>Reset</Link>
                                </Button>
                            )}
                        </>
                    )}
                </Form>

                <div className="mt-6">
                    <AdminDataTable
                        columns={[
                            ...visibleFields.map((field) => ({
                                label: field.label,
                            })),
                            { label: 'Created' },
                            { label: 'Actions', className: 'text-right' },
                        ]}
                        isEmpty={items.data.length === 0}
                        emptyMessage="No records found."
                    >
                        {items.data.map((item) => (
                            <tr key={item.id} className="align-middle">
                                {visibleFields.map((field) => (
                                    <td
                                        key={field.name}
                                        className="max-w-[18rem] truncate px-5 py-4 text-sm"
                                    >
                                        {displayValue(item, field)}
                                    </td>
                                ))}
                                <td className="px-5 py-4 text-sm text-muted-foreground">
                                    {item.created_at
                                        ? formatDate(item.created_at)
                                        : '-'}
                                </td>
                                <td className="px-5 py-4">
                                    <div className="flex justify-end gap-2">
                                        <Button
                                            asChild
                                            size="sm"
                                            variant="outline"
                                        >
                                            <Link
                                                href={`/${routePrefix}/${item.id}/edit`}
                                            >
                                                Edit
                                            </Link>
                                        </Button>
                                        <Form
                                            action={`/${routePrefix}/${item.id}`}
                                            method="delete"
                                        >
                                            {({ processing }) => (
                                                <Button
                                                    type="submit"
                                                    size="sm"
                                                    variant="destructive"
                                                    disabled={processing}
                                                >
                                                    Delete
                                                </Button>
                                            )}
                                        </Form>
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </AdminDataTable>

                    {items.last_page > 1 && (
                        <AdminPagination
                            from={items.from}
                            to={items.to}
                            total={items.total}
                            label={title.toLowerCase()}
                            links={items.links}
                        />
                    )}
                </div>
            </section>
        </div>
    );
}
