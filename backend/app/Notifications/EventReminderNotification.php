<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReminderNotification extends Notification
{
    public function __construct(public int $eventId) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = Event::query()->findOrFail($this->eventId);

        return (new MailMessage)
            ->subject('Rappel : '.$event->title.' a lieu demain')
            ->greeting('Bonjour '.$notifiable->name.',')
            ->line('Petit rappel : votre événement a lieu demain.')
            ->line('Événement : '.$event->title)
            ->line('Date : '.$event->starts_at->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH[h]mm'))
            ->line('Lieu : '.$event->location)
            ->action('Voir l\'événement', rtrim((string) config('app.frontend_url', config('app.url')), '/').'/evenements/'.$event->slug)
            ->line('À très bientôt.');
    }
}
