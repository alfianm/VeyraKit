import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    Download,
    Mail,
    MailPlus,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { BulkActionBar } from '@/components/admin/bulk-action-bar';
import { AdminDataTable } from '@/components/admin/data-table';
import { AdminPageHeader } from '@/components/admin/page-header';
import { AdminPagination } from '@/components/admin/pagination';
import { AdminStatCard } from '@/components/admin/stat-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, headline } from '@/lib/utils';
import { index as usersIndex, create, edit, destroy } from '@/routes/users';
import type { PaginatedUsers, UserStats } from '@/types';

type Props = {
    users: PaginatedUsers;
    stats: UserStats;
    filters: {
        search: string;
    };
};

function formatRole(role: string | null | undefined): string {
    if (!role) {
        return 'User';
    }

    return headline(role);
}

export default function UsersIndex({ users, stats, filters }: Props) {
    const { auth } = usePage().props;
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const selectableUsers = users.data.filter(
        (user) => user.id !== auth.user.id,
    );
    const allSelected =
        selectableUsers.length > 0 &&
        selectableUsers.every((user) => selectedIds.includes(user.id));

    function toggleUser(id: number) {
        setSelectedIds((current) =>
            current.includes(id)
                ? current.filter((selectedId) => selectedId !== id)
                : [...current, id],
        );
    }

    function toggleAll() {
        setSelectedIds(
            allSelected ? [] : selectableUsers.map((user) => user.id),
        );
    }

    return (
        <>
            <Head title="Users" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <AdminPageHeader
                    kicker="User management"
                    title="Users"
                    description="A reusable user directory with role-based access control, search, pagination, and create/edit flows."
                    action={
                        <div className="flex flex-wrap gap-2">
                            <Button asChild variant="outline">
                                <Link href="/users/export">
                                    <Download className="size-4" />
                                    Export CSV
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus className="size-4" />
                                    New user
                                </Link>
                            </Button>
                        </div>
                    }
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {[
                        {
                            label: 'Total users',
                            value: stats.total,
                            icon: Users,
                        },
                        {
                            label: 'Admins',
                            value: stats.admins,
                            icon: ShieldCheck,
                        },
                        {
                            label: 'Verified emails',
                            value: stats.verified,
                            icon: Mail,
                        },
                        {
                            label: 'Your role',
                            value: formatRole(auth.user.primary_role),
                            icon: ShieldCheck,
                        },
                    ].map(({ label, value, icon: Icon }) => (
                        <AdminStatCard
                            key={label}
                            label={label}
                            value={value}
                            icon={Icon}
                        />
                    ))}
                </section>

                <section className="admin-card rounded-2xl p-6">
                    <Form
                        {...usersIndex.form()}
                        className="flex flex-col gap-3 sm:flex-row"
                    >
                        {({ processing }) => (
                            <>
                                <div className="relative flex-1">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        name="search"
                                        defaultValue={filters.search}
                                        placeholder="Search users by name or email"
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
                                        <Link href={usersIndex()}>Reset</Link>
                                    </Button>
                                )}
                            </>
                        )}
                    </Form>

                    <BulkActionBar
                        selectedCount={selectedIds.length}
                        className="mt-4"
                    >
                        <Form action="/users/bulk" method="delete">
                            {({ processing }) => (
                                <>
                                    {selectedIds.map((id) => (
                                        <input
                                            key={id}
                                            type="hidden"
                                            name="ids[]"
                                            value={id}
                                        />
                                    ))}
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        size="sm"
                                        disabled={processing}
                                    >
                                        <Trash2 className="size-4" />
                                        Archive selected
                                    </Button>
                                </>
                            )}
                        </Form>
                    </BulkActionBar>

                    <div className="mt-6">
                        <AdminDataTable
                            columns={[
                                { label: '' },
                                { label: 'User' },
                                { label: 'Role' },
                                { label: 'Status' },
                                { label: 'Joined' },
                                {
                                    label: 'Actions',
                                    className: 'text-right',
                                },
                            ]}
                            isEmpty={users.data.length === 0}
                            emptyMessage="No users found for the current search."
                            emptyColSpan={6}
                        >
                            {users.data.map((user) => (
                                <tr key={user.id} className="align-middle">
                                    <td className="w-12 px-5 py-4">
                                        {user.id !== auth.user.id && (
                                            <input
                                                type="checkbox"
                                                checked={selectedIds.includes(
                                                    user.id,
                                                )}
                                                onChange={() =>
                                                    toggleUser(user.id)
                                                }
                                                className="size-4 rounded border-border text-primary focus:ring-primary"
                                                aria-label={`Select ${user.name}`}
                                            />
                                        )}
                                    </td>
                                    <td className="px-5 py-4">
                                        <div className="flex items-center gap-3">
                                            <div className="grid size-10 place-items-center rounded-lg bg-primary text-sm font-semibold text-primary-foreground">
                                                {user.name
                                                    .split(' ')
                                                    .map((part) => part[0])
                                                    .slice(0, 2)
                                                    .join('')
                                                    .toUpperCase()}
                                            </div>
                                            <div>
                                                <p className="font-medium">
                                                    {user.name}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {user.email}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-5 py-4">
                                        <Badge
                                            variant={
                                                user.role === 'admin'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {formatRole(user.role)}
                                        </Badge>
                                    </td>
                                    <td className="px-5 py-4">
                                        {user.email_verified_at ? (
                                            <Badge variant="outline">
                                                Verified
                                            </Badge>
                                        ) : (
                                            <Badge variant="secondary">
                                                Unverified
                                            </Badge>
                                        )}
                                    </td>
                                    <td className="px-5 py-4 text-sm text-muted-foreground">
                                        {formatDate(user.created_at)}
                                    </td>
                                    <td className="px-5 py-4">
                                        <div className="flex items-center justify-end gap-2">
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link href={edit(user.id)}>
                                                    Edit
                                                </Link>
                                            </Button>
                                            <Form
                                                action={`/users/${user.id}/invitation`}
                                                method="post"
                                                className="inline-flex"
                                            >
                                                {({ processing }) => (
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        <MailPlus className="size-4" />
                                                        Invite
                                                    </Button>
                                                )}
                                            </Form>
                                            {user.id === auth.user.id ? (
                                                <Badge variant="outline">
                                                    Current user
                                                </Badge>
                                            ) : (
                                                <Form
                                                    {...destroy.form(user.id)}
                                                    className="inline-flex"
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
                        {selectableUsers.length > 0 && (
                            <div className="mt-3 flex items-center gap-2 text-sm text-muted-foreground">
                                <input
                                    type="checkbox"
                                    checked={allSelected}
                                    onChange={toggleAll}
                                    className="size-4 rounded border-border text-primary focus:ring-primary"
                                    aria-label="Select all users on this page"
                                />
                                Select all visible users
                            </div>
                        )}
                    </div>

                    {users.last_page > 1 && (
                        <AdminPagination
                            from={users.from}
                            to={users.to}
                            total={users.total}
                            label="users"
                            links={users.links}
                        />
                    )}
                </section>
            </div>
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: usersIndex(),
        },
    ],
};
