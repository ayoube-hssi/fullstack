<?php

namespace App\Jobs;

use App\Actions\ReconcileCapacity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReconcileEventCapacityJob implements ShouldQueue
{
    use Queueable;

    /**
     * Execute the job.
     */
    public function handle(ReconcileCapacity $reconcileCapacity): void
    {
        $reconcileCapacity();
    }
}
