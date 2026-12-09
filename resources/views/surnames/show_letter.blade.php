@extends('layouts.app')

@section('title', 'Surnames Letter {{ $letter }}')

@section('content')

<div class="container-fluid py-3">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index') }}">Surnames</a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index_letter') }}">Letter</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">{{ $letter }}</li>
        </ol>
    </nav>

    <h1>{{ $letter }}</h1>

    @include('surnames.partials.surnames_candidates_imported', [
        'surnameCandidates' => $surnameCandidates,
        'importedSurnames' => $importedSurnames,
        'cookieName' => 'tree-filters-surnames-'.$letter,
        'redirect' => 'surnames.show_letter',
        'redirectData' => $letter
    ])

</div>

@endsection
