<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationCodeNotification extends Notification
{
    use Queueable;

    public function __construct(public string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Code de vérification SchollFollow')
            ->greeting('Vérification de votre adresse email')
            ->line("Votre code de vérification est : {$this->code}")
            ->line('Ce code expire dans 10 minutes. Vous avez au maximum 5 tentatives.');
    }
}
