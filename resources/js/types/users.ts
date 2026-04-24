import type { PaginatedCollection } from '@/types/ui';

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    role: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
};

export type RoleOption = {
    value: string;
    label: string;
    description: string;
};

export type PaginatedUsers = PaginatedCollection<ManagedUser>;

export type UserStats = {
    total: number;
    admins: number;
    verified: number;
};

export type UserFormData = {
    id: number;
    name: string;
    email: string;
    role: string;
};
