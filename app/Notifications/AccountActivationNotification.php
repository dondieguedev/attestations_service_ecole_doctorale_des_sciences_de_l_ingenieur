<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountActivationNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $code, private readonly string $role)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $roleLabels = [
            'administrateur' => 'Administrateur',
            'directeur' => 'Directeur',
            'directeur_adjoint' => 'Directeur adjoint',
            'secretaire' => 'Secrétaire',
            'signataire' => 'Signataire',
        ];

        $data = [
            'name' => $notifiable->name,
            'role' => $roleLabels[$this->role] ?? ucfirst(str_replace('_', ' ', $this->role)),
            'code' => $this->code,
            'activationUrl' => route('account.activate', absolute: true),
        ];

        return (new MailMessage)
            ->subject('Activation de votre compte - ED-SDI Attestation Service')
            ->view([
                'html' => 'mail.account-activation',
                'text' => 'mail.account-activation-text',
            ], $data);
    }
}
