import type { PaginatedCollection } from '@/types/ui';

export type Product = {
    id: number;
    name: string;
    created_at: string | null;
    updated_at: string | null;
};

export type PaginatedProducts = PaginatedCollection<Product>;
