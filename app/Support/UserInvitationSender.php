<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Password;

class UserInvitationSender
{
    public static function send(User $user, ?string $invitedByName = null): void
    {
        $token = Password::broker()->createToken($user);

        $user->notify(new UserInvitation($token, $invitedByName));
    }
}
