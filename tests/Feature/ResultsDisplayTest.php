<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestPolls;
use Tests\TestCase;

class ResultsDisplayTest extends TestCase
{
    use CreatesTestPolls, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_both_displays_use_identical_vote_counts_percentages_and_selection(): void
    {
        $poll = $this->pollWithOptions();

        foreach ([0, 0, 1] as $index => $choice) {
            $poll->votes()->create([
                'poll_option_id' => $poll->options[$choice]->id,
                'visitor_id' => 'visitor-'.$index,
            ]);
        }

        $session = [
            'poll_visitors.'.$poll->id => 'visitor-0',
            'poll_votes.'.$poll->id => $poll->options[0]->id,
        ];

        $list = $this->withSession($session)
            ->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee('id="results-top-list"', false)
            ->assertDontSee('<svg', false)
            ->assertSee('Tavo balsas');

        $listRows = $list->viewData('resultRows')->all();

        $this->assertSame(
            [2, 1, 0],
            array_column($listRows, 'votes_count')
        );

        $this->assertSame(
            [67.0, 33.0, 0.0],
            array_column($listRows, 'percent')
        );

        $poll->update([
            'results_display' => 'pie_chart',
        ]);

        $pie = $this->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee('id="results-pie-chart"', false)
            ->assertSee('<svg', false)
            ->assertSee('Tavo balsas');

        $this->assertSame(
            $listRows,
            $pie->viewData('resultRows')->all()
        );

        $this->assertSame(3, $pie->viewData('total'));

        $document = new DOMDocument;
        @$document->loadHTML($pie->getContent());

        $xpath = new DOMXPath($document);

        $this->assertCount(
            2,
            $xpath->query(
                '//*[local-name()="svg"]/*[local-name()="path"]'
            )
        );

        $this->assertCount(
            3,
            $xpath->query('//li[@data-option-id]')
        );
    }

    public function test_saved_pie_display_is_restored_on_subsequent_requests(): void
    {
        $poll = $this->pollWithOptions([
            'results_display' => 'pie_chart',
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $this->withSession([
            'poll_visitors.'.$poll->id => 'visitor-a',
        ])
            ->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee('id="results-pie-chart"', false);

        $this->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee('id="results-pie-chart"', false);

        $this->assertSame(
            'pie_chart',
            $poll->fresh()->results_display
        );
    }

    public function test_participant_query_parameters_cannot_change_display_and_no_selector_is_rendered(): void
    {
        $poll = $this->pollWithOptions([
            'results_display' => 'pie_chart',
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $this->withSession([
            'poll_visitors.'.$poll->id => 'visitor-a',
        ])
            ->get(
                route('polls.results', $poll)
                .'?results_display=top_list&display=top_list'
            )
            ->assertOk()
            ->assertSee('id="results-pie-chart"', false)
            ->assertDontSee('name="results_display"', false)
            ->assertDontSee('id="results-top-list"', false);

        $this->assertSame(
            'pie_chart',
            $poll->fresh()->results_display
        );

        $this->patch('/polls/'.$poll->id, [
            'results_display' => 'top_list',
        ])->assertStatus(405);

        $this->assertSame(
            'pie_chart',
            $poll->fresh()->results_display
        );
    }

    public function test_empty_polls_show_an_information_message_instead_of_a_chart_or_list(): void
    {
        $organizer = User::factory()->create();
        $this->actingAs($organizer);

        foreach (['top_list', 'pie_chart'] as $display) {
            $poll = $this->pollWithOptions([
                'results_display' => $display,
            ]);

            $poll->user_id = $organizer->id;
            $poll->save();

            $this->get(route('polls.results', $poll))
                ->assertOk()
                ->assertSee('Šioje apklausoje dar nėra balsų.')
                ->assertDontSee('<svg', false)
                ->assertDontSee('id="results-top-list"', false)
                ->assertDontSee('NaN')
                ->assertDontSee('INF');
        }
    }

    public function test_a_single_choice_with_all_votes_is_a_full_circle(): void
    {
        $poll = $this->pollWithOptions([
            'results_display' => 'pie_chart',
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[1]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $response = $this->withSession([
            'poll_visitors.'.$poll->id => 'visitor-a',
        ])
            ->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee('<circle', false)
            ->assertSee('100%');

        $this->assertStringNotContainsString(
            '<path ',
            $response->getContent()
        );
    }

    public function test_hidden_results_remain_hidden_for_participants_for_both_displays(): void
    {
        foreach (['top_list', 'pie_chart'] as $display) {
            $poll = $this->pollWithOptions([
                'results_display' => $display,
                'show_results' => false,
            ]);

            $poll->votes()->create([
                'poll_option_id' => $poll->options[0]->id,
                'visitor_id' => 'visitor-a',
            ]);

            $this->withSession([
                'poll_visitors.'.$poll->id => 'visitor-a',
            ])
                ->get(route('polls.results', $poll))
                ->assertRedirect(route('polls.show', $poll))
                ->assertSessionHas('error');
        }
    }

    public function test_visitors_must_vote_before_viewing_visible_results(): void
    {
        $poll = $this->pollWithOptions([
            'results_display' => 'pie_chart',
        ]);

        $this->get(route('polls.results', $poll))
            ->assertRedirect(route('polls.show', $poll));
    }

    public function test_organizer_can_view_hidden_results_with_the_chosen_display(): void
    {
        $organizer = User::factory()->create();

        $poll = $this->pollWithOptions([
            'results_display' => 'pie_chart',
            'show_results' => false,
        ]);

        $poll->user_id = $organizer->id;
        $poll->save();

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $this->actingAs($organizer)
            ->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee('id="results-pie-chart"', false);
    }

    public function test_chart_titles_and_labels_escape_user_content(): void
    {
        $poll = $this->pollWithOptions([
            'results_display' => 'pie_chart',
            'title' => '<script>alert(1)</script>',
        ]);

        $poll->options[0]->update([
            'text' => '<script>alert(2)</script>',
        ]);

        $poll->votes()->create([
            'poll_option_id' => $poll->options[0]->id,
            'visitor_id' => 'visitor-a',
        ]);

        $this->withSession([
            'poll_visitors.'.$poll->id => 'visitor-a',
        ])
            ->get(route('polls.results', $poll))
            ->assertOk()
            ->assertSee(
                '&lt;script&gt;alert(2)&lt;/script&gt;',
                false
            )
            ->assertDontSee(
                '<script>alert(1)</script>',
                false
            )
            ->assertDontSee(
                '<script>alert(2)</script>',
                false
            );
    }
}
