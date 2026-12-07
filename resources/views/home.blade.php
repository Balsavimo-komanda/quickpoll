@extends('layouts.app')

@section('title', 'QuickPoll')

@section('content')
@if (session('success'))
    <div class="d-flex justify-content-center">
        <div class="alert alert-success text-center w-auto px-4 py-2 mb-3">
            {{ session('success') }}
        </div>
    </div>
@endif

@if (session('error'))
    <div class="d-flex justify-content-center">
        <div class="alert alert-danger text-center px-4 py-2">
            {{ session('error') }}
        </div>
    </div>
@endif

<div class="container py-4">

    <h1 class="fw-bold mb-5"> Sveiki atvykę į QuickPoll!</h1>

    <div class="mb-5">
        <p class="fw-normal">
            Kurkite apklausas ir balsuokite greitai.
        </p>

        <a href="{{ route('polls.create') }}" class="btn btn-primary me-2">
            Nauja apklausa
        </a>

        <a href="{{ route('polls.join.form') }}" class="btn btn-outline-secondary">
            Turiu kodą
        </a>
    </div>

    <h2 class="h4 mb-3">Apklausos</h2>

<table class="table table-bordered">
    <thead>
        <tr>
            <th>Apklausos pavadinimas</th>
            <th class="text-nowrap" style="width: 1%;">Veiksmai</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($polls as $poll)
        <tr>
            <td>{{ $poll->title }}</td>
            <td class="text-nowrap">
                <a href="{{ route('polls.show', $poll) }}" class="btn btn-outline-secondary btn-sm">
                    Peržiūrėti apklausą
                </a>

                <a href="{{ route('polls.results', $poll) }}" class="btn btn-primary btn-sm">
                    Peržiūrėti rezultatus
                </a>

                <form action="{{ route('polls.destroy', $poll) }}" method="POST" class="d-inline" onsubmit="return confirm('Ar tikrai norite ištrinti šią apklausą?');">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-danger btn-sm">
                        Ištrinti
                    </button>
                </form>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan="2" class="text-center text-muted py-3">
                Apklausų nėra.
            </td>
        </tr>
    @endforelse
    </tbody>
</table>

</div>
@endsection
