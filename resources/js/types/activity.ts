import type { PaginatedCollection } from '@/types/ui';

export type ActivityActor = {
    name: string;
    email: string;
} | null;

export type ActivityItem = {
    id: number;
    category: string;
    event: string;
    description: string;
    subject_label: string | null;
    actor: ActivityActor;
    properties: Record<string, unknown>;
    created_at: string | null;
};

export type PaginatedActivities = PaginatedCollection<ActivityItem>;

export type ActivityStats = {
    total: number;
    today: number;
    last_7_days: number;
    actors: number;
};
