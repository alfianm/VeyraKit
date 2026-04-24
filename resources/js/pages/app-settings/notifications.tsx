import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import type { AppSettingsNotifications } from '@/types';

type Props = {
    settings: AppSettingsNotifications;
};

const notificationItems = [
    {
        key: 'notify_user_welcome',
        title: 'Welcome email for new users',
        description:
            'Use when new accounts should receive onboarding guidance right after creation or registration.',
    },
    {
        key: 'notify_security_alerts',
        title: 'Security alerts',
        description:
            'Recommended for password resets, 2FA changes, and other security-sensitive events.',
    },
    {
        key: 'notify_new_user_to_admin',
        title: 'Admin alert for new users',
        description:
            'Useful when internal teams should know whenever a new member or client account is added.',
    },
    {
        key: 'notify_weekly_digest',
        title: 'Weekly admin digest',
        description:
            'A lightweight summary channel for reporting modules or operational updates later on.',
    },
] as const;

export default function NotificationSettings({ settings }: Props) {
    return (
        <>
            <Head title="Notification Settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Notifications"
                    description="Choose which system-level notifications should be enabled by default across the application."
                />

                <Form
                    action="/app-settings/notifications"
                    method="patch"
                    className="space-y-4"
                >
                    {({ processing }) => (
                        <>
                            {notificationItems.map((item) => (
                                <label
                                    key={item.key}
                                    className="admin-panel flex items-start gap-4 rounded-xl p-4"
                                >
                                    <input
                                        type="hidden"
                                        name={item.key}
                                        value="0"
                                    />
                                    <input
                                        type="checkbox"
                                        name={item.key}
                                        value="1"
                                        defaultChecked={settings[item.key]}
                                        className="mt-1 size-4 rounded border-border text-primary focus:ring-primary"
                                    />
                                    <div>
                                        <p className="text-sm font-medium">
                                            {item.title}
                                        </p>
                                        <p className="mt-1 text-sm leading-6 text-muted-foreground">
                                            {item.description}
                                        </p>
                                    </div>
                                </label>
                            ))}

                            <div className="flex items-center gap-4">
                                <Button disabled={processing}>
                                    Save notification settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

NotificationSettings.layout = {
    breadcrumbs: [
        {
            title: 'App Settings',
            href: '/app-settings/general',
        },
        {
            title: 'Notifications',
            href: '/app-settings/notifications',
        },
    ],
};
