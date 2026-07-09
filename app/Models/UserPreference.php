<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'likes',
        'dislikes',
        'pace',
    ];

    protected $casts = [
        'likes' => 'array',
        'dislikes' => 'array',
    ];
}
