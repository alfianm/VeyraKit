import { Head } from '@inertiajs/react';
import RoleForm from '@/pages/access/role-form';
import type { AccessPermissionOption } from '@/types';

type Props = {
    permissionOptions: AccessPermissionOption[];
};

export default function CreateRole({ permissionOptions }: Props) {
    return (
        <>
            <Head title="Create role" />
            <RoleForm
                action="/access-control/roles"
                method="post"
                permissionOptions={permissionOptions}
                title="Create role"
                description="Add a custom role and define the permission boundaries that should travel with it."
            />
        </>
    );
}

CreateRole.layout = {
    breadcrumbs: [
        {
            title: 'Roles & Permissions',
            href: '/access-control',
        },
        {
            title: 'Create role',
            href: '/access-control/roles/create',
        },
    ],
};
