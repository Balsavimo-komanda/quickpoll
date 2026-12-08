<?php

namespace Tests\Feature;

use App\Models\Poll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PollSettingsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_upgrading_an_existing_poll_preserves_its_data_and_adds_safe_defaults(): void
    {
        $this->artisan('migrate:rollback', [
            '--step' => 2,
        ])->assertExitCode(0);

        $poll = Poll::create([
            'title' => 'Anksčiau sukurta apklausa',
        ]);

        $option = $poll->options()->create([
            'text' => 'Taip',
        ]);

        $vote = $poll->votes()->create([
            'poll_option_id' => $option->id,
            'visitor_id' => 'existing-visitor',
        ]);

        $code = $poll->code;

        $this->artisan('migrate')->assertExitCode(0);

        $poll->refresh();

        $this->assertFalse($poll->allow_vote_change);
        $this->assertSame('top_list', $poll->results_display);
        $this->assertSame($code, $poll->code);

        $this->assertSame(
            'Anksčiau sukurta apklausa',
            $poll->title
        );

        $this->assertDatabaseHas('poll_options', [
            'id' => $option->id,
            'poll_id' => $poll->id,
        ]);

        $this->assertDatabaseHas('votes', [
            'id' => $vote->id,
            'poll_id' => $poll->id,
            'poll_option_id' => $option->id,
        ]);
    }

    public function test_new_settings_can_be_rolled_back_without_removing_polls(): void
    {
        $poll = Poll::create([
            'title' => 'Išsaugoti apklausą',
            'allow_vote_change' => true,
            'results_display' => 'pie_chart',
        ]);

        $this->artisan('migrate:rollback', [
            '--step' => 2,
        ])->assertExitCode(0);

        $this->assertFalse(
            Schema::hasColumn('polls', 'allow_vote_change')
        );

        $this->assertFalse(
            Schema::hasColumn('polls', 'results_display')
        );

        $this->assertDatabaseHas('polls', [
            'id' => $poll->id,
            'title' => 'Išsaugoti apklausą',
        ]);

        $this->artisan('migrate')->assertExitCode(0);
    }
}
