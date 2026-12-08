<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Vote;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
            'allow_multiple' => ['sometimes', 'boolean'],
        ]);

        // The start time cannot be later than the end time.
        // If either value is missing, no comparison is necessary.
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

        $poll = Poll::create([
            'title' => $data['title'],
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'show_results' => $request->boolean('show_results'),
            'show_names' => $request->boolean('show_names'),
            'allow_multiple' => $request->boolean('allow_multiple'),
        ]);

        foreach ($data['options'] as $text) {
            $poll->options()->create([
                'text' => $text,
            ]);
        }

        $poll->user_id = $request->user()->id;
        $poll->save();

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', 'Apklausa sukurta!');
    }

    public function show(Request $request, Poll $poll): View
    {
        $poll->load('options');

        return view('polls.show', [
            'poll' => $poll,
            'selectedOptionIds' => $this->selectedOptionIds($request, $poll),
        ]);
    }

    public function vote(Request $request, Poll $poll)
    {
        // Check whether voting has started.
        if (
            $poll->starts_at &&
            now()->lt($poll->starts_at)
        ) {
            return back()->with(
                'error',
                'Balsavimas dar neprasidėjo.'
            );
        }

        // Check whether voting has ended.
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
            // Single choice polls accept exactly one option,
            // multiple choice polls accept one or more options.
            'poll_option_ids' => array_filter([
                'required',
                'array',
                'min:1',
                $poll->allow_multiple ? null : 'max:1',
            ]),
            // Every option must exist and belong to THIS poll.
            'poll_option_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('poll_options', 'id')->where('poll_id', $poll->id),
            ],
            'visitor_id' => 'required|string|max:255',
            'voter_name' => 'nullable|string|max:255'
        ], [
            'poll_option_ids.required' => $poll->allow_multiple
                ? 'Pasirinkite bent vieną atsakymo variantą.'
                : 'Pasirinkite atsakymo variantą.',
            'poll_option_ids.min' => 'Pasirinkite bent vieną atsakymo variantą.',
            'poll_option_ids.max' => 'Šioje apklausoje galima pasirinkti tik vieną atsakymo variantą.',
            'poll_option_ids.*.integer' => 'Pasirinktas netinkamas atsakymo variantas.',
            'poll_option_ids.*.distinct' => 'Tas pats atsakymo variantas pasirinktas kelis kartus.',
            'poll_option_ids.*.exists' => 'Pasirinktas netinkamas atsakymo variantas.',
        ]);

        $optionIds = array_map('intval', $data['poll_option_ids']);

        try {
            // One submitted vote (ballot) with one or more selections.
            DB::transaction(function () use ($poll, $request, $optionIds) {
                $vote = Vote::create([
                    'poll_id' => $poll->id,
                    'visitor_id' => $request->visitor_id,
                    'voter_name' => $request->input('voter_name')
                ]);

                $vote->options()->attach($optionIds);
            });
        } catch (QueryException $e) {
            if ($e->errorInfo[1] == 1062 || str_contains($e->getMessage(), 'UNIQUE constraint')) {
                $request->session()->put('poll_visitors.'.$poll->id, $request->visitor_id);

                if ($poll->show_results) {
                    return redirect()->route('polls.results', $poll)
                        ->with('error', 'Jūs jau balsavote šioje apklausoje!');
                }

                return redirect()->route('polls.show', $poll)
                    ->with('error', 'Jūs jau balsavote šioje apklausoje!');
            }

            throw $e;
        }

        $request->session()->put('poll_visitors.'.$poll->id, $request->visitor_id);
        $request->session()->put('poll_votes.'.$poll->id, $optionIds);

        // Redirect depending on whether participants can see results.
        if ($poll->show_results) {
            return redirect()->route('polls.results', $poll);
        }

        return redirect()
            ->route('polls.show', $poll)
            ->with('status', 'Jūsų balsas sėkmingai užregistruotas!');
    }

    public function results(Request $request, Poll $poll): View|RedirectResponse
    {
        $isOrganizer = Auth::check() && Auth::id() === $poll->user_id;

        if (! $poll->show_results && ! $isOrganizer) {
            return redirect()
                ->route('polls.show', $poll)
                ->with('error', 'Šios apklausos rezultatai dalyviams nepasiekiami.');
        }

        $visitorId = $request->session()->get('poll_visitors.'.$poll->id);

        $hasVoted = $visitorId && Vote::where('poll_id', $poll->id)
            ->where('visitor_id', $visitorId)
            ->exists();

        if (! $hasVoted  && ! $isOrganizer) {
            return redirect()->route('polls.show', $poll)
                ->with('error', 'Rezultatus galėsite matyti po balsavimo.');
        }

        // votes_count = how many times each option was selected.
        $options = PollOption::where('poll_id', $poll->id)->withCount('votes')->get();

        // Submitted votes (one per participant) and selected answers are counted separately.
        $total = Vote::where('poll_id', $poll->id)->count();
        $totalSelections = $options->sum('votes_count');

        $selectedOptionIds = $this->selectedOptionIds($request, $poll);

        $votes = collect();

        if ($poll->show_names) {
            $votes = Vote::where('poll_id', $poll->id)->whereNotNull('voter_name')->get();
        }

        return view('polls.results', compact('poll', 'options', 'total', 'totalSelections', 'selectedOptionIds', 'votes'));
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

    /**
     * Option IDs this visitor selected, stored in the session after voting.
     * (array) also supports older sessions where a single ID was stored.
     */
    private function selectedOptionIds(Request $request, Poll $poll): array
    {
        return array_map(
            'intval',
            (array) $request->session()->get('poll_votes.'.$poll->id, [])
        );
    }
}
