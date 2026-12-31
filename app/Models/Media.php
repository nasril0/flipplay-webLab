<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Media extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'type',
        'genre',
        'year',
        'rating',
        'episodes',
        'studio',
        'chapters',
        'volumes',
        'author',
        'network',
        'country',
        'status',
        'thumbnail',
    ];

    protected $casts = [
        'year' => 'integer',
        'rating' => 'float',
        'episodes' => 'integer',
        'chapters' => 'integer',
        'volumes' => 'integer',
    ];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function recentlyViewedMedia(): HasMany
    {
        return $this->hasMany(RecentlyViewedMedia::class);
    }
}
