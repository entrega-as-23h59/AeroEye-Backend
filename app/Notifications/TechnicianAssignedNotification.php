<?php

namespace App\Notifications;

use App\Models\Anomaly;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TechnicianAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Anomaly $anomaly,
        public string $assignerName,
        public string $token,
        public bool $isNewAccount,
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
        $factory = $this->anomaly->history?->machine?->belongsToFactory;

        $message = (new MailMessage)
            ->subject('AeroEye - Foi-lhe atribuída uma anomalia')
            ->greeting("Olá {$notifiable->name},")
            ->line("{$this->assignerName} convidou-o para resolver a anomalia de {$this->anomaly->type->value} na fábrica {$factory?->name} da empresa {$factory?->enterprise?->name}.");

        $query = http_build_query([
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        if ($this->isNewAccount) {
            $expiresInHours = config('auth.passwords.invites.expire') / 60;

            return $message
                ->line('Bem-vindo ao AeroEye! Crie a sua conta para aceder à sua anomalia.')
                ->action('Criar conta', config('app.frontend_url').'/set-password?'.$query)
                ->line("Este link expira em {$expiresInHours} horas.");
        }

        $expiresInMinutes = config('auth.passwords.users.expire');

        return $message
            ->line('Pode entrar com o seu email e password.')
            ->line('Se já não se lembra da password, pode redefini-la aqui:')
            ->action('Redefinir password', config('app.frontend_url').'/reset-password?'.$query)
            ->line("Este link expira em {$expiresInMinutes} minutos.");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
