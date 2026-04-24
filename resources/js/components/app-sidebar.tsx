import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    BookOpen,
    CircuitBoard,
    ClipboardList,
    HeartPulse,
    History,
    Images,
    LayoutDashboard,
    Recycle,
    ScrollText,
    Settings2,
    ShieldCheck,
    TimerReset,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const footerNavItems: NavItem[] = [
    {
        title: 'Starter guide',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: CircuitBoard,
    },
    {
        title: 'Laravel docs',
        href: 'https://laravel.com/docs',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const isAdmin = auth.user?.roles?.includes('admin') ?? false;
    const canManageUsers =
        isAdmin || (auth.user?.permissions?.includes('manage users') ?? false);
    const canManageRoles =
        isAdmin || (auth.user?.permissions?.includes('manage roles') ?? false);
    const canManageAppSettings =
        isAdmin ||
        (auth.user?.permissions?.includes('manage app settings') ?? false);
    const canViewActivityLogs =
        isAdmin ||
        (auth.user?.permissions?.includes('view activity logs') ?? false);
    const canManageMedia =
        isAdmin || (auth.user?.permissions?.includes('manage media') ?? false);
    const canViewSystemHealth =
        isAdmin ||
        (auth.user?.permissions?.includes('view system health') ?? false);
    const canManageJobs =
        isAdmin || (auth.user?.permissions?.includes('manage jobs') ?? false);
    const canViewLoginHistory =
        isAdmin ||
        (auth.user?.permissions?.includes('view login history') ?? false);
    const canManageRecycleBin =
        isAdmin ||
        (auth.user?.permissions?.includes('manage recycle bin') ?? false);
    const canViewNotifications =
        isAdmin ||
        (auth.user?.permissions?.includes('view notifications') ?? false);
    const canViewReports =
        isAdmin || (auth.user?.permissions?.includes('view reports') ?? false);

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutDashboard,
        },
        ...(canManageUsers
            ? [
                  {
                      title: 'Users',
                      href: '/users',
                      icon: Users,
                  },
              ]
            : []),
        ...(canManageRoles
            ? [
                  {
                      title: 'Roles & Permissions',
                      href: '/access-control',
                      icon: ShieldCheck,
                  },
              ]
            : []),
        ...(canManageAppSettings
            ? [
                  {
                      title: 'App Settings',
                      href: '/app-settings/general',
                      icon: Settings2,
                  },
              ]
            : []),
        ...(canManageMedia
            ? [
                  {
                      title: 'Media',
                      href: '/media',
                      icon: Images,
                  },
              ]
            : []),
        ...(canViewActivityLogs
            ? [
                  {
                      title: 'Activity',
                      href: '/activity',
                      icon: History,
                  },
              ]
            : []),
        ...(canViewNotifications
            ? [
                  {
                      title: 'Notifications',
                      href: '/notifications',
                      icon: Bell,
                  },
              ]
            : []),
        ...(canViewReports
            ? [
                  {
                      title: 'Reports',
                      href: '/reports',
                      icon: ScrollText,
                  },
              ]
            : []),
        ...(canViewLoginHistory
            ? [
                  {
                      title: 'Sessions',
                      href: '/security/sessions',
                      icon: TimerReset,
                  },
              ]
            : []),
        ...(canViewSystemHealth
            ? [
                  {
                      title: 'System Health',
                      href: '/system/health',
                      icon: HeartPulse,
                  },
              ]
            : []),
        ...(canManageJobs
            ? [
                  {
                      title: 'Jobs',
                      href: '/system/jobs',
                      icon: ClipboardList,
                  },
              ]
            : []),
        ...(canManageRecycleBin
            ? [
                  {
                      title: 'Recycle Bin',
                      href: '/recycle-bin',
                      icon: Recycle,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
