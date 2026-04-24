import { Form, Link } from '@inertiajs/react';
import { ArrowLeft, MailPlus, ShieldCheck, UserPlus } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index, update } from '@/routes/users';
import type { RoleOption, UserFormData } from '@/types';

type Props = {
    user?: UserFormData;
    roleOptions: RoleOption[];
    title: string;
    description: string;
    sendInvitationDefault?: boolean;
};

export default function UserForm({
    user,
    roleOptions,
    title,
    description,
    sendInvitationDefault = true,
}: Props) {
    const isEditing = Boolean(user);
    const [role, setRole] = useState<string>(
        user?.role ?? roleOptions[0]?.value ?? 'user',
    );
    const [sendInvitation, setSendInvitation] = useState<boolean>(
        !isEditing && sendInvitationDefault,
    );
    const formDefinition = user ? update.form(user.id) : create.form();
    const selectedRole = roleOptions.find((option) => option.value === role);

    return (
        <div className="admin-card space-y-6 rounded-2xl p-6 sm:p-8">
            <div className="flex items-start justify-between gap-4">
                <div>
                    <Link
                        href={index()}
                        className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to users
                    </Link>
                    <h1 className="mt-4 text-3xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-2 text-sm leading-6 text-muted-foreground">
                        {description}
                    </p>
                </div>
                <div className="rounded-lg bg-secondary p-3 text-primary">
                    {isEditing ? (
                        <ShieldCheck className="size-5" />
                    ) : (
                        <UserPlus className="size-5" />
                    )}
                </div>
            </div>

            <Form
                {...formDefinition}
                resetOnSuccess={['password', 'password_confirmation']}
                className="space-y-6"
            >
                {({ processing, errors }) => (
                    <>
                        {!isEditing && (
                            <label className="admin-panel flex items-start gap-4 rounded-xl p-4">
                                <input
                                    type="hidden"
                                    name="send_invitation"
                                    value={sendInvitation ? '1' : '0'}
                                />
                                <input
                                    type="checkbox"
                                    checked={sendInvitation}
                                    onChange={(event) =>
                                        setSendInvitation(event.target.checked)
                                    }
                                    className="mt-1 size-4 rounded border-border text-primary focus:ring-primary"
                                />
                                <div className="flex items-start gap-3">
                                    <div className="rounded-lg bg-secondary p-2 text-primary">
                                        <MailPlus className="size-4" />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <p className="text-sm font-medium">
                                            Send invitation email
                                        </p>
                                        <p className="text-sm leading-6 text-muted-foreground">
                                            The user receives a secure link to
                                            set their own password.
                                        </p>
                                    </div>
                                </div>
                            </label>
                        )}

                        <div className="grid gap-6 md:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name}
                                    placeholder="Full name"
                                    autoComplete="name"
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={user?.email}
                                    placeholder="email@example.com"
                                    autoComplete="email"
                                    required
                                />
                                <InputError message={errors.email} />
                            </div>
                        </div>

                        {(isEditing || !sendInvitation) && (
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        {isEditing
                                            ? 'New password'
                                            : 'Password'}
                                    </Label>
                                    <Input
                                        id="password"
                                        name="password"
                                        type="password"
                                        placeholder={
                                            isEditing
                                                ? 'Leave blank to keep current password'
                                                : 'Create a password'
                                        }
                                        autoComplete="new-password"
                                        required={!isEditing && !sendInvitation}
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        Confirm password
                                    </Label>
                                    <Input
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        type="password"
                                        placeholder="Repeat password"
                                        autoComplete="new-password"
                                        required={!isEditing && !sendInvitation}
                                    />
                                    <InputError
                                        message={
                                            errors.password_confirmation
                                        }
                                    />
                                </div>
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="role">Role</Label>
                            <select
                                id="role"
                                name="role"
                                value={role}
                                onChange={(event) =>
                                    setRole(event.target.value)
                                }
                                className="h-11 rounded-xl border border-input bg-background px-3 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                {roleOptions.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                            <div className="rounded-xl border border-border bg-background/60 p-4">
                                <div className="flex items-start gap-3">
                                    <div className="rounded-lg bg-secondary p-2 text-primary">
                                        <ShieldCheck className="size-4" />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <p className="text-sm font-medium">
                                            {selectedRole?.label ?? 'Role'}
                                        </p>
                                        <p className="text-sm leading-6 text-muted-foreground">
                                            {selectedRole?.description}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <InputError message={errors.role} />
                        </div>

                        <div className="rounded-xl border border-border bg-background/60 p-4">
                            <div className="grid gap-1.5">
                                <p className="text-sm font-medium">
                                    {sendInvitation && !isEditing
                                        ? 'Invitation handling'
                                        : 'Password handling'}
                                </p>
                                <p className="text-sm leading-6 text-muted-foreground">
                                    {isEditing
                                        ? 'Leave the password fields empty if this account should keep its current password.'
                                        : sendInvitation
                                          ? 'A temporary credential is generated only so the account can receive a password setup link.'
                                          : 'Set a strong password for the new account. The seeded admin credentials can be customized from the environment variables.'}
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <Button type="submit" disabled={processing}>
                                {isEditing ? 'Save changes' : 'Create user'}
                            </Button>
                            <Link
                                href={index()}
                                className="inline-flex items-center justify-center rounded-lg border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground"
                            >
                                Cancel
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}
