export type AppSettingsGeneral = {
    app_name: string;
    app_tagline: string | null;
    company_name: string | null;
    support_email: string | null;
    support_phone: string | null;
    company_address: string | null;
};

export type AppSettingsBranding = {
    app_short_name: string | null;
    logo_url: string | null;
    favicon_url: string | null;
};

export type AppSettingsLocalization = {
    locale: string;
    timezone: string;
    date_format: string;
    currency_code: string;
};

export type AppSettingsEmail = {
    mail_from_name: string | null;
    mail_from_email: string | null;
    mail_reply_to: string | null;
    mail_footer_text: string | null;
};

export type AppSettingsNotifications = {
    notify_user_welcome: boolean;
    notify_security_alerts: boolean;
    notify_new_user_to_admin: boolean;
    notify_weekly_digest: boolean;
};

export type SharedAppSettings = {
    general: AppSettingsGeneral;
    branding: AppSettingsBranding;
    localization: AppSettingsLocalization;
    email: AppSettingsEmail;
    notifications: AppSettingsNotifications;
};
