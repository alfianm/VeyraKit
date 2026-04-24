import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AppSettingsLocalization } from '@/types';

type Props = {
    settings: AppSettingsLocalization;
};

export default function LocalizationSettings({ settings }: Props) {
    return (
        <>
            <Head title="Localization Settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Localization"
                    description="Set the default locale, timezone, date format, and currency used by the application."
                />

                <Form
                    action="/app-settings/localization"
                    method="patch"
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="locale">Locale</Label>
                                    <Input
                                        id="locale"
                                        name="locale"
                                        defaultValue={settings.locale}
                                        placeholder="en"
                                        required
                                    />
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        Example: `en`, `id`, `en_US`.
                                    </p>
                                    <InputError message={errors.locale} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="timezone">Timezone</Label>
                                    <Input
                                        id="timezone"
                                        name="timezone"
                                        defaultValue={settings.timezone}
                                        placeholder="Asia/Jakarta"
                                        required
                                    />
                                    <InputError message={errors.timezone} />
                                </div>
                            </div>

                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="date_format">
                                        Date format
                                    </Label>
                                    <Input
                                        id="date_format"
                                        name="date_format"
                                        defaultValue={settings.date_format}
                                        placeholder="d M Y"
                                        required
                                    />
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        Stored for shared formatting conventions
                                        in future modules.
                                    </p>
                                    <InputError message={errors.date_format} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="currency_code">
                                        Currency code
                                    </Label>
                                    <Input
                                        id="currency_code"
                                        name="currency_code"
                                        defaultValue={settings.currency_code}
                                        placeholder="USD"
                                        required
                                    />
                                    <InputError
                                        message={errors.currency_code}
                                    />
                                </div>
                            </div>

                            <div className="flex items-center gap-4">
                                <Button disabled={processing}>
                                    Save localization settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

LocalizationSettings.layout = {
    breadcrumbs: [
        {
            title: 'App Settings',
            href: '/app-settings/general',
        },
        {
            title: 'Localization',
            href: '/app-settings/localization',
        },
    ],
};
