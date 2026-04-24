import { Form, Link } from '@inertiajs/react';
import { ArrowLeft, LockKeyhole, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AccessPermissionOption, AccessRoleFormData } from '@/types';

type Props = {
    action: string;
    method: 'post' | 'patch';
    title: string;
    description: string;
    permissionOptions: AccessPermissionOption[];
    role?: AccessRoleFormData;
};

export default function RoleForm({
    action,
    method,
    title,
    description,
    permissionOptions,
    role,
}: Props) {
    const [selectedPermissions, setSelectedPermissions] = useState<string[]>(
        role?.permissions ?? [],
    );

    return (
        <div className="admin-card space-y-6 rounded-2xl p-6 sm:p-8">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <Link
                        href="/access-control"
                        className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to roles & permissions
                    </Link>
                    <h1 className="mt-4 text-3xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                </div>
                <div className="rounded-lg bg-secondary p-3 text-primary">
                    <ShieldCheck className="size-5" />
                </div>
            </div>

            <Form
                action={action}
                method={method}
                className="space-y-6"
                transform={(data) => ({
                    ...data,
                    permissions: selectedPermissions,
                })}
            >
                {({ processing, errors }) => {
                    const permissionError =
                        errors.permissions ??
                        Object.entries(errors).find(([key]) =>
                            key.startsWith('permissions.'),
                        )?.[1];

                    return (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Role name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={role?.name}
                                    placeholder="project-manager"
                                    autoComplete="off"
                                    required
                                />
                                <p className="text-sm leading-6 text-muted-foreground">
                                    Use lowercase kebab-case for predictable
                                    routing and policy names.
                                </p>
                                <InputError message={errors.name} />
                            </div>

                            <div className="rounded-xl border border-border bg-background/60 p-4">
                                <div className="flex items-start justify-between gap-4">
                                    <div>
                                        <h2 className="text-sm font-semibold">
                                            Permission set
                                        </h2>
                                        <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                            Attach the capabilities this role
                                            should receive. Core permissions are
                                            protected because the boilerplate
                                            depends on them.
                                        </p>
                                    </div>
                                    <Badge variant="secondary">
                                        {selectedPermissions.length} selected
                                    </Badge>
                                </div>

                                <div className="mt-5 grid gap-3 md:grid-cols-2">
                                    {permissionOptions.map((permission) => {
                                        const checked =
                                            selectedPermissions.includes(
                                                permission.value,
                                            );

                                        return (
                                            <label
                                                key={permission.value}
                                                className="flex items-start gap-3 rounded-xl border border-border bg-card/70 p-4"
                                            >
                                                <Checkbox
                                                    checked={checked}
                                                    onCheckedChange={(
                                                        value,
                                                    ) => {
                                                        setSelectedPermissions(
                                                            (current) =>
                                                                value === true
                                                                    ? [
                                                                          ...current,
                                                                          permission.value,
                                                                      ]
                                                                    : current.filter(
                                                                          (
                                                                              item,
                                                                          ) =>
                                                                              item !==
                                                                              permission.value,
                                                                      ),
                                                        );
                                                    }}
                                                    className="mt-0.5"
                                                />
                                                <div className="min-w-0">
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="text-sm font-medium">
                                                            {permission.label}
                                                        </span>
                                                        {permission.is_protected && (
                                                            <Badge variant="outline">
                                                                <LockKeyhole className="size-3" />
                                                                Core
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                                        {permission.description}
                                                    </p>
                                                </div>
                                            </label>
                                        );
                                    })}
                                </div>

                                <InputError message={permissionError} />
                            </div>

                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                                <Button type="submit" disabled={processing}>
                                    {role ? 'Save role' : 'Create role'}
                                </Button>
                                <Link
                                    href="/access-control"
                                    className="inline-flex items-center justify-center rounded-lg border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground"
                                >
                                    Cancel
                                </Link>
                            </div>
                        </>
                    );
                }}
            </Form>
        </div>
    );
}
