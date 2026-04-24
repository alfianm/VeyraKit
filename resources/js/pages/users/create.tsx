import { Head } from '@inertiajs/react';
import UserForm from '@/pages/users/form';
import { create as createUserRoute, index as usersIndex } from '@/routes/users';
import type { RoleOption } from '@/types';

type Props = {
    roleOptions: RoleOption[];
    sendInvitationDefault: boolean;
};

export default function CreateUser({
    roleOptions,
    sendInvitationDefault,
}: Props) {
    return (
        <>
            <Head title="Create user" />
            <UserForm
                roleOptions={roleOptions}
                sendInvitationDefault={sendInvitationDefault}
                title="Create user"
                description="Add a new account and assign the role that matches its responsibilities."
            />
        </>
    );
}

CreateUser.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: usersIndex(),
        },
        {
            title: 'Create user',
            href: createUserRoute(),
        },
    ],
};
