@extends('layouts.app')

@section('title', 'Rezultatai: ' . $poll->title)

@section('content')
    <div class="container py-5" style="max-width: 650px;">

        <p>
            <a
                href="{{ Auth::check() ? route('home') : route('polls.join.form') }}"
                class="text-decoration-none"
            >
                ← Grįžti į pradžią
            </a>
        </p>

        <h1 class="mt-4 mb-2">{{ $poll->title }}</h1>
        <p class="text-muted mb-4">Apklausos rezultatai</p>

        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        <p class="mb-4">
            Iš viso balsų: <strong>{{ $total }}</strong>
        </p>

        @if ($poll->show_names && $votes->isNotEmpty())
            <p class="mb-4">
                Balsavo:

                @foreach ($votes as $vote)
                    <strong>{{ $vote->voter_name }}</strong>
                @endforeach
            </p>
        @endif

        @if (session('status'))
            <div class="alert alert-success" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($total === 0)
            <div
                class="alert alert-info"
                role="status"
                id="no-votes-message"
            >
                Šioje apklausoje dar nėra balsų.
                Rezultatai bus rodomi, kai bus pateiktas pirmasis balsas.
            </div>
        @elseif ($poll->results_display === 'pie_chart')
            @include('polls.partials.results-pie-chart')
        @else
            @include('polls.partials.results-top-list')
        @endif

        @if ($poll->allow_vote_change)
            <p class="text-muted mt-4">
                Kol vyksta balsavimas, savo pasirinkimą galite pakeisti
                apklausos puslapyje.
            </p>

            <a
                href="{{ route('polls.show', $poll) }}"
                class="btn btn-outline-primary"
            >
                Grįžti į balsavimą
            </a>
        @endif

    </div>
@endsection
