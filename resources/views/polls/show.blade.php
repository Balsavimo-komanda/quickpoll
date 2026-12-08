@extends('layouts.app')

@section('title', $poll->title . ' – QuickPoll')

@section('content')

@php
    $votingNotStarted = $poll->starts_at &&
        now()->lt($poll->starts_at);

    $votingEnded = $poll->ends_at &&
        now()->greaterThanOrEqualTo($poll->ends_at);

    $votingAvailable = !$votingNotStarted && !$votingEnded;

    $hasVoted = $selectedOptionId !== null;

    $voteLocked = $hasVoted && ! $poll->allow_vote_change;
@endphp

{{-- Poll sharing information --}}
<div class="container py-5" style="max-width: 650px;">
    <div class="border rounded p-3 mb-4">
        <p class="mb-2">
            Kodas: <strong id="poll-code">{{ $poll->code }}</strong>

            <button
                type="button"
                class="btn btn-sm btn-outline-secondary ms-2"
                onclick="copyText(@js($poll->code), this)"
            >
                Kopijuoti
            </button>
        </p>

        <p class="mb-0">
            Nuoroda:

            <a href="{{ route('polls.join.code', $poll->code) }}">
                {{ route('polls.join.code', $poll->code) }}
            </a>

            <button
                type="button"
                class="btn btn-sm btn-outline-secondary ms-2"
                onclick="copyText(@js(route('polls.join.code', $poll->code)), this)"
            >
                Kopijuoti
            </button>
        </p>
    </div>
</div>

{{-- Voting has not started --}}
@if ($votingNotStarted)
    <div class="d-flex justify-content-center align-items-center my-5">
        <div class="card alert alert-info text-center shadow-sm p-4" style="max-width: 650px; width: 100%;">

            <h5 class="mb-3">
                <i class="bi bi-clock me-2"></i>
                Balsavimas dar neprasidėjo
            </h5>

            <p class="mb-1">
                Balsavimas prasidės:
            </p>

            <strong class="fs-4">
                {{ $poll->starts_at->format('Y-m-d H:i') }}
            </strong>

            <small class="text-muted mt-3">
                Prašome sugrįžti vėliau.
            </small>

            <a
                href="{{ Auth::check() ? route('home') : route('polls.join.form') }}"
                class="btn btn-outline-secondary"
            >
                Grįžti atgal
            </a>

        </div>
    </div>


{{-- Voting has ended --}}
@elseif ($votingEnded)
    <div class="d-flex justify-content-center align-items-center my-5">
        <div class="card alert alert-info text-center shadow-sm p-4" style="max-width: 650px; width: 100%;">

            <h5 class="mb-3">
                <i class="bi bi-clock me-2"></i>
                Balsavimo laikas jau pasibaigė
            </h5>

            <p class="mb-3">
                Jei jau balsavote, galite peržiūrėti apklausos rezultatus.
            </p>

           @if ($poll->show_results || (Auth::check() && Auth::id() === $poll->user_id))
                <a
                    class="btn btn-outline-secondary"
                    href="{{ route('polls.results', $poll) }}"
                >
                    Peržiūrėti rezultatus
                </a>
            @endif

            <a
                href="{{ Auth::check() ? route('home') : route('polls.join.form') }}"
                class="btn btn-outline-secondary"
            >
                Grįžti atgal
            </a>

        </div>
    </div>
@endif

