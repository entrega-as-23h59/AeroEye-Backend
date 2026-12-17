<?php

namespace App\Notifications;

use App\Enums\UserRole;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RolePromotedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public UserRole $role,
        public string $enterpriseName,
    ) {}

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
            ->subject("Foste promovido a {$this->role->label()}")
            ->greeting("Olá {$notifiable->name},")
            ->line("Foste promovido ao cargo de {$this->role->label()} da empresa {$this->enterpriseName}.")
            ->line('Podes entrar com o teu email e password de sempre.')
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
