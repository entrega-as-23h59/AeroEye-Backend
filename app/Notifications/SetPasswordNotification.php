<?php

namespace App\Notifications;

use App\Enums\UserRole;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Arr;

class SetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $factoryNames
     */
    public function __construct(
        public string $token,
        public ?UserRole $role = null,
        public ?string $enterpriseName = null,
        public array $factoryNames = [],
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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = config('app.frontend_url').'/set-password?'.http_build_query([
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

        $expiresInHours = config('auth.passwords.invites.expire') / 60;

        return (new MailMessage)
            ->subject('Define a tua password')
            ->greeting("Olá {$notifiable->name},")
            ->line('Foi criada uma conta para ti no AeroEye.')
            ->when($this->invitationLine(), fn (MailMessage $message, string $line) => $message->line($line))
            ->action('Definir password', $url)
            ->line("Este link expira em {$expiresInHours} horas.");
    }

    public function invitationLine(): ?string
    {
        if ($this->role === null || $this->enterpriseName === null) {
            return null;
        }

        $line = "Foste convidado para desempenhar o cargo de {$this->role->label()}";

        if ($this->factoryNames === []) {
            return "{$line} na empresa {$this->enterpriseName}.";
        }

        $factories = Arr::join($this->factoryNames, ', ', ' e ');

        return "{$line} das fábricas {$factories}, pertencentes à empresa {$this->enterpriseName}.";
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
