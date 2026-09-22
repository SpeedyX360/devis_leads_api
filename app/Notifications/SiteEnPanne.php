<?php

namespace App\Notifications;

use App\Models\Site;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Courriel envoyé à chaque vérification où un site ne répond pas.
 */
class SiteEnPanne extends Notification
{
    public function __construct(
        public Site $site,
        public string $url,
        public string $panne,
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
        return (new MailMessage)
            ->subject("{$this->site->nom} ne répond pas")
            ->greeting('Bonjour,')
            ->line("Le site {$this->site->nom} ne répond pas.")
            ->line("Adresse vérifiée : {$this->url}")
            ->line("Erreur : {$this->panne}")
            ->line('Constaté le '.now('Europe/Paris')->format('d/m/Y à H:i').' (heure de Paris), après 3 essais.')
            ->salutation('La surveillance des sites');
    }
}
