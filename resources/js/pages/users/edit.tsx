import { Head } from '@inertiajs/react';
import UserForm from '@/pages/users/form';
import { index as usersIndex } from '@/routes/users';
import type { RoleOption, UserFormData } from '@/types';

type Props = {
    user: UserFormData;
    roleOptions: RoleOption[];
};

export default function EditUser({ user, roleOptions }: Props) {
    return (
        <>
            <Head title={`Edit ${user.name}`} />
            <UserForm
                user={user}
                roleOptions={roleOptions}
                title={`Edit ${user.name}`}
                description="Update the account details, password, and assigned role."
            />
        </>
    );
}

EditUser.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: usersIndex(),
        },
        {
            title: 'Edit user',
            href: usersIndex(),
        },
    ],
};
