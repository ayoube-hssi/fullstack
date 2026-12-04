<?php

namespace App\Models;

use App\Enums\EventStatus;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon $registration_deadline
 * @property string $location
 * @property int $capacity
 * @property int $reserved_count
 * @property EventStatus $status
 * @property string|null $cover_path
 * @property int $organizer_id
 * @property int|null $category_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'slug',
    'title',
    'description',
    'starts_at',
    'ends_at',
    'registration_deadline',
    'location',
    'capacity',
    'reserved_count',
    'status',
    'cover_path',
    'organizer_id',
    'category_id',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'capacity' => 'integer',
            'reserved_count' => 'integer',
            'status' => EventStatus::class,
        ];
    }

    /**
     * Get the user who organizes the event.
     *
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * Get the category of the event.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Get every registration for the event, whatever its status.
     *
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Get the confirmed registrations for the event.
     *
     * @return HasMany<Registration, $this>
     */
    public function confirmedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class)->where('status', 'confirmed');
    }

    /**
     * Get the number of places still available.
     */
    public function remainingPlaces(): int
    {
        return max(0, $this->capacity - $this->reserved_count);
    }
}
