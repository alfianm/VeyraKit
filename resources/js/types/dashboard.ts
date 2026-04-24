export type DashboardStats = {
    users: number | null;
    roles: number | null;
    permissions: number | null;
    media_assets: number | null;
    activity_last_7_days: number | null;
    failed_jobs: number | null;
    unread_notifications: number | null;
};

export type DashboardQuickAction = {
    title: string;
    description: string;
    href: string;
};

export type DashboardActivity = {
    id: number;
    description: string;
    category: string;
    event: string;
    subject_label: string | null;
    actor: string;
    created_at: string | null;
};

export type DashboardStatus = {
    label: string;
    value: string;
    description: string;
};
