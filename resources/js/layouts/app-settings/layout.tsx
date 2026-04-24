import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'General',
        href: '/app-settings/general',
        icon: null,
    },
    {
        title: 'Branding',
        href: '/app-settings/branding',
        icon: null,
    },
    {
        title: 'Localization',
        href: '/app-settings/localization',
        icon: null,
    },
    {
        title: 'Email',
        href: '/app-settings/email',
        icon: null,
    },
    {
        title: 'Notifications',
        href: '/app-settings/notifications',
        icon: null,
    },
];

export default function AppSettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    return (
        <div className="px-4 py-6 sm:px-6 lg:px-8">
            <Heading
                title="App Settings"
                description="Manage global company, branding, localization, mail, and notification preferences"
            />

            <div className="admin-card flex flex-col gap-6 rounded-2xl p-4 sm:p-6 lg:flex-row lg:gap-10">
                <aside className="w-full max-w-xl lg:w-56">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="App Settings"
                    >
                        {sidebarNavItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-secondary text-secondary-foreground':
                                        isCurrentOrParentUrl(item.href),
                                })}
                            >
                                <Link href={item.href}>{item.title}</Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-3xl">
                    <section className="admin-panel max-w-3xl space-y-12 rounded-xl p-5">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
