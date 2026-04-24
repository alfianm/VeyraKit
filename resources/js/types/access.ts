export type AccessRole = {
    id: number;
    name: string;
    label: string;
    description: string;
    is_protected: boolean;
    users_count: number;
    permissions: string[];
    permission_count: number;
};

export type AccessPermission = {
    id: number;
    name: string;
    label: string;
    description: string;
    is_protected: boolean;
    roles_count: number;
};

export type AccessStats = {
    roles: number;
    permissions: number;
    custom_roles: number;
    custom_permissions: number;
};

export type AccessPermissionOption = {
    value: string;
    label: string;
    description: string;
    is_protected: boolean;
};

export type AccessRoleFormData = {
    id: number;
    name: string;
    permissions: string[];
};
