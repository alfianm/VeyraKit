import type { Auth } from '@/types/auth';
import type { NavGroup } from '@/types/navigation';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            adminNotifications: {
                unread: number;
            };
            menus: NavGroup[];
            [key: string]: unknown;
        };
    }
}
