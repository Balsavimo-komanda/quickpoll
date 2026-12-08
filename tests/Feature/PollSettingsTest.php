<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_create_form_has_bootstrap_settings_above_the_question_and_correct_defaults(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('polls.create'))
            ->assertOk();

        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());

        $xpath = new DOMXPath($document);

        $checkbox = $xpath->query(
            '//input[@id="allow_vote_change"]'
        )->item(0);

        $this->assertSame(
            'checkbox',
            $checkbox->getAttribute('type')
        );

        $this->assertStringContainsString(
            'form-check-input',
            $checkbox->getAttribute('class')
        );

        $this->assertFalse($checkbox->hasAttribute('checked'));

        $this->assertCount(
            1,
            $xpath->query(
                '//input[@name="results_display"][@checked][@value="top_list"]'
            )
        );

        $this->assertCount(
            2,
            $xpath->query(
                '//input[@name="results_display"][@type="radio"]'
            )
        );

        $this->assertLessThan(
            strpos($response->getContent(), 'name="title"'),
            strpos($response->getContent(), 'id="allow_vote_change"')
        );
    }

    public function test_organizer_can_save_both_settings_when_creating_a_poll(): void
    {
        $organizer = User::factory()->create();

        $response = $this->actingAs($organizer)
            ->post(route('polls.store'), [
                'title' => 'Nauja apklausa',
                'options' => ['Taip', 'Ne'],
                'allow_vote_change' => '1',
                'results_display' => 'pie_chart',
                'show_results' => '1',
            ]);

        $poll = Poll::firstOrFail();

        $response->assertRedirect(route('polls.show', $poll));

        $this->assertTrue($poll->allow_vote_change);
        $this->assertSame('pie_chart', $poll->results_display);
        $this->assertSame($organizer->id, $poll->user_id);
        $this->assertSame(2, $poll->options()->count());

        $this->assertDatabaseHas('polls', [
            'id' => $poll->id,
            'allow_vote_change' => 1,
            'results_display' => 'pie_chart',
        ]);
    }

    public function test_missing_new_settings_default_to_no_vote_changes_and_top_list(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('polls.store'), [
                'title' => 'Numatytieji nustatymai',
                'options' => ['Taip', 'Ne'],
            ])
            ->assertSessionHasNoErrors();

        $poll = Poll::firstOrFail();

        $this->assertFalse($poll->allow_vote_change);
        $this->assertSame('top_list', $poll->results_display);
    }

    public function test_unchecked_checkbox_value_is_saved_as_false(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('polls.store'), [
                'title' => 'Neleisti keisti',
                'options' => ['Taip', 'Ne'],
                'allow_vote_change' => '0',
                'results_display' => 'top_list',
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse(
            Poll::firstOrFail()->allow_vote_change
        );
    }

    public function test_guests_cannot_create_polls_or_set_organizer_settings(): void
    {
        $this->post(route('polls.store'), [
            'title' => 'Neautorizuota',
            'options' => ['Taip', 'Ne'],
            'allow_vote_change' => '1',
            'results_display' => 'pie_chart',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('polls', 0);
    }

    public function test_invalid_settings_are_rejected_without_creating_a_poll(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('polls.create'))
            ->post(route('polls.store'), [
                'title' => 'Netinkami nustatymai',
                'options' => ['Taip', 'Ne'],
                'allow_vote_change' => 'yes',
                'results_display' => 'bar_chart',
            ])
            ->assertRedirect(route('polls.create'))
            ->assertSessionHasErrors([
                'allow_vote_change',
                'results_display',
            ]);

        $this->assertDatabaseCount('polls', 0);
    }

    public function test_settings_are_restored_after_a_form_validation_error(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('polls.create'))
            ->post(route('polls.store'), [
                'title' => '',
                'options' => ['Taip', 'Ne'],
                'allow_vote_change' => '1',
                'results_display' => 'pie_chart',
                'show_results' => '0',
            ])
            ->assertSessionHasErrors('title');

        $response = $this->get(route('polls.create'))
            ->assertOk();

        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());

        $xpath = new DOMXPath($document);

        $this->assertCount(
            1,
            $xpath->query(
                '//input[@id="allow_vote_change"][@checked]'
            )
        );

        $this->assertCount(
            1,
            $xpath->query(
                '//input[@id="results_pie_chart"][@checked]'
            )
        );

        $this->assertCount(
            0,
            $xpath->query(
                '//input[@id="show_results"][@checked]'
            )
        );
    }
}
