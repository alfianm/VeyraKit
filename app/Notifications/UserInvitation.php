<?php

namespace App\Notifications;

use App\Models\AppSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInvitation extends Notification
{
    use Queueable;

    public function __construct(
        public string $token,
        public ?string $invitedByName = null,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = AppSetting::shared();
        $appName = $settings['general']['app_name'] ?? config('app.name');
        $resetUrl = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
        $expiryMinutes = (int) config('auth.passwords.users.expire', 60);

        $message = (new MailMessage)
            ->subject("You're invited to {$appName}")
            ->greeting("You're invited to {$appName}")
            ->line($this->invitedByName
                ? "{$this->invitedByName} created an account for you."
                : 'An account has been created for you.')
            ->line('Set your password to finish activating your account.')
            ->action('Set password', $resetUrl)
            ->line("This invitation link expires in {$expiryMinutes} minutes.");

        if (! empty($settings['email']['mail_footer_text'])) {
            $message->line($settings['email']['mail_footer_text']);
        }

        return $message;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'token' => $this->token,
            'invited_by_name' => $this->invitedByName,
        ];
    }
}
