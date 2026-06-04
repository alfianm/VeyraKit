import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppLayout from '@/layouts/app-layout';
import AppSettingsLayout from '@/layouts/app-settings/layout';
import AuthLayout from '@/layouts/auth-layout';
import SettingsLayout from '@/layouts/settings/layout';

const fallbackAppName = import.meta.env.VITE_APP_NAME || 'Azure Blueprint';

createInertiaApp({
    title: (title) => {
        const appName =
            document
                .querySelector('meta[name="app-name"]')
                ?.getAttribute('content') || fallbackAppName;

        return title ? `${title} - ${appName}` : appName;
    },
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
            case name === 'docs/show':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('app-settings/'):
                return [AppLayout, AppSettingsLayout];
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#2563EB',
    },
});

// This will set light / dark mode on load...
initializeTheme();
