import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { AppSettingsEmail } from '@/types';

type Props = {
    settings: AppSettingsEmail;
};

export default function EmailSettings({ settings }: Props) {
    return (
        <>
            <Head title="Email Settings" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Email"
                    description="Set the default sender identity and footer copy used by future transactional emails."
                />

                <Form
                    action="/app-settings/email"
                    method="patch"
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="mail_from_name">
                                        Sender name
                                    </Label>
                                    <Input
                                        id="mail_from_name"
                                        name="mail_from_name"
                                        defaultValue={
                                            settings.mail_from_name ?? ''
                                        }
                                        placeholder="Azure Blueprint"
                                    />
                                    <InputError
                                        message={errors.mail_from_name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="mail_from_email">
                                        Sender email
                                    </Label>
                                    <Input
                                        id="mail_from_email"
                                        type="email"
                                        name="mail_from_email"
                                        defaultValue={
                                            settings.mail_from_email ?? ''
                                        }
                                        placeholder="hello@example.com"
                                    />
                                    <InputError
                                        message={errors.mail_from_email}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="mail_reply_to">
                                        Reply-to email
                                    </Label>
                                    <Input
                                        id="mail_reply_to"
                                        type="email"
                                        name="mail_reply_to"
                                        defaultValue={
                                            settings.mail_reply_to ?? ''
                                        }
                                        placeholder="support@example.com"
                                    />
                                    <InputError
                                        message={errors.mail_reply_to}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="mail_footer_text">
                                        Footer note
                                    </Label>
                                    <textarea
                                        id="mail_footer_text"
                                        name="mail_footer_text"
                                        defaultValue={
                                            settings.mail_footer_text ?? ''
                                        }
                                        className="min-h-28 rounded-xl border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                        placeholder="Sent from the application control panel."
                                    />
                                    <InputError
                                        message={errors.mail_footer_text}
                                    />
                                </div>
                            </div>

                            <div className="flex items-center gap-4">
                                <Button disabled={processing}>
                                    Save email settings
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

EmailSettings.layout = {
    breadcrumbs: [
        {
            title: 'App Settings',
            href: '/app-settings/general',
        },
        {
            title: 'Email',
            href: '/app-settings/email',
        },
    ],
};
