import { Form, Head, Link } from '@inertiajs/react';
import {
    KeyRound,
    LockKeyhole,
    Plus,
    ShieldCheck,
    Trash2,
    Users,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { AccessPermission, AccessRole, AccessStats } from '@/types';

type Props = {
    roles: AccessRole[];
    permissions: AccessPermission[];
    stats: AccessStats;
};

function formatName(value: string): string {
    return value
        .split(/[- ]/)
        .map((segment) => segment.charAt(0).toUpperCase() + segment.slice(1))
        .join(' ');
}

export default function AccessIndex({ roles, permissions, stats }: Props) {
    return (
        <>
            <Head title="Roles & Permissions" />

            <div className="space-y-6 p-4 sm:p-6 lg:p-8">
                <section className="admin-card rounded-2xl p-6">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <div className="max-w-2xl">
                            <p className="text-sm font-medium text-muted-foreground">
                                Access control
                            </p>
                            <h1 className="mt-1 text-3xl font-semibold tracking-tight">
                                Roles & Permissions
                            </h1>
                            <p className="mt-3 text-sm leading-6 text-muted-foreground">
                                Manage reusable roles, assign permission
                                bundles, and keep the protected core access
                                policy intact.
                            </p>
                        </div>

                        <Button asChild>
                            <Link href="/access-control/roles/create">
                                <Plus className="size-4" />
                                New role
                            </Link>
                        </Button>
                    </div>
                </section>

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {[
                        {
                            label: 'Roles',
                            value: stats.roles,
                            icon: ShieldCheck,
                        },
                        {
                            label: 'Permissions',
                            value: stats.permissions,
                            icon: KeyRound,
                        },
                        {
                            label: 'Custom roles',
                            value: stats.custom_roles,
                            icon: Users,
                        },
                        {
                            label: 'Custom permissions',
                            value: stats.custom_permissions,
                            icon: KeyRound,
                        },
                    ].map(({ label, value, icon: Icon }) => (
                        <article
                            key={label}
                            className="admin-card rounded-xl p-5"
                        >
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <p className="text-sm text-muted-foreground">
                                        {label}
                                    </p>
                                    <p className="mt-2 text-2xl font-semibold tracking-tight">
                                        {value}
                                    </p>
                                </div>
                                <div className="rounded-lg bg-secondary p-2 text-primary">
                                    <Icon className="size-5" />
                                </div>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="grid gap-6 xl:grid-cols-[1.05fr_1.4fr]">
                    <div className="space-y-6">
                        <div className="admin-card rounded-2xl p-6">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <h2 className="text-lg font-semibold">
                                        Permission catalog
                                    </h2>
                                    <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                        Keep system permissions stable and add
                                        project-specific capabilities only when
                                        the product actually needs them.
                                    </p>
                                </div>
                                <Badge variant="secondary">
                                    {permissions.length} total
                                </Badge>
                            </div>

                            <Form
                                action="/access-control/permissions"
                                method="post"
                                errorBag="permissionCreation"
                                className="mt-6 space-y-4"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <label
                                                htmlFor="permission-name"
                                                className="text-sm font-medium"
                                            >
                                                New permission
                                            </label>
                                            <div className="flex flex-col gap-3 sm:flex-row">
                                                <Input
                                                    id="permission-name"
                                                    name="name"
                                                    placeholder="manage reports"
                                                    required
                                                />
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    Add permission
                                                </Button>
                                            </div>
                                            <p className="text-sm leading-6 text-muted-foreground">
                                                Use lowercase words. Example:
                                                `manage reports`.
                                            </p>
                                            <InputError message={errors.name} />
                                        </div>
                                    </>
                                )}
                            </Form>

                            <div className="mt-6 space-y-3">
                                {permissions.map((permission) => (
                                    <article
                                        key={permission.id}
                                        className="rounded-xl border border-border bg-card/70 p-4"
                                    >
                                        <div className="flex items-start justify-between gap-4">
                                            <div className="min-w-0">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <h3 className="text-sm font-semibold">
                                                        {permission.label}
                                                    </h3>
                                                    {permission.is_protected && (
                                                        <Badge variant="outline">
                                                            <LockKeyhole className="size-3" />
                                                            Core
                                                        </Badge>
                                                    )}
                                                    <Badge variant="secondary">
                                                        {permission.roles_count}{' '}
                                                        roles
                                                    </Badge>
                                                </div>
                                                <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                                    {permission.description}
                                                </p>
                                                <p className="mt-2 text-xs tracking-[0.18em] text-muted-foreground uppercase">
                                                    {permission.name}
                                                </p>
                                            </div>

                                            {!permission.is_protected &&
                                                permission.roles_count ===
                                                    0 && (
                                                    <Form
                                                        action={`/access-control/permissions/${permission.id}`}
                                                        method="delete"
                                                    >
                                                        {({ processing }) => (
                                                            <Button
                                                                type="submit"
                                                                variant="outline"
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
                                                )}
                                        </div>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="admin-card rounded-2xl p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="text-lg font-semibold">Roles</h2>
                                <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                    Protected roles secure the boilerplate.
                                    Create custom roles for everything else and
                                    attach only the permissions they need.
                                </p>
                            </div>
                            <Badge variant="secondary">
                                {roles.length} total
                            </Badge>
                        </div>

                        <div className="mt-6 grid gap-4 xl:grid-cols-2">
                            {roles.map((role) => (
                                <article
                                    key={role.id}
                                    className="rounded-2xl border border-border bg-card/70 p-5"
                                >
                                    <div className="flex items-start justify-between gap-4">
                                        <div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="text-lg font-semibold tracking-tight">
                                                    {role.label}
                                                </h3>
                                                {role.is_protected && (
                                                    <Badge variant="outline">
                                                        <LockKeyhole className="size-3" />
                                                        Protected
                                                    </Badge>
                                                )}
                                            </div>
                                            <p className="mt-2 text-sm leading-6 text-muted-foreground">
                                                {role.description}
                                            </p>
                                            <p className="mt-3 text-xs tracking-[0.18em] text-muted-foreground uppercase">
                                                {role.name}
                                            </p>
                                        </div>

                                        <div className="rounded-lg bg-secondary p-2 text-primary">
                                            <ShieldCheck className="size-5" />
                                        </div>
                                    </div>

                                    <div className="mt-5 flex flex-wrap gap-2">
                                        <Badge variant="secondary">
                                            {role.users_count} users
                                        </Badge>
                                        <Badge variant="secondary">
                                            {role.permission_count} permissions
                                        </Badge>
                                    </div>

                                    <div className="mt-4 flex flex-wrap gap-2">
                                        {role.permissions.length > 0 ? (
                                            role.permissions.map(
                                                (permission) => (
                                                    <Badge
                                                        key={permission}
                                                        variant="outline"
                                                    >
                                                        {formatName(permission)}
                                                    </Badge>
                                                ),
                                            )
                                        ) : (
                                            <span className="text-sm text-muted-foreground">
                                                No permissions assigned yet.
                                            </span>
                                        )}
                                    </div>

                                    {!role.is_protected && (
                                        <div className="mt-5 flex items-center gap-2">
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link
                                                    href={`/access-control/roles/${role.id}/edit`}
                                                >
                                                    Edit
                                                </Link>
                                            </Button>
                                            <Form
                                                action={`/access-control/roles/${role.id}`}
                                                method="delete"
                                            >
                                                {({ processing }) => (
                                                    <Button
                                                        type="submit"
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={processing}
                                                    >
                                                        <Trash2 className="size-4" />
                                                        Delete
                                                    </Button>
                                                )}
                                            </Form>
                                        </div>
                                    )}
                                </article>
                            ))}
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}

AccessIndex.layout = {
    breadcrumbs: [
        {
            title: 'Roles & Permissions',
            href: '/access-control',
        },
    ],
};
