<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PlatformNotification extends Notification
{
    use Queueable;

    /** @param array<string, mixed> $data
     *  @param array<int, string> $channels
     */
    public function __construct(private readonly array $data, private readonly array $channels)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $channels = [];
        if (in_array('internal', $this->channels, true)) {
            $channels[] = 'database';
        }
        if (in_array('email', $this->channels, true)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return $this->data;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject((string) ($this->data['title'] ?? 'Notification SchollFollow'))
            ->greeting((string) ($this->data['title'] ?? 'Bonjour'))
            ->line((string) ($this->data['message'] ?? $this->data['body'] ?? 'Vous avez une nouvelle notification.'));

        if (isset($this->data['action_url'])) {
            $mail->action('Consulter', $this->data['action_url']);
        }

        return $mail;
    }
}
