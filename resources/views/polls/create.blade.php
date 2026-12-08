
@extends('layouts.app')

@section('title', 'Nauja apklausa - QuickPoll')

@section('content')
<div class="container py-5" style="max-width: 650px;">

    <h1 class="mb-2">Nauja apklausa</h1>
    <p class="text-muted mb-4">Sukurkite naują apklausą.</p>

    {{-- Validation errors --}}
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('polls.store') }}">
        @csrf

        {{-- Additional poll settings --}}
        <div class="mb-4">
            <button
                class="btn btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#pollSettings"
                aria-expanded="{{ $errors->any() ? 'true' : 'false' }}"
                aria-controls="pollSettings"
            >
                <span>
                    <i class="bi bi-gear me-2"></i>
                    Papildomi apklausos nustatymai
                </span>

                <i class="bi {{ $errors->any() ? 'bi-chevron-up' : 'bi-chevron-down' }}"id="pollSettingsArrow"></i>
            </button>

            <div class="collapse mt-3 {{ $errors->any() ? 'show' : '' }}"id="pollSettings">

                {{-- Results visibility setting --}}
                <div class="mb-3">
                    <div class="form-check">
                        <input type="hidden" name="show_results" value="0">
                        <input
                            type="checkbox"
                            name="show_results"
                            id="show_results"
                            value="1"
                            class="form-check-input"
                            @checked(old('show_results', true))
                        >

                        <label class="form-check-label fw-semibold" for="show_results">
                            Leisti dalyviams matyti apklausos rezultatus
                        </label>
                    </div>

                    <small class="text-muted">
                        Jei nepažymėta, apklausos rezultatus galės matyti tik organizatorius.
                    </small>
                </div>

                {{-- Voter name visibility setting --}}
                <div class="mb-3">
                    <div class="form-check">
                        <input type="hidden" name="show_names" value="0">
                        <input
                            type="checkbox"
                            name="show_names"
                            id="show_names"
                            value="1"
                            class="form-check-input"
                            @checked(old('show_names', false))
                        >

                        <label class="form-check-label fw-semibold" for="show_names">
                            Rodyti dalyvių vardus
                        </label>
                    </div>

                    <small class="text-muted">
                        Jei nepažymėta, apklausos dalyvių vardai nebus rodomi.
                    </small>
                </div>

                {{-- Balsų keitimo nustatymas --}}
                <div class="mb-3">
                    <input type="hidden" name="allow_vote_change" value="0">

                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="allow_vote_change"
                            id="allow_vote_change"
                            value="1"
                            class="form-check-input"
                            aria-describedby="allow-vote-change-help"
                            @checked(old('allow_vote_change', false))
                        >

                        <label
                            class="form-check-label fw-semibold"
                            for="allow_vote_change"
                        >
                            Leisti dalyviams keisti savo balsą
                        </label>
                    </div>

                    <small class="text-muted" id="allow-vote-change-help">
                        Dalyvis galės pasirinkti kitą atsakymą, kol vyksta balsavimas.
                        Bendras balsų skaičius nepadidės.
                    </small>
                </div>

                {{-- Rezultatų atvaizdavimo nustatymas --}}
                <fieldset class="mb-3">
                    <legend class="form-label fw-semibold fs-6">
                        Rezultatų atvaizdavimas
                    </legend>

                    <div class="form-check">
                        <input
                            type="radio"
                            name="results_display"
                            id="results_top_list"
                            value="top_list"
                            class="form-check-input"
                            @checked(old('results_display', 'top_list') === 'top_list')
                            required
                        >

                        <label class="form-check-label" for="results_top_list">
                            Top list – rezultatų sąrašas
                        </label>
                    </div>

                    <div class="form-check">
                        <input
                            type="radio"
                            name="results_display"
                            id="results_pie_chart"
                            value="pie_chart"
                            class="form-check-input"
                            @checked(old('results_display', 'top_list') === 'pie_chart')
                            required
                        >

                        <label class="form-check-label" for="results_pie_chart">
                            Pie chart – skritulinė diagrama
                        </label>
                    </div>

                    <small class="text-muted">
                        Pasirinktą vaizdą matys visi, kuriems leidžiama peržiūrėti rezultatus.
                    </small>
                </fieldset>

                {{--
                    IMPORTANT:
                    Add all new poll settings and configuration
                    options ABOVE this date selection section.
                --}}

                {{-- Voting start date --}}
                <div class="mb-3">
                    <label for="starts_at" class="form-label fw-semibold">
                        Balsavimo pradžia
                    </label>

                    <input
                        type="datetime-local"
                        id="starts_at"
                        name="starts_at"
                        class="form-control"
                        value="{{ old('starts_at') }}"
                    >

                    <small class="text-muted">
                        Jei nenurodyta, balsavimas prasidės iš karto.
                    </small>
                </div>

                {{-- Voting end date --}}
                <div class="mb-3">
                    <label for="ends_at" class="form-label fw-semibold">
                        Balsavimo pabaiga
                    </label>

                    <input
                        type="datetime-local"
                        id="ends_at"
                        name="ends_at"
                        class="form-control"
                        value="{{ old('ends_at') }}"
                    >

                    <small class="text-muted">
                        Jei nenurodyta, balsavimas neturės pabaigos datos.
                    </small>
                </div>

            </div>
        </div>

        {{-- Poll question --}}
        <div class="mb-3">
            <label class="form-label fw-semibold">Klausimas</label>

            <input
                type="text"
                name="title"
                class="form-control"
                value="{{ old('title') }}"
                placeholder="Įveskite klausimą"
                required
            >
        </div>

        {{-- Answer options --}}
        <div class="mb-3">
            <label class="form-label fw-semibold">Atsakymo variantai</label>

            <div id="options">
                @foreach (old('options', ['', '']) as $option)
                    <input
                        type="text"
                        name="options[]"
                        class="form-control mb-2"
                        value="{{ $option }}"
                        placeholder="Atsakymo variantas"
                        required
                    >
                @endforeach
            </div>
        </div>

        {{-- Option management buttons --}}
        <div class="mb-3">
            <button
                type="button"
                class="btn btn-outline-secondary me-2"
                onclick="addOption()"
            >
                + Pridėti variantą
            </button>

            <button
                type="button"
                id="removeOptionBtn"
                class="btn btn-outline-danger"
                onclick="removeOption()"
                disabled
            >
                - Pašalinti variantą
            </button>
        </div>

        {{-- Form actions --}}
        <div>
            <button type="submit" class="btn btn-primary me-2">
                Sukurti apklausą
            </button>

            <a href="{{ route('home') }}" class="btn btn-outline-secondary">
                Atšaukti
            </a>
        </div>

    </form>
