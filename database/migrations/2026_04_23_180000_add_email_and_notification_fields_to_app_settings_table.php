<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_settings', function (Blueprint $table): void {
            $table->string('mail_from_name')->nullable()->after('currency_code');
            $table->string('mail_from_email')->nullable()->after('mail_from_name');
            $table->string('mail_reply_to')->nullable()->after('mail_from_email');
            $table->text('mail_footer_text')->nullable()->after('mail_reply_to');
            $table->boolean('notify_user_welcome')->default(true)->after('mail_footer_text');
            $table->boolean('notify_security_alerts')->default(true)->after('notify_user_welcome');
            $table->boolean('notify_new_user_to_admin')->default(true)->after('notify_security_alerts');
            $table->boolean('notify_weekly_digest')->default(false)->after('notify_new_user_to_admin');
        });
    }

    public function down(): void
    {
        Schema::table('app_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'mail_from_name',
                'mail_from_email',
                'mail_reply_to',
                'mail_footer_text',
                'notify_user_welcome',
                'notify_security_alerts',
                'notify_new_user_to_admin',
                'notify_weekly_digest',
            ]);
        });
    }
};
