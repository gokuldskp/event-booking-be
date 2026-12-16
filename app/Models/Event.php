<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @method static Builder<static> published()
 * @method static Builder<static> forUser(User $user)
 * @method static Builder<static> upcoming()
 */
#[Fillable(
    'title', 'date', 'venue', 'organiser_id',
    'total_seats', 'price', 'poster_key',
    'published_at'
)]
#[Hidden('poster_key')]
class Event extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function organiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'event_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'event_id');
    }

    #[Scope]
    protected function published(Builder $query)
    {
        $query->whereNotNull('published_at');
    }

    #[Scope]
    protected function forUser(Builder $query, User $user)
    {
        if ($user->role !== Role::Admin) {
            $query->published()->orWhere('organiser_id', $user->id);
        }
    }

    #[Scope]
    protected function upcoming(Builder $query) {
        $query->where('date', '>', now());
    }
}
