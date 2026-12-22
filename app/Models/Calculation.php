<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Calculation extends Model
{
    use HasUuids;

    protected $fillable = ['visitor_id', 'user_id', 'household_size', 'inputs', 'breakdown', 'total_kg'];

    protected $hidden = ['visitor_id', 'user_id'];

    protected function casts(): array
    {
        return [
            'inputs' => 'array',
            'breakdown' => 'array',
            'total_kg' => 'float',
        ];
    }

    /**
     * Calculations the current visitor may see: the logged-in user's own,
     * otherwise the anonymous ones tied to this browser's cookie.
     * Claimed calculations are never visible by cookie, so logging out hides them.
     */
    public function scopeOwnedBy(Builder $query, ?User $user, ?string $visitorId): Builder
    {
        return $user
            ? $query->where('user_id', $user->id)
            : $query->whereNull('user_id')->where('visitor_id', $visitorId ?? '');
    }
}
