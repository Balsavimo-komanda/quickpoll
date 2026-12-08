@extends('layouts.app')

@section('title', 'Rezultatai: ' . $poll->title)

@section('content')
@php
    // Lithuanian plural forms: 1 balsas, 2 balsai, 10 balsų, 21 balsas...
    $ltPlural = function (int $n, string $one, string $few, string $many): string {
        $lastTwo = $n % 100;
        $last = $n % 10;

        if ($last === 0 || ($lastTwo >= 11 && $lastTwo <= 19)) {
            return $many;
        }

        return $last === 1 ? $one : $few;
    };
@endphp
<div class="container py-5" style="max-width: 650px;">

    <p><a href="{{ Auth::check() ? route('home') : route('polls.join.form') }}" class="text-decoration-none">← Grįžti į pradžią</a></p>

    <h1 class="mt-4 mb-2">{{ $poll->title }}</h1>
    <p class="text-muted mb-4">Apklausos rezultatai</p>

    @if (session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <p class="mb-4">
        Iš viso balsų: <strong>{{ $total }}</strong>

        {{-- One vote can contain several selections in multiple choice polls --}}
        @if ($poll->allow_multiple)
            <br>
            Iš viso pasirinkimų: <strong>{{ $totalSelections }}</strong>
        @endif
    </p>

    @if ($poll->show_names && $votes->isNotEmpty())
        <p class="mb-4">
            Balsavo:
            @foreach ($votes as $vote)
                <strong>{{ $vote->voter_name }}</strong>
            @endforeach
        </p>
    @endif

    @foreach ($options as $option)
        @php
            $percent = $total > 0
                ? round($option->votes_count / $total * 100)
                : 0;
        @endphp

        <div class="mb-4">
            <div class="d-flex justify-content-between mb-1">
                <strong>{{ $option->text }}</strong>

                <span class="text-muted">
                    {{ $percent }}%
                </span>
            </div>

            @if (in_array((int) $option->id, $selectedOptionIds ?? [], true))
                <small class="text-primary">Tavo balsas</small>
            @endif

            <div class="progress mt-2" style="height: 12px;">
                <div
                    class="progress-bar"
                    role="progressbar"
                    style="width: {{ $percent }}%"
                    aria-valuenow="{{ $percent }}"
                    aria-valuemin="0"
                    aria-valuemax="100">
                </div>
            </div>

            <small class="text-muted">
                @if ($poll->allow_multiple)
                    Pasirinkta {{ $option->votes_count }} {{ $ltPlural($option->votes_count, 'kartą', 'kartus', 'kartų') }}
                @else
                    {{ $option->votes_count }} {{ $ltPlural($option->votes_count, 'balsas', 'balsai', 'balsų') }}
                @endif
            </small>
        </div>
    @endforeach


</div>
@endsection
