import { Head } from '@inertiajs/react';
import RoleForm from '@/pages/access/role-form';
import type { AccessPermissionOption, AccessRoleFormData } from '@/types';

type Props = {
    role: AccessRoleFormData;
    permissionOptions: AccessPermissionOption[];
};

export default function EditRole({ role, permissionOptions }: Props) {
    return (
        <>
            <Head title={`Edit ${role.name}`} />
            <RoleForm
                action={`/access-control/roles/${role.id}`}
                method="patch"
                permissionOptions={permissionOptions}
                role={role}
                title={`Edit ${role.name}`}
                description="Update the role name and permission scope without changing the protected system roles."
            />
        </>
    );
}

EditRole.layout = {
    breadcrumbs: [
        {
            title: 'Roles & Permissions',
            href: '/access-control',
        },
        {
            title: 'Edit role',
            href: '/access-control',
        },
    ],
};
