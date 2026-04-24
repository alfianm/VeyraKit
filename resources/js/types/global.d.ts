import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            adminNotifications: {
                unread: number;
            };
            [key: string]: unknown;
        };
    }
}
