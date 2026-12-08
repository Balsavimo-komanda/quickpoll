<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    protected $fillable = [
        'poll_id',
        'visitor_id',
        'voter_name'
    ];

    /**
     * A vote belongs to a poll.
     */
    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    /**
     * Options selected in this vote.
     * Single choice polls have one option, multiple choice polls can have several.
     */
    public function options()
    {
        return $this->belongsToMany(PollOption::class, 'vote_selections')->withTimestamps();
    }
}
