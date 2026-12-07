<?php

namespace App\Console\Commands;

use App\Jobs\ReconcileEventCapacityJob;
use Illuminate\Console\Command;

class ReconcileEventCapacityCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'events:reconcile-capacity {--sync : Exécuter immédiatement sans passer par la file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Réconcilie le compteur reserved_count avec les inscriptions confirmées.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('sync')) {
            ReconcileEventCapacityJob::dispatchSync();

            $this->info('Réconciliation des capacités terminée (mode synchrone).');

            return self::SUCCESS;
        }

        ReconcileEventCapacityJob::dispatch();

        $this->info('Tâche de réconciliation des capacités dispatchée.');

        return self::SUCCESS;
    }
}
