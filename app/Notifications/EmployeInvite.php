<?php

namespace App\Notifications;

use App\Models\Employe;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmployeInvite extends Notification
{
    use Queueable;

    public function __construct(
        public Employe $employe,
        public string $password,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url('/login');

        return (new MailMessage)
            ->subject('Votre compte RH Sonatel a été créé')
            ->greeting("Bonjour {$this->employe->prenom},")
            ->line('Un compte vous a été créé sur la plateforme RH Sonatel.')
            ->line('Voici vos identifiants de connexion :')
            ->line("**Email :** {$notifiable->email}")
            ->line("**Mot de passe :** {$this->password}")
            ->action('Se connecter', $url)
            ->line('Nous vous recommandons de changer votre mot de passe après votre première connexion.');
    }
}
