<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Email de réinitialisation du mot de passe en français (cliente).
 */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        // Vue maison entièrement en français (la vue Markdown de Laravel contient
        // des textes anglais non traduits).
        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe MIXORA')
            ->view('mail.reset-password', [
                'url' => $this->resetUrl($notifiable),
                'user' => $notifiable,
            ]);
    }
}
