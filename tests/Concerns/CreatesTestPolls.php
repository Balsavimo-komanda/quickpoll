<?php

namespace Tests\Concerns;

use App\Models\Poll;

trait CreatesTestPolls
{
    protected function pollWithOptions(array $attributes = []): Poll
    {
        $poll = Poll::create(array_replace([
            'title' => 'Kurią programavimo kalbą renkatės?',
            'show_results' => true,
            'show_names' => false,
            'allow_vote_change' => false,
            'results_display' => 'top_list',
        ], $attributes));

        $poll->options()->createMany([
            ['text' => 'PHP'],
            ['text' => 'Python'],
            ['text' => 'JavaScript'],
        ]);

        return $poll->refresh()->load('options');
    }
}
