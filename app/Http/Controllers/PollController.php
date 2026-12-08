<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Vote;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PollController extends Controller
{
    public function create(): View
    {
        return view('polls.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',

            'options' => 'required|array|min:2',
            'options.*' => 'required|string|max:255',

            'starts_at' => 'nullable|date_format:Y-m-d\TH:i',
            'ends_at' => 'nullable|date_format:Y-m-d\TH:i',

            'show_results' => ['sometimes', 'boolean'],
            'show_names' => ['sometimes', 'boolean'],
            'allow_vote_change' => ['sometimes', 'boolean'],
            'results_display' => [
                'sometimes',
                Rule::in(['top_list', 'pie_chart']),
            ],
        ]);

        if (
            ! empty($data['starts_at']) &&
            ! empty($data['ends_at']) &&
            $data['starts_at'] > $data['ends_at']
        ) {
            return back()
                ->withErrors([
                    'ends_at' => 'Balsavimo pabaigos laikas negali būti ankstesnis už pradžios laiką.',
                ])
                ->withInput();
        }

        $poll = DB::transaction(function () use ($data, $request): Poll {
            $poll = Poll::create([
                'title' => $data['title'],
                'starts_at' => $data['starts_at'] ?? null,
                'ends_at' => $data['ends_at'] ?? null,
                'show_results' => $request->boolean('show_results'),
                'show_names' => $request->boolean('show_names'),
                'allow_vote_change' => $request->boolean('allow_vote_change'),
                'results_display' => $data['results_display'] ?? 'top_list',
            ]);

            foreach ($data['options'] as $text) {
                $poll->options()->create([
                    'text' => $text,
                ]);
            }

            $poll->user_id = $request->user()->id;
            $poll->save();

            return $poll;
        });

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', 'Apklausa sukurta!');
    }

    public function show(Request $request, Poll $poll): View
    {
        $poll->load('options');

        $visitorId = $request->session()->get(
            'poll_visitors.'.$poll->id
        );

        $selectedOptionId = $visitorId
            ? $poll->votes()
                ->where('visitor_id', $visitorId)
                ->value('poll_option_id')
            : null;

        return view('polls.show', [
            'poll' => $poll,
            'selectedOptionId' => $selectedOptionId,
        ]);
    }

    public function vote(Request $request, Poll $poll)
    {
        if ($poll->starts_at && now()->lt($poll->starts_at)) {
            return back()->with(
                'error',
                'Balsavimas dar neprasidėjo.'
            );
        }

        if (
            $poll->ends_at &&
            now()->greaterThanOrEqualTo($poll->ends_at)
        ) {
            return back()->with(
                'error',
                'Balsavimo laikas jau pasibaigė.'
            );
        }

        $data = $request->validate([
            'poll_option_id' => [
                'required',
                'integer',
                Rule::exists('poll_options', 'id')
                    ->where('poll_id', $poll->id),
            ],
            'visitor_id' => 'required|string|max:255',
            'voter_name' => 'nullable|string|max:255',
        ]);

        try {
            if ($poll->allow_vote_change) {
                $values = [
                    'poll_option_id' => $data['poll_option_id'],
                ];

                if ($request->has('voter_name')) {
                    $values['voter_name'] = $data['voter_name'] ?? null;
                }

                $vote = Vote::updateOrCreate([
                    'poll_id' => $poll->id,
                    'visitor_id' => $data['visitor_id'],
                ], $values);
            } else {
                $vote = Vote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $data['poll_option_id'],
                    'visitor_id' => $data['visitor_id'],
                    'voter_name' => $data['voter_name'] ?? null,
                ]);
            }
        } catch (QueryException $e) {
            if (
                $e->errorInfo[1] == 1062 ||
                str_contains($e->getMessage(), 'UNIQUE constraint')
            ) {
                $request->session()->put(
                    'poll_visitors.'.$poll->id,
                    $data['visitor_id']
                );

                $existingVote = $poll->votes()
                    ->where('visitor_id', $data['visitor_id'])
                    ->firstOrFail();

                $request->session()->put(
                    'poll_votes.'.$poll->id,
                    $existingVote->poll_option_id
                );

                if ($poll->show_results) {
                    return redirect()
                        ->route('polls.results', $poll)
                        ->with(
                            'error',
                            'Jūs jau balsavote šioje apklausoje!'
                        );
                }

                return redirect()
                    ->route('polls.show', $poll)
                    ->with(
                        'error',
                        'Jūs jau balsavote šioje apklausoje!'
                    );
            }

            throw $e;
        }

        $request->session()->put(
            'poll_visitors.'.$poll->id,
            $data['visitor_id']
        );

        $request->session()->put(
            'poll_votes.'.$poll->id,
            $data['poll_option_id']
        );

        $status = $vote->wasRecentlyCreated
            ? 'Jūsų balsas sėkmingai užregistruotas!'
            : 'Jūsų balsas sėkmingai pakeistas!';

        if ($poll->show_results) {
            return redirect()
                ->route('polls.results', $poll)
                ->with('status', $status);
        }

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', $status);
    }

    public function results(Request $request, Poll $poll): View|RedirectResponse
    {
        $isOrganizer = Auth::check() &&
            Auth::id() === $poll->user_id;

        if (! $poll->show_results && ! $isOrganizer) {
            return redirect()
                ->route('polls.show', $poll)
                ->with(
                    'error',
                    'Šios apklausos rezultatai dalyviams nepasiekiami.'
                );
        }

        $visitorId = $request->session()->get(
            'poll_visitors.'.$poll->id
        );

        $hasVoted = $visitorId && Vote::where('poll_id', $poll->id)
                ->where('visitor_id', $visitorId)
                ->exists();

        if (! $hasVoted && ! $isOrganizer) {
            return redirect()
                ->route('polls.show', $poll)
                ->with(
                    'error',
                    'Rezultatus galėsite matyti po balsavimo.'
                );
        }

        $options = PollOption::where('poll_id', $poll->id)
            ->withCount('votes')
            ->orderBy('id')
            ->get();

        $total = (int) $options->sum('votes_count');

        $selectedOptionId = $request->session()->get(
            'poll_votes.'.$poll->id
        );

        $colors = [
            '#2563eb',
            '#d97706',
            '#059669',
            '#dc2626',
            '#7c3aed',
            '#0891b2',
            '#db2777',
            '#4d7c0f',
        ];

        $resultRows = $options->values()->map(
            function (PollOption $option, int $index) use (
                $total,
                $colors
            ): array {
                return [
                    'id' => $option->id,
                    'text' => $option->text,
                    'votes_count' => (int) $option->votes_count,
                    'percent' => $total > 0
                        ? round($option->votes_count / $total * 100)
                        : 0,
                    'color' => $colors[$index % count($colors)],
                ];
            }
        );

        $votes = collect();

        if ($poll->show_names) {
            $votes = Vote::where('poll_id', $poll->id)
                ->whereNotNull('voter_name')
                ->get();
        }

        return view(
            'polls.results',
            compact(
                'poll',
                'options',
                'total',
                'selectedOptionId',
                'votes',
                'resultRows'
            )
        );
    }

    public function index(): View
    {
        return view('polls.join');
    }

    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:6|alpha_num',
        ]);

        $poll = Poll::where('code', strtoupper(trim($data['code'])))->first();

        if (! $poll) {
            return back()->withInput()->with('error', 'Apklausa su tokiu kodu nerasta.');
        }

        return redirect()->route('polls.show', $poll);
    }

    public function joinByCode(string $code): RedirectResponse
    {
        $poll = Poll::where('code', strtoupper($code))->firstOrFail();

        return redirect()->route('polls.show', $poll);
    }

    public function destroy(Poll $poll)
    {
        // Check if the logged-in user is the poll organizer
        if (!Auth::check() || Auth::id() !== $poll->user_id)
        {
            abort(403);
        }

        try
        {
            $poll->delete();
            return redirect()->route('home')->with('success', 'Apklausa sėkmingai ištrinta!');
        }
        catch (\Exception $e)
        {
            return redirect()->route('home')->with('error', 'Įvyko klaida');
        }
    }
}
