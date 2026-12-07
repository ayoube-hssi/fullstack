<?php

namespace Tests\Feature\Api\V1;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RegistrationConcurrencyTest extends TestCase
{
    private string $sqlitePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sqlitePath = database_path('testing-concurrency.sqlite');
        @unlink($this->sqlitePath);
        touch($this->sqlitePath);

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->sqlitePath);
        config()->set('database.connections.sqlite.foreign_key_constraints', true);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Artisan::call('migrate:fresh', ['--force' => true]);
        $this->seed(RoleAndPermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        @unlink($this->sqlitePath);
        @unlink($this->sqlitePath.'-wal');
        @unlink($this->sqlitePath.'-shm');

        parent::tearDown();
    }

    public function test_concurrent_registrations_do_not_oversell_capacity_one(): void
    {
        $organizer = User::factory()->create();
        $organizer->assignRole('organisateur');
        $event = Event::factory()->published()->create([
            'organizer_id' => $organizer->id,
            'capacity' => 1,
            'reserved_count' => 0,
            'registration_deadline' => now()->addDays(5),
        ]);

        $users = User::factory()->count(10)->create();
        foreach ($users as $user) {
            $user->assignRole('participant');
        }

        for ($run = 1; $run <= 20; $run++) {
            Registration::query()->delete();
            $event->forceFill(['reserved_count' => 0])->save();

            $processes = [];
            foreach ($users as $user) {
                $processes[] = new Process([
                    PHP_BINARY,
                    'artisan',
                    'tinker',
                    '--execute',
                    sprintf(
                        '$u=App\\Models\\User::find(%d); $e=App\\Models\\Event::find(%d); try { app(App\\Actions\\RegisterParticipant::class)($e,$u); echo "ok"; } catch (Throwable $t) { echo "err"; }',
                        $user->id,
                        $event->id,
                    ),
                ], base_path(), [
                    'APP_ENV' => 'testing',
                    'DB_CONNECTION' => 'sqlite',
                    'DB_DATABASE' => $this->sqlitePath,
                    'DB_URL' => '',
                ]);
            }

            foreach ($processes as $process) {
                $process->start();
            }

            foreach ($processes as $process) {
                $process->wait();
            }

            $confirmed = Registration::query()
                ->where('event_id', $event->id)
                ->where('status', RegistrationStatus::Confirmed->value)
                ->count();
            $reserved = (int) $event->fresh()->reserved_count;

            $this->assertSame(1, $confirmed, "Run {$run}: expected exactly 1 confirmed registration.");
            $this->assertSame(1, $reserved, "Run {$run}: reserved_count drifted.");
        }
    }
}
