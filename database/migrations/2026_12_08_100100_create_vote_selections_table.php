<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A row in 'votes' is now ONE submitted ballot (one participant = one vote).
     * The options chosen in that ballot are stored in 'vote_selections'
     * (one row per chosen option), so one vote can contain several selections.
     */
    public function up(): void
    {
        Schema::create('vote_selections', function (Blueprint $table) {
            $table->id();

            // The submitted vote (ballot) this selection belongs to.
            $table->foreignId('vote_id')
                ->constrained('votes')
                ->cascadeOnDelete();

            // The chosen answer option.
            $table->foreignId('poll_option_id')
                ->constrained('poll_options')
                ->cascadeOnDelete();

            // The same option cannot be chosen twice in one vote.
            $table->unique(['vote_id', 'poll_option_id']);

            $table->timestamps();
        });

        // Move already existing votes into the new table.
        DB::table('votes')
            ->whereNotNull('poll_option_id')
            ->orderBy('id')
            ->chunkById(500, function ($votes) {
                DB::table('vote_selections')->insert(
                    $votes->map(fn ($vote) => [
                        'vote_id' => $vote->id,
                        'poll_option_id' => $vote->poll_option_id,
                        'created_at' => $vote->created_at,
                        'updated_at' => $vote->updated_at,
                    ])->all()
                );
            });

        // The chosen option is no longer stored on the vote itself.
        Schema::table('votes', function (Blueprint $table) {
            $table->dropForeign(['poll_option_id']);
            $table->dropColumn('poll_option_id');
        });
    }

    /**
     * Reverse the migrations.
     * Note: for multiple-choice votes only the first selection is restored.
     */
    public function down(): void
    {
        Schema::table('votes', function (Blueprint $table) {
            $table->foreignId('poll_option_id')
                ->nullable()
                ->constrained('poll_options')
                ->cascadeOnDelete();
        });

        DB::table('vote_selections')
            ->select('vote_id', DB::raw('MIN(poll_option_id) as poll_option_id'))
            ->groupBy('vote_id')
            ->orderBy('vote_id')
            ->get()
            ->each(fn ($row) => DB::table('votes')
                ->where('id', $row->vote_id)
                ->update(['poll_option_id' => $row->poll_option_id]));

        Schema::dropIfExists('vote_selections');
    }
};
