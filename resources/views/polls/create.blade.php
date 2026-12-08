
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
                aria-expanded="false"
                aria-controls="pollSettings"
            >
                <span>
                    <i class="bi bi-gear me-2"></i>
                    Papildomi apklausos nustatymai
                </span>

                <i class="bi bi-chevron-down" id="pollSettingsArrow"></i>
            </button>

            <div class="collapse mt-3" id="pollSettings">

                {{-- Results visibility setting --}}
                <div class="mb-3">
                    <div class="form-check">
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

                {{-- Multiple answer selection setting --}}
                <div class="mb-3">
                    <div class="form-check">
                        <input
                            type="checkbox"
                            name="allow_multiple"
                            id="allow_multiple"
                            value="1"
                            class="form-check-input"
                            @checked(old('allow_multiple', false))
                        >

                        <label class="form-check-label fw-semibold" for="allow_multiple">
                            Leisti pasirinkti kelis atsakymo variantus
                        </label>
                    </div>

                    <small class="text-muted">
                        Jei nepažymėta, dalyviai galės pasirinkti tik vieną atsakymo variantą.
                    </small>
                </div>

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
