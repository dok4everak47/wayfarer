<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'origin',
        'destination',
        'start_date',
        'end_date',
        'constraints',
        'pace',
        'status',
        'budget_total',
        'currency',
    ];

    protected $casts = [
        'constraints' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'budget_total' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    public function days(): HasMany
    {
        return $this->hasMany(ItineraryDay::class)->orderBy('day_index');
    }

    public function items(): HasMany
    {
        return $this->hasManyThrough(ItineraryItem::class, ItineraryDay::class, 'trip_id', 'day_id');
    }

    /** Planning task runs for this trip (status flow + failure logging). */
    public function runs(): HasMany
    {
        return $this->hasMany(PlannerRun::class);
    }

    /** User feedback submitted for this trip. */
    public function feedback(): HasMany
    {
        return $this->hasMany(TripFeedback::class);
    }
}
