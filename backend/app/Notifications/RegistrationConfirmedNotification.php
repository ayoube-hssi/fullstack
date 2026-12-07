<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationConfirmedNotification extends Notification
{
    public function __construct(public int $registrationId) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $registration = Registration::query()->with('event')->findOrFail($this->registrationId);
        $event = $registration->event;

        return (new MailMessage)
            ->subject('Inscription confirmée : '.$event->title)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Votre inscription est confirmée.')
            ->line('Événement : '.$event->title)
            ->line('Date : '.$event->starts_at->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH[h]mm'))
            ->line('Lieu : '.$event->location)
            ->action('Voir mes inscriptions', rtrim((string) config('app.frontend_url', config('app.url')), '/').'/mes-inscriptions')
            ->line('Merci d\'utiliser '.config('app.name').'.');
    }
}
