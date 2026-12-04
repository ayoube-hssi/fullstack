<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Keep the demo dataset reproducible from one run to the next.
        fake()->seed(20261130);

        $stats = DB::transaction(function (): array {
            $admin = User::factory()->create([
                'name' => 'Admin Événements',
                'email' => 'admin@evenements.test',
                'phone' => '+33 6 00 00 00 01',
                'statut' => 'actif',
            ]);

            $organizers = collect([
                ['name' => 'Camille Martin', 'email' => 'organisateur1@evenements.test', 'phone' => '+33 6 00 00 00 02'],
                ['name' => 'Nicolas Bernard', 'email' => 'organisateur2@evenements.test', 'phone' => '+33 6 00 00 00 03'],
                ['name' => 'Sophie Dubois', 'email' => 'organisateur3@evenements.test', 'phone' => '+33 6 00 00 00 04'],
            ])->map(fn (array $data): User => User::factory()->create($data + ['statut' => 'actif']));

            $participants = User::factory()->count(30)->create(['statut' => 'actif']);
            $participants->last()->update(['statut' => 'suspendu']);
            $activeParticipants = $participants->where('statut', 'actif')->values();

            $categories = collect([
                'musique' => ['nom' => 'Musique', 'description' => 'Concerts, festivals et événements sonores.'],
                'sport' => ['nom' => 'Sport', 'description' => 'Compétitions, courses et activités physiques.'],
                'conference' => ['nom' => 'Conférence', 'description' => 'Rencontres, séminaires et conférences.'],
                'atelier' => ['nom' => 'Atelier', 'description' => 'Ateliers pratiques et formations.'],
                'culture' => ['nom' => 'Culture', 'description' => 'Expositions, lectures et spectacles.'],
            ])->map(fn (array $data, string $slug): Category => Category::create([
                'nom' => $data['nom'],
                'slug' => $slug,
                'description' => $data['description'],
            ]))->keyBy('slug');

            $specs = [
                // Événements publiés et complets.
                ['title' => 'Concert de jazz au parc', 'category' => 'musique', 'capacity' => 5, 'confirmed' => 5, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 10, 'duration_hours' => 3, 'location' => 'Parc de la Tête d’Or, Lyon'],
                ['title' => 'Tournoi de football amateur', 'category' => 'sport', 'capacity' => 10, 'confirmed' => 10, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 14, 'duration_hours' => 6, 'location' => 'Stade municipal, Villeurbanne'],
                ['title' => 'Atelier cuisine durable', 'category' => 'atelier', 'capacity' => 8, 'confirmed' => 8, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 7, 'duration_hours' => 3, 'location' => 'Maison de l’écologie, Lyon'],
                ['title' => 'Conférence cybersécurité', 'category' => 'conference', 'capacity' => 12, 'confirmed' => 12, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 21, 'duration_hours' => 4, 'location' => 'Campus numérique, Lyon'],

                // Événements publiés avec des places restantes.
                ['title' => 'Festival des arts urbains', 'category' => 'culture', 'capacity' => 30, 'confirmed' => 8, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 30, 'duration_hours' => 8, 'location' => 'Friche artistique, Lyon'],
                ['title' => 'Course solidaire 10 km', 'category' => 'sport', 'capacity' => 25, 'confirmed' => 10, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 25, 'duration_hours' => 4, 'location' => 'Berges du Rhône, Lyon'],
                ['title' => 'Rencontre startup et innovation', 'category' => 'conference', 'capacity' => 40, 'confirmed' => 12, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 35, 'duration_hours' => 6, 'location' => 'Cité de la gastronomie, Lyon'],
                ['title' => 'Atelier photographie argentique', 'category' => 'atelier', 'capacity' => 20, 'confirmed' => 6, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 18, 'duration_hours' => 4, 'location' => 'Studio Lumière, Lyon'],
                ['title' => 'Nuit de la lecture', 'category' => 'culture', 'capacity' => 50, 'confirmed' => 18, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 40, 'duration_hours' => 5, 'location' => 'Bibliothèque municipale, Lyon'],
                ['title' => 'Concert acoustique intimiste', 'category' => 'musique', 'capacity' => 15, 'confirmed' => 8, 'cancelled' => 0, 'status' => 'published', 'start_in_days' => 12, 'duration_hours' => 3, 'location' => 'Café de la Presse, Lyon'],

                // Brouillons.
                ['title' => 'Exposition photo en plein air', 'category' => 'culture', 'capacity' => 60, 'confirmed' => 0, 'cancelled' => 0, 'status' => 'draft', 'start_in_days' => 45, 'duration_hours' => 10, 'location' => 'Place des Terreaux, Lyon'],
                ['title' => 'Tournoi d’échecs', 'category' => 'sport', 'capacity' => 16, 'confirmed' => 0, 'cancelled' => 0, 'status' => 'draft', 'start_in_days' => 60, 'duration_hours' => 8, 'location' => 'Maison des associations, Lyon'],
                ['title' => 'Atelier jardinage urbain', 'category' => 'atelier', 'capacity' => 12, 'confirmed' => 0, 'cancelled' => 0, 'status' => 'draft', 'start_in_days' => 75, 'duration_hours' => 3, 'location' => 'Jardin partagé, Villeurbanne'],

                // Événements annulés (avec des inscriptions annulées).
                ['title' => 'Concert de musique électronique', 'category' => 'musique', 'capacity' => 40, 'confirmed' => 0, 'cancelled' => 2, 'status' => 'cancelled', 'start_in_days' => 20, 'duration_hours' => 5, 'location' => 'Le Sucre, Lyon'],
                ['title' => 'Conférence intelligence artificielle', 'category' => 'conference', 'capacity' => 35, 'confirmed' => 0, 'cancelled' => 2, 'status' => 'cancelled', 'start_in_days' => 28, 'duration_hours' => 6, 'location' => 'Campus numérique, Lyon'],
                ['title' => 'Randonnée découverte', 'category' => 'sport', 'capacity' => 20, 'confirmed' => 0, 'cancelled' => 2, 'status' => 'cancelled', 'start_in_days' => 33, 'duration_hours' => 7, 'location' => 'Monts du Lyonnais'],

                // Événements passés et terminés.
                ['title' => 'Gala de fin d’année', 'category' => 'culture', 'capacity' => 20, 'confirmed' => 10, 'cancelled' => 0, 'status' => 'completed', 'start_in_days' => -20, 'duration_hours' => 4, 'location' => 'Hôtel de ville, Lyon'],
                ['title' => 'Séminaire gestion de projet', 'category' => 'conference', 'capacity' => 15, 'confirmed' => 12, 'cancelled' => 0, 'status' => 'completed', 'start_in_days' => -35, 'duration_hours' => 7, 'location' => 'Espace Congrès, Lyon'],
                ['title' => 'Tournoi de tennis de table', 'category' => 'sport', 'capacity' => 25, 'confirmed' => 15, 'cancelled' => 0, 'status' => 'completed', 'start_in_days' => -50, 'duration_hours' => 8, 'location' => 'Gymnase Central, Lyon'],
                ['title' => 'Atelier calligraphie', 'category' => 'atelier', 'capacity' => 10, 'confirmed' => 8, 'cancelled' => 0, 'status' => 'completed', 'start_in_days' => -60, 'duration_hours' => 3, 'location' => 'Maison des arts, Lyon'],
            ];

            $registrationCount = 0;

            foreach ($specs as $index => $spec) {
                $startsAt = $spec['start_in_days'] >= 0
                    ? now()->addDays($spec['start_in_days'])->setTime(19, 0)
                    : now()->subDays(abs($spec['start_in_days']))->setTime(19, 0);

                $event = Event::create([
                    'slug' => Str::slug($spec['title']),
                    'title' => $spec['title'],
                    'description' => fake()->paragraphs(2, true),
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->copy()->addHours($spec['duration_hours']),
                    'registration_deadline' => $startsAt->copy()->subDays(5),
                    'location' => $spec['location'],
                    'capacity' => $spec['capacity'],
                    'reserved_count' => $spec['confirmed'],
                    'status' => $spec['status'],
                    'cover_path' => null,
                    'organizer_id' => $organizers[$index % $organizers->count()]->id,
                    'category_id' => $categories[$spec['category']]->id,
                ]);

                $registeredAt = $spec['start_in_days'] >= 0
                    ? now()->subDays(fake()->numberBetween(1, 15))
                    : $startsAt->copy()->subDays(fake()->numberBetween(6, 12));

                $confirmedParticipants = $activeParticipants
                    ->shuffle()
                    ->take($spec['confirmed']);

                foreach ($confirmedParticipants as $participant) {
                    Registration::factory()->create([
                        'event_id' => $event->id,
                        'user_id' => $participant->id,
                        'status' => 'confirmed',
                        'registered_at' => $registeredAt,
                        'cancelled_at' => null,
                        'cancellation_reason' => null,
                    ]);

                    $registrationCount++;
                }

                if ($spec['cancelled'] > 0) {
                    $cancelledParticipants = $activeParticipants
                        ->whereNotIn('id', $confirmedParticipants->pluck('id'))
                        ->shuffle()
                        ->take($spec['cancelled']);

                    foreach ($cancelledParticipants as $participant) {
                        $cancelledAt = $registeredAt->copy()->addDays(fake()->numberBetween(1, 3));

                        Registration::factory()->cancelled()->create([
                            'event_id' => $event->id,
                            'user_id' => $participant->id,
                            'registered_at' => $registeredAt,
                            'cancelled_at' => $cancelledAt->isFuture() ? now()->subHour() : $cancelledAt,
                        ]);

                        $registrationCount++;
                    }
                }
            }

            return [
                'users' => 1 + $organizers->count() + $participants->count(),
                'categories' => $categories->count(),
                'events' => count($specs),
                'registrations' => $registrationCount,
                'admin' => $admin->email,
            ];
        });

        $this->call(RoleAndPermissionSeeder::class);

        $this->command?->info(sprintf(
            'Jeu de données créé : %d utilisateurs, %d catégories, %d événements, %d inscriptions (admin : %s).',
            $stats['users'],
            $stats['categories'],
            $stats['events'],
            $stats['registrations'],
            $stats['admin'],
        ));
    }
}