{{-- Voting is available --}}
@if ($votingAvailable)
    <div class="container py-5" style="max-width: 650px;">

        <a
            href="{{ Auth::check() ? route('home') : route('polls.join.form') }}"
            class="text-decoration-none"
        >
            ← {{ Auth::check() ? 'Visos apklausos' : 'Prisijungti prie balsavimo' }}
        </a>

        <h1 class="mt-4 mb-3">
            {{ $poll->title }}
        </h1>


        {{-- Session messages --}}
        @if (session('status'))
            <div class="alert alert-success" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" role="alert">
                {{ session('error') }}
            </div>
        @endif
        {{-- Voting change --}}
        @if ($poll->allow_vote_change)
            <div class="alert alert-info">
                Šioje apklausoje leidžiama keisti balsą, kol vyksta balsavimas.

                @if ($hasVoted)
                    Pasirinkite kitą atsakymą ir spauskite „Pakeisti balsą“.
                @endif
            </div>
        @elseif ($hasVoted)
            <div class="alert alert-info">
                Jūsų balsas užregistruotas.
                Šioje apklausoje balsų keisti negalima.
            </div>
        @else
            <p class="text-muted">
                Pateikto balso šioje apklausoje pakeisti nebus galima.
            </p>
        @endif

        {{-- Voting form --}}
        <form
            method="POST"
            action="{{ route('polls.vote', $poll) }}"
            id="vote-form"
            data-vote-locked="{{ $voteLocked ? 'true' : 'false' }}"
            data-submit-label="{{ $hasVoted ? 'Pakeisti balsą' : 'Pateikti balsą' }}"
        >
            @csrf

            <input type="hidden" name="visitor_id" id="visitor_id">

            <fieldset
                class="mb-4"
                @disabled($voteLocked)
                @if ($errors->has('poll_option_id'))
                    aria-describedby="option-error"
                @endif
            >
                @if ($poll->show_names)
                    <div class="mb-5">
                        <label for="voter_name" class="form-label">
                            Jūsų vardas (neprivaloma)
                        </label>

                        <input
                            type="text"
                            name="voter_name"
                            id="voter_name"
                            class="form-control"
                            maxlength="255"
                            value="{{ old('voter_name') }}"
                            placeholder="Įveskite vardą"
                        >
                    </div>
                @endif

                <legend class="h5 mb-3">
                    Pasirinkite vieną atsakymo variantą
                </legend>

                @foreach ($poll->options as $option)
                    <label class="d-flex align-items-center gap-2 border rounded p-3 mb-2">

                        <input
                            type="radio"
                            name="poll_option_id"
                            value="{{ $option->id }}"
                            @checked(is_scalar(old('poll_option_id', $selectedOptionId)) && (string) old('poll_option_id', $selectedOptionId) === (string) $option->id)
                            required
                        >

                        <span>{{ $option->text }}</span>

                    </label>
                @endforeach

            </fieldset>

            @error('poll_option_id')
                <div class="alert alert-danger" id="option-error" role="alert">
                    {{ $message }}
                </div>
            @enderror

            <button
                type="submit"
                class="btn btn-primary me-2"
                id="submit-btn"
                disabled
            >
                {{ $voteLocked ? 'Balsas jau pateiktas' : 'Kraunama saugos patikra...' }}
            </button>

            @if ($poll->show_results || (Auth::check() && Auth::id() === $poll->user_id))
                <a
                    class="btn btn-outline-secondary"
                    href="{{ route('polls.results', $poll) }}"
                >
                    Peržiūrėti rezultatus
                </a>
            @endif

        </form>
    </div>
@endif

{{-- JavaScript functionality --}}
<script>
    // Copy poll code or link
    function copyText(text, btn) {
        const done = () => {
            const old = btn.textContent;

            btn.textContent = 'Nukopijuota!';

            setTimeout(() => btn.textContent = old, 1500);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done);
        } else {
            const input = document.createElement('input');

            input.value = text;
            document.body.appendChild(input);
            input.select();

            document.execCommand('copy');
            document.body.removeChild(input);

            done();
        }
    }

    // Initialize browser fingerprint
    async function initFingerprint() {
        const voteForm = document.getElementById('vote-form');

        if (!voteForm || voteForm.dataset.voteLocked === 'true')
            return;

        try {
            const FingerprintJS = await import(
            'https://openfpcdn.io/fingerprintjs/v4'
            );

            const fp = await FingerprintJS.load();
            const result = await fp.get();

            document.getElementById('visitor_id').value = result.visitorId;

            const submitBtn = document.getElementById('submit-btn');

            submitBtn.disabled = false;
            submitBtn.textContent = voteForm.dataset.submitLabel;
        } catch (error) {
            console.error('Error loading security check:', error);

            const submitBtn = document.getElementById('submit-btn');

            submitBtn.textContent = 'Klaida kraunant patikrą';
        }
    }

    initFingerprint();
</script>
@endsection
