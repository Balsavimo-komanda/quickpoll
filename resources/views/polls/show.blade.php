@extends('layouts.app')

@section('title', $poll->title . ' – QuickPoll')

@section('content')

@php
    $votingNotStarted = $poll->starts_at &&
        now()->lt($poll->starts_at);

    $votingEnded = $poll->ends_at &&
        now()->greaterThanOrEqualTo($poll->ends_at);

    $votingAvailable = !$votingNotStarted && !$votingEnded;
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


        {{-- Voting form --}}
        <form method="POST" action="{{ route('polls.vote', $poll) }}" id="vote-form">
            @csrf

            <input type="hidden" name="visitor_id" id="visitor_id">

            <fieldset
                class="mb-4"
                @if ($errors->has('poll_option_ids') || $errors->has('poll_option_ids.*'))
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
                    @if ($poll->allow_multiple)
                        Pasirinkite vieną ar kelis atsakymo variantus
                    @else
                        Pasirinkite vieną atsakymo variantą
                    @endif
                </legend>

                @php
                    // Previously submitted or already saved choices.
                    $checkedOptionIds = array_map('strval', (array) old('poll_option_ids', $selectedOptionIds ?? []));
                @endphp

                @foreach ($poll->options as $option)
                    <label class="d-flex align-items-center gap-2 border rounded p-3 mb-2">

                        {{-- Checkbox if multiple answers are allowed, radio button otherwise --}}
                        <input
                            type="{{ $poll->allow_multiple ? 'checkbox' : 'radio' }}"
                            name="poll_option_ids[]"
                            value="{{ $option->id }}"
                            @checked(in_array((string) $option->id, $checkedOptionIds, true))
                            @unless ($poll->allow_multiple) required @endunless
                        >

                        <span>{{ $option->text }}</span>

                    </label>
                @endforeach

            </fieldset>

            @if ($errors->has('poll_option_ids') || $errors->has('poll_option_ids.*'))
                <div class="alert alert-danger" id="option-error" role="alert">
                    {{ $errors->first('poll_option_ids') ?: $errors->first('poll_option_ids.*') }}
                </div>
            @endif

            <button
                type="submit"
                class="btn btn-primary me-2"
                id="submit-btn"
                disabled
            >
                Kraunama saugos patikra...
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
    const fpPromise = import('https://openfpcdn.io/fingerprintjs/v4')
        .then(FingerprintJS => FingerprintJS.load());

    async function initFingerprint() {
        try {
            const fp = await fpPromise;
            const result = await fp.get();

            document.getElementById('visitor_id').value = result.visitorId;

            const submitBtn = document.getElementById('submit-btn');

            submitBtn.disabled = false;
            submitBtn.textContent = 'Pateikti balsą';

        } catch (error) {
            console.error('Error loading security check:', error);

            const submitBtn = document.getElementById('submit-btn');

            submitBtn.textContent = 'Klaida kraunant patikrą';
        }
    }

    initFingerprint();


    // Multiple choice: at least one checkbox must be selected
    // (the "required" attribute cannot be used, it would require every checkbox).
    const voteForm = document.getElementById('vote-form');

    if (voteForm) {
        const checkboxes = voteForm.querySelectorAll('input[type="checkbox"][name="poll_option_ids[]"]');

        const validateCheckboxes = () => {
            const anyChecked = Array.from(checkboxes).some(checkbox => checkbox.checked);

            checkboxes[0].setCustomValidity(
                anyChecked ? '' : 'Pasirinkite bent vieną atsakymo variantą.'
            );
        };

        if (checkboxes.length > 0) {
            checkboxes.forEach(checkbox => checkbox.addEventListener('change', validateCheckboxes));
            validateCheckboxes();
        }
    }
</script>
@endsection
