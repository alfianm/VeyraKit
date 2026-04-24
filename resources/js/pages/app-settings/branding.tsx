import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AppSettingsBranding } from '@/types';

type Props = {
    settings: AppSettingsBranding;
};

export default function BrandingSettings({ settings }: Props) {
    return (
        <>
            <Head title="Branding Settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Branding"
                    description="Define the brand identifiers shown in the admin shell, welcome page, and browser tab."
                />

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-background/60 p-4">
                    <div>
                        <p className="text-sm font-medium">
                            Need upload-ready assets?
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Use the media library to upload logos and favicons,
                            then paste the generated `/storage/...` URL here.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/media">Open media library</Link>
                    </Button>
                </div>

                <Form
                    action="/app-settings/branding"
                    method="patch"
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="app_short_name">
                                        Short name
                                    </Label>
                                    <Input
                                        id="app_short_name"
                                        name="app_short_name"
                                        defaultValue={
                                            settings.app_short_name ?? ''
                                        }
                                        placeholder="AB"
                                    />
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        Used when no logo image is available.
                                    </p>
                                    <InputError
                                        message={errors.app_short_name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="logo_url">Logo URL</Label>
                                    <Input
                                        id="logo_url"
                                        name="logo_url"
                                        defaultValue={settings.logo_url ?? ''}
                                        placeholder="https://example.com/logo.png"
                                    />
                                    <p className="text-sm leading-6 text-muted-foreground">
                                        Can be a public URL or a local path like
                                        `/storage/logo.png`.
                                    </p>
                                    <InputError message={errors.logo_url} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="favicon_url">Favicon URL</Label>
                                <Input
                                    id="favicon_url"
                                    name="favicon_url"
                                    defaultValue={settings.favicon_url ?? ''}
                                    placeholder="https://example.com/favicon.png"
                                />
                                <p className="text-sm leading-6 text-muted-foreground">
                                    Used in the browser tab and as the Apple
                                    touch icon if provided.
                                </p>
                                <InputError message={errors.favicon_url} />
                            </div>

                            <div className="rounded-xl border border-border bg-background/60 p-4">
                                <p className="text-sm font-medium">Preview</p>
                                <div className="mt-4 flex items-center gap-3">
                                    <div className="grid size-12 place-items-center rounded-xl bg-primary text-sm font-bold text-primary-foreground">
                                        {settings.logo_url ? (
                                            <img
                                                src={settings.logo_url}
                                                alt="Logo preview"
                                                className="size-10 rounded-lg object-cover"
                                            />
                                        ) : (
                                            settings.app_short_name || 'AB'
                                        )}
                                    </div>
                                    <div>
                                        <p className="text-sm font-semibold">
                                            {settings.app_short_name ||
                                                'Brand preview'}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            Logo and favicon update after save
                                            and reload.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div className="flex items-center gap-4">
                                <Button disabled={processing}>
                                    Save branding settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

BrandingSettings.layout = {
    breadcrumbs: [
        {
            title: 'App Settings',
            href: '/app-settings/general',
        },
        {
            title: 'Branding',
            href: '/app-settings/branding',
        },
    ],
};
