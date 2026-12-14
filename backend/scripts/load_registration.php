<?php

/**
 * Light concurrency check for the registration capacity rule (Phase 12).
 *
 * Run from backend/ with the local HTTP server listening on http://localhost:8000:
 *   php scripts/load_registration.php
 *
 * Creates temporary users and a capacity-1 event, fires 20 concurrent
 * authenticated POST requests, verifies that at most one registration was
 * confirmed, then removes every temporary record.
 */

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('local', 'development')) {
    fwrite(STDERR, "Ce script de charge ne doit s'exécuter qu'en local/développement.\n");
    exit(1);
}

$baseUrl = rtrim((string) env('LOAD_TEST_URL', 'http://localhost:8000'), '/');
$requests = (int) env('LOAD_TEST_REQUESTS', 20);
$password = 'LoadTest!12345';

$createdUsers = [];
$createdEvent = null;
$createdCategory = null;
$exitCode = 1;

try {
    $organizer = User::factory()->create([
        'name' => 'Charge organisateur',
        'email' => 'load.organizer.'.Str::lower(Str::random(8)).'@example.test',
        'password' => Hash::make($password),
        'email_verified_at' => now(),
    ]);
    $organizer->assignRole('organisateur');
    $createdUsers[] = $organizer;

    $category = Category::query()->first();
    if ($category === null) {
        $category = Category::factory()->create();
        $createdCategory = $category;
    }

    $startsAt = now()->addDays(30);
    $event = Event::factory()->for($organizer, 'organizer')->create([
        'title' => 'Test de charge '.Str::upper(Str::random(6)),
        'category_id' => $category->id,
        'capacity' => 1,
        'reserved_count' => 0,
        'status' => EventStatus::Published,
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->copy()->addHours(3),
        'registration_deadline' => $startsAt->copy()->subDay(),
    ]);
    $createdEvent = $event;

    $tokens = [];
    for ($i = 0; $i < $requests; $i++) {
        $participant = User::factory()->create([
            'name' => 'Charge participant '.$i,
            'email' => 'load.participant.'.$i.'.'.Str::lower(Str::random(8)).'@example.test',
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
        $participant->assignRole('participant');
        $createdUsers[] = $participant;
        $tokens[] = $participant->createToken('phase12-load-test', ['registrations.create'])->plainTextToken;
    }

    $multi = curl_multi_init();
    $handles = [];

    foreach ($tokens as $token) {
        $handle = curl_init($baseUrl.'/api/v1/events/'.$event->id.'/registrations');
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '{}',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'Authorization: Bearer '.$token,
            ],
        ]);
        curl_multi_add_handle($multi, $handle);
        $handles[] = $handle;
    }

    do {
        $status = curl_multi_exec($multi, $active);
        if ($active > 0) {
            curl_multi_select($multi, 0.5);
        }
    } while ($active > 0 && $status === CURLM_OK);

    $statusCodes = [];
    foreach ($handles as $handle) {
        $code = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $statusCodes[$code] = ($statusCodes[$code] ?? 0) + 1;
        curl_multi_remove_handle($multi, $handle);
        curl_close($handle);
    }
    curl_multi_close($multi);

    ksort($statusCodes);

    $confirmed = Registration::query()
        ->where('event_id', $event->id)
        ->where('status', RegistrationStatus::Confirmed)
        ->count();

    $result = [
        'capacity' => 1,
        'requests' => $requests,
        'status_codes' => $statusCodes,
        'confirmed_registrations' => $confirmed,
        'reserved_count' => (int) $event->fresh()->reserved_count,
        'pass' => $confirmed === 1 && (int) $event->fresh()->reserved_count === 1,
    ];

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;

    $exitCode = $result['pass'] ? 0 : 1;
} finally {
    if ($createdEvent !== null) {
        Registration::query()->where('event_id', $createdEvent->id)->delete();
        $createdEvent->forceDelete();
    }

    if ($createdUsers !== []) {
        $ids = array_map(static fn (User $user): int => $user->id, $createdUsers);
        PersonalAccessToken::query()->where('tokenable_type', User::class)->whereIn('tokenable_id', $ids)->delete();
        Registration::query()->whereIn('user_id', $ids)->delete();
        User::query()->whereIn('id', $ids)->delete();
    }

    $createdCategory?->forceDelete();
}

exit($exitCode);
