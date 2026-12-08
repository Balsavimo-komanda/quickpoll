<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestPolls;
use Tests\TestCase;

class VoteChangeTest extends TestCase
{
    use CreatesTestPolls, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_changing_a_vote_is_blocked_by_default_even_with_forged_settings(): void
    {
        $poll = $this->pollWithOptions();

        $this->post(route('polls.vote', $poll), [
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ])->assertRedirect(route('polls.results', $poll));

        $this->post(route('polls.vote', $poll), [
            'poll_option_id' => $poll->options[1]->id,
            'visitor_id' => 'visitor-a',
            'allow_vote_change' => '1',
            'results_display' => 'pie_chart',
        ])
            ->assertRedirect(route('polls.results', $poll))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('votes', 1);

        $this->assertSame(
            $poll->options[0]->id,
            $poll->votes()->firstOrFail()->poll_option_id
        );

        $this->assertFalse($poll->fresh()->allow_vote_change);
        $this->assertSame('top_list', $poll->fresh()->results_display);

        $this->get(route('polls.show', $poll))
            ->assertOk()
            ->assertSee('data-vote-locked="true"', false);
    }

    public function test_enabled_vote_change_updates_one_record_and_preserves_voter_name(): void
    {
        $poll = $this->pollWithOptions([
            'allow_vote_change' => true,
        ]);

        $this->post(route('polls.vote', $poll), [
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
            'voter_name' => 'Justina',
        ])->assertRedirect(route('polls.results', $poll));

        $voteId = $poll->votes()->firstOrFail()->id;

        $this->post(route('polls.vote', $poll), [
            'poll_option_id' => $poll->options[1]->id,
            'visitor_id' => 'visitor-a',
        ])
            ->assertRedirect(route('polls.results', $poll))
            ->assertSessionHas(
                'status',
                'Jūsų balsas sėkmingai pakeistas!'
            )
            ->assertSessionHas(
                'poll_votes.'.$poll->id,
                $poll->options[1]->id
            );

        $this->assertDatabaseCount('votes', 1);

        $this->assertDatabaseHas('votes', [
            'id' => $voteId,
            'poll_id' => $poll->id,
            'poll_option_id' => $poll->options[1]->id,
            'voter_name' => 'Justina',
        ]);

        $this->assertSame(
            0,
            $poll->options[0]->votes()->count()
        );

        $this->assertSame(
            1,
            $poll->options[1]->votes()->count()
        );

        $this->get(route('polls.results', $poll))
            ->assertOk()
            ->assertViewHas('total', 1);

        $this->get(route('polls.show', $poll))
            ->assertOk()
            ->assertSee('data-submit-label="Pakeisti balsą"', false);
    }

    public function test_resubmitting_the_same_choice_does_not_increase_the_vote_count(): void
    {
        $poll = $this->pollWithOptions([
            'allow_vote_change' => true,
        ]);

        $input = [
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ];

        $this->post(route('polls.vote', $poll), $input)
            ->assertSessionHasNoErrors();

        $this->post(route('polls.vote', $poll), $input)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('votes', 1);
    }

    public function test_changing_a_vote_does_not_modify_another_visitor_or_poll(): void
    {
        $poll = $this->pollWithOptions([
            'allow_vote_change' => true,
        ]);

        $otherPoll = $this->pollWithOptions([
            'allow_vote_change' => true,
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-b',
        ]);

        $otherPoll->votes()->create([
            'poll_option_id' => $otherPoll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $this->post(route('polls.vote', $poll), [
            'poll_option_id' => $poll->options[1]->id,
            'visitor_id' => 'visitor-a',
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            $poll->options[0]->id,
            $poll->votes()
                ->where('visitor_id', 'visitor-b')
                ->firstOrFail()
                ->poll_option_id
        );

        $this->assertSame(
            $otherPoll->options[0]->id,
            $otherPoll->votes()->firstOrFail()->poll_option_id
        );

        $this->assertDatabaseCount('votes', 3);
    }

    public function test_another_polls_option_cannot_replace_an_existing_vote(): void
    {
        $poll = $this->pollWithOptions([
            'allow_vote_change' => true,
        ]);

        $otherPoll = $this->pollWithOptions();

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $this->post(route('polls.vote', $poll), [
            'poll_option_id' => $otherPoll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ])->assertSessionHasErrors('poll_option_id');

        $this->assertSame(
            $poll->options[0]->id,
            $poll->votes()->firstOrFail()->poll_option_id
        );
    }

    public function test_empty_or_multiple_choices_cannot_replace_a_vote(): void
    {
        $poll = $this->pollWithOptions([
            'allow_vote_change' => true,
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        foreach ([
                     null,
                     [$poll->options[0]->id, $poll->options[1]->id],
                 ] as $choice) {
            $this->post(route('polls.vote', $poll), [
                'poll_option_id' => $choice,
                'visitor_id' => 'visitor-a',
            ])->assertSessionHasErrors('poll_option_id');

            $this->get(route('polls.show', $poll))->assertOk();
        }

        $this->assertSame(
            $poll->options[0]->id,
            $poll->votes()->firstOrFail()->poll_option_id
        );

        $this->assertDatabaseCount('votes', 1);
    }

    public function test_vote_changes_remain_blocked_outside_the_voting_period(): void
    {
        foreach ([
                     ['starts_at' => now()->addDay()],
                     ['ends_at' => now()->subMinute()],
                 ] as $period) {
            $poll = $this->pollWithOptions([
                    'allow_vote_change' => true,
                ] + $period);

            $poll->votes()->create([
                'poll_option_id' => $poll->options[0]->id,
                'visitor_id' => 'visitor-a',
            ]);

            $this->post(route('polls.vote', $poll), [
                'poll_option_id' => $poll->options[1]->id,
                'visitor_id' => 'visitor-a',
            ])->assertSessionHas('error');

            $this->assertSame(
                $poll->options[0]->id,
                $poll->votes()->firstOrFail()->poll_option_id
            );
        }
    }

    public function test_vote_change_also_works_when_results_are_hidden(): void
    {
        $poll = $this->pollWithOptions([
            'allow_vote_change' => true,
            'show_results' => false,
        ]);

        foreach ([0, 1] as $choice) {
            $this->post(route('polls.vote', $poll), [
                'poll_option_id' => $poll->options[$choice]->id,
                'visitor_id' => 'visitor-a',
            ])->assertRedirect(route('polls.show', $poll));
        }

        $this->assertDatabaseCount('votes', 1);

        $this->assertSame(
            $poll->options[1]->id,
            $poll->votes()->firstOrFail()->poll_option_id
        );

        $this->get(route('polls.results', $poll))
            ->assertRedirect(route('polls.show', $poll));
    }
}
