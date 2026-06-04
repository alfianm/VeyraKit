<?php

namespace App\Support\Builder;

use App\Support\Access;

class CoreMenuRegistry
{
    public static function definitions(): array
    {
        return [
            [
                'label' => 'Overview',
                'order' => 10,
                'children' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'LayoutDashboard',
                        'route_name' => 'dashboard',
                        'permission' => Access::PERMISSION_VIEW_DASHBOARD,
                        'order' => 10,
                    ],
                    [
                        'label' => 'Documentation',
                        'icon' => 'LifeBuoy',
                        'route_name' => 'admin.docs.index',
                        'order' => 20,
                    ],
                ],
            ],
            [
                'label' => 'Builder',
                'order' => 20,
                'children' => [
                    [
                        'label' => 'CRUD Builder',
                        'icon' => 'WandSparkles',
                        'route_name' => 'builder.index',
                        'permission' => Access::PERMISSION_MANAGE_BUILDER,
                        'order' => 10,
                    ],
                    [
                        'label' => 'Menu Builder',
                        'icon' => 'PanelsTopLeft',
                        'route_name' => 'builder.menus.index',
                        'permission' => Access::PERMISSION_MANAGE_BUILDER,
                        'order' => 20,
                    ],
                ],
            ],
            [
                'label' => 'Access Control',
                'order' => 30,
                'children' => [
                    [
                        'label' => 'Users',
                        'icon' => 'Users',
                        'route_name' => 'users.index',
                        'permission' => Access::PERMISSION_MANAGE_USERS,
                        'order' => 10,
                    ],
                    [
                        'label' => 'Roles & Permissions',
                        'icon' => 'ShieldCheck',
                        'route_name' => 'access.index',
                        'permission' => Access::PERMISSION_MANAGE_ROLES,
                        'order' => 20,
                    ],
                ],
            ],
            [
                'label' => 'Management',
                'order' => 40,
                'children' => [
                    [
                        'label' => 'Media',
                        'icon' => 'Images',
                        'route_name' => 'media.index',
                        'permission' => Access::PERMISSION_MANAGE_MEDIA,
                        'order' => 10,
                    ],
                    [
                        'label' => 'Notifications',
                        'icon' => 'Bell',
                        'route_name' => 'notifications.index',
                        'permission' => Access::PERMISSION_VIEW_NOTIFICATIONS,
                        'order' => 20,
                    ],
                    [
                        'label' => 'Reports',
                        'icon' => 'ScrollText',
                        'route_name' => 'reports.index',
                        'permission' => Access::PERMISSION_VIEW_REPORTS,
                        'order' => 30,
                    ],
                ],
            ],
            [
                'label' => 'System',
                'order' => 50,
                'children' => [
                    [
                        'label' => 'Activity',
                        'icon' => 'History',
                        'route_name' => 'activity.index',
                        'permission' => Access::PERMISSION_VIEW_ACTIVITY_LOGS,
                        'order' => 10,
                    ],
                    [
                        'label' => 'Sessions',
                        'icon' => 'TimerReset',
                        'route_name' => 'security.sessions.index',
                        'permission' => Access::PERMISSION_VIEW_LOGIN_HISTORY,
                        'order' => 20,
                    ],
                    [
                        'label' => 'System Health',
                        'icon' => 'HeartPulse',
                        'route_name' => 'system.health',
                        'permission' => Access::PERMISSION_VIEW_SYSTEM_HEALTH,
                        'order' => 30,
                    ],
                    [
                        'label' => 'Jobs',
                        'icon' => 'ClipboardList',
                        'route_name' => 'system.jobs.index',
                        'permission' => Access::PERMISSION_MANAGE_JOBS,
                        'order' => 40,
                    ],
                    [
                        'label' => 'Recycle Bin',
                        'icon' => 'Recycle',
                        'route_name' => 'recycle-bin.index',
                        'permission' => Access::PERMISSION_MANAGE_RECYCLE_BIN,
                        'order' => 50,
                    ],
                ],
            ],
            [
                'label' => 'Settings',
                'order' => 60,
                'children' => [
                    [
                        'label' => 'App Settings',
                        'icon' => 'Settings2',
                        'route_name' => 'app-settings.general.edit',
                        'permission' => Access::PERMISSION_MANAGE_APP_SETTINGS,
                        'order' => 10,
                    ],
                ],
            ],
        ];
    }
}
