import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AppSettingsGeneral } from '@/types';

type Props = {
    settings: AppSettingsGeneral;
};

export default function GeneralSettings({ settings }: Props) {
    return (
        <>
            <Head title="App Settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="General"
                    description="Manage the primary company and support information used across the application."
                />

                <Form
                    action="/app-settings/general"
                    method="patch"
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="app_name">
                                        Application name
                                    </Label>
                                    <Input
                                        id="app_name"
                                        name="app_name"
                                        defaultValue={settings.app_name}
                                        required
                                    />
                                    <InputError message={errors.app_name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="app_tagline">Tagline</Label>
                                    <Input
                                        id="app_tagline"
                                        name="app_tagline"
                                        defaultValue={
                                            settings.app_tagline ?? ''
                                        }
                                        placeholder="Reusable Laravel React starter"
                                    />
                                    <InputError message={errors.app_tagline} />
                                </div>
                            </div>

                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="company_name">
                                        Company name
                                    </Label>
                                    <Input
                                        id="company_name"
                                        name="company_name"
                                        defaultValue={
                                            settings.company_name ?? ''
                                        }
                                    />
                                    <InputError message={errors.company_name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="support_email">
                                        Support email
                                    </Label>
                                    <Input
                                        id="support_email"
                                        type="email"
                                        name="support_email"
                                        defaultValue={
                                            settings.support_email ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.support_email}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="support_phone">
                                        Support phone
                                    </Label>
                                    <Input
                                        id="support_phone"
                                        name="support_phone"
                                        defaultValue={
                                            settings.support_phone ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.support_phone}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="company_address">
                                        Company address
                                    </Label>
                                    <textarea
                                        id="company_address"
                                        name="company_address"
                                        defaultValue={
                                            settings.company_address ?? ''
                                        }
                                        className="min-h-28 rounded-xl border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    />
                                    <InputError
                                        message={errors.company_address}
                                    />
                                </div>
                            </div>

                            <div className="flex items-center gap-4">
                                <Button disabled={processing}>
                                    Save general settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

GeneralSettings.layout = {
    breadcrumbs: [
        {
            title: 'App Settings',
            href: '/app-settings/general',
        },
        {
            title: 'General',
            href: '/app-settings/general',
        },
    ],
};
