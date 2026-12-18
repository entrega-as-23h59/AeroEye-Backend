<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('O teu email foi alterado')
            ->greeting("Olá {$notifiable->name},")
            ->line('O email da tua conta no AeroEye foi alterado para este endereço.')
            ->line('A partir de agora entra com este email e a tua password de sempre.')
            ->action('Entrar no AeroEye', config('app.frontend_url').'/login');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
