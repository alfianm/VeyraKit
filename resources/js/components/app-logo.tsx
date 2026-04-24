import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import type { SharedAppSettings } from '@/types';

export default function AppLogo() {
    const { appSettings } = usePage().props as {
        appSettings?: SharedAppSettings;
    };
    const logoUrl = appSettings?.branding.logo_url;
    const appName = appSettings?.general.app_name || 'Admin Template';
    const shortName =
        appSettings?.branding.app_short_name ||
        appName
            .split(' ')
            .map((part) => part[0])
            .slice(0, 2)
            .join('')
            .toUpperCase();
    const tagline = appSettings?.general.app_tagline || 'Laravel React starter';

    return (
        <>
            <div className="flex aspect-square size-9 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground shadow-sm">
                {logoUrl ? (
                    <img
                        src={logoUrl}
                        alt={appName}
                        className="size-7 rounded-md object-cover"
                    />
                ) : shortName.length <= 3 ? (
                    <span className="text-sm font-bold uppercase">
                        {shortName}
                    </span>
                ) : (
                    <AppLogoIcon className="size-6" />
                )}
            </div>
            <div className="ml-2 grid flex-1 text-left text-sm leading-tight">
                <span className="truncate text-base font-semibold tracking-tight">
                    {appName}
                </span>
                <span className="truncate text-[0.65rem] font-semibold tracking-[0.18em] text-sidebar-foreground/55 uppercase">
                    {tagline}
                </span>
            </div>
        </>
    );
}
