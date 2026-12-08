<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollOption extends Model
{
    protected $fillable = [
        'poll_id',
        'text'
    ];

    /**
     * An option belongs to a specific poll.
     */
    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    /**
     * Votes (ballots) in which this option was selected.
     * withCount('votes') therefore returns how many times the option was chosen.
     */
    public function votes()
    {
        return $this->belongsToMany(Vote::class, 'vote_selections')->withTimestamps();
    }
}
