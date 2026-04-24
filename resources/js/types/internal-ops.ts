import type { PaginatedCollection } from '@/types/ui';

export type HealthCheck = {
    name: string;
    status: 'healthy' | 'warning' | 'critical' | 'info';
    message: string;
    meta: Record<string, string | number | boolean | null>;
};

export type HealthEnvironment = {
    app_env: string;
    debug: boolean;
    php_version: string;
    laravel_version: string;
    timezone: string;
    queue_connection: string;
    session_driver: string;
    cache_store: string;
};

export type PendingJob = {
    id: number;
    queue: string;
    attempts: number;
    available_at: string;
    created_at: string;
};

export type FailedJob = {
    id: number;
    uuid: string;
    connection: string;
    queue: string;
    exception: string;
    failed_at: string;
};

export type FailedJobs = PaginatedCollection<FailedJob>;

export type JobStats = {
    pending: number;
    failed: number;
    batches: number;
    connection: string;
};

export type LoginEventItem = {
    id: number;
    event: string;
    guard: string | null;
    ip_address: string | null;
    user_agent: string | null;
    session_id: string | null;
    user: {
        name: string;
        email: string;
    } | null;
    created_at: string | null;
};

export type LoginEvents = PaginatedCollection<LoginEventItem>;

export type ActiveSession = {
    id: string;
    ip_address: string | null;
    user_agent: string | null;
    last_activity: string;
    is_current: boolean;
    user: {
        id: number;
        name: string;
        email: string;
    };
};

export type LoginSessionStats = {
    events: number;
    logins_today: number;
    active_sessions: number;
    unique_users: number;
};

export type TrashedUser = {
    id: number;
    name: string;
    email: string;
    deleted_at: string | null;
};

export type TrashedMedia = {
    id: number;
    original_filename: string;
    mime_type: string | null;
    size: number;
    kind: string;
    deleted_at: string | null;
};

export type RecycleBinStats = {
    users: number;
    media: number;
};

export type InternalNotificationItem = {
    id: number;
    type: string;
    title: string;
    message: string;
    severity: 'info' | 'warning' | 'error' | 'success';
    action_url: string | null;
    read_at: string | null;
    created_at: string | null;
    creator: {
        name: string;
        email: string;
    } | null;
};

export type InternalNotifications =
    PaginatedCollection<InternalNotificationItem>;

export type NotificationStats = {
    total: number;
    unread: number;
    warnings: number;
};

export type ReportSummary = {
    users: number;
    archived_users: number;
    media_assets: number;
    activity_events: number;
    logins: number;
    failed_jobs: number;
    unread_notifications: number;
};

export type ReportSeriesPoint = {
    date: string;
    total: number;
};
