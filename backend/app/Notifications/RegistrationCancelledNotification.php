<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationCancelledNotification extends Notification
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

        $message = (new MailMessage)
            ->subject('Inscription annulée : '.$event->title)
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Votre inscription a bien été annulée.')
            ->line('Événement : '.$event->title)
            ->line('Date : '.$event->starts_at->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH[h]mm'))
            ->line('Lieu : '.$event->location);

        if (filled($registration->cancellation_reason)) {
            $message->line('Motif : '.$registration->cancellation_reason);
        }

        return $message
            ->action('Voir les événements', rtrim((string) config('app.frontend_url', config('app.url')), '/').'/evenements')
            ->line('Merci d\'utiliser '.config('app.name').'.');
    }
}
