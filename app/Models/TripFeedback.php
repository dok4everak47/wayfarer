<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripFeedback extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'user_id',
        'score', // 1-5
        'comment',
    ];

    protected $casts = [
        'score' => 'integer',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
