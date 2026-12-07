<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Poll extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'starts_at',
        'ends_at',
        'show_results',
        'show_names',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'show_results' => 'boolean',
        'show_names' => 'boolean'
    ];

    protected static function booted(): void
    {
        static::creating(function (Poll $poll) {
            do {
                $code = strtoupper(Str::random(6));
            } while (static::where('code', $code)->exists());

            $poll->code = $code;
        });
    }

    /**
     * A poll has many options.
     */
    public function options()
    {
        return $this->hasMany(PollOption::class);
    }

    /**
     * A poll has many votes across all options.
     */
    public function votes()
    {
        return $this->hasMany(Vote::class);
    }
}