</div>

<script>
    // Poll settings collapse arrow
    const pollSettings = document.getElementById('pollSettings');
    const pollSettingsArrow = document.getElementById('pollSettingsArrow');

    if (pollSettings && pollSettingsArrow) {
        pollSettings.addEventListener('show.bs.collapse', function () {
            pollSettingsArrow.classList.remove('bi-chevron-down');
            pollSettingsArrow.classList.add('bi-chevron-up');
        });

        pollSettings.addEventListener('hide.bs.collapse', function () {
            pollSettingsArrow.classList.remove('bi-chevron-up');
            pollSettingsArrow.classList.add('bi-chevron-down');
        });
    }

    // Answer option management
    function updateRemoveButton() {
        const options = document.getElementById('options');
        const removeButton = document.getElementById('removeOptionBtn');

        removeButton.disabled = options.children.length <= 2;
    }

    function addOption() {
        const input = document.createElement('input');

        input.type = 'text';
        input.name = 'options[]';
        input.className = 'form-control mb-2';
        input.placeholder = 'Atsakymo variantas';
        input.required = true;

        document.getElementById('options').appendChild(input);

        updateRemoveButton();
    }

    function removeOption() {
        const options = document.getElementById('options');

        if (options.children.length > 2) {
            options.removeChild(options.lastElementChild);
        }

        updateRemoveButton();
    }

    // Set the correct button state when the page loads
    document.addEventListener('DOMContentLoaded', updateRemoveButton);
</script>
@endsection
