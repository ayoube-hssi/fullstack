<?php

namespace App\Console\Commands;

use App\Jobs\SendEventReminder;
use Illuminate\Console\Command;

class SendEventRemindersCommand extends Command
{
    protected $signature = 'events:send-reminders {--date= : Date cible (Y-m-d) pour les rappels} {--sync : Exécuter immédiatement sans passer par la file}';

    protected $description = 'Envoie les rappels J-1 aux participants des événements publiés.';

    public function handle(): int
    {
        $date = $this->option('date');
        $job = new SendEventReminder(is_string($date) && $date !== '' ? $date : null);

        if ($this->option('sync')) {
            dispatch_sync($job);
            $this->info('Rappels événements envoyés (mode synchrone).');

            return self::SUCCESS;
        }

        dispatch($job);
        $this->info('Tâche de rappel des événements dispatchée.');

        return self::SUCCESS;
    }
}
