@extends('layouts.app')

@section('title', 'Imports')

@section('content')

<div class="container-fluid py-3">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index') }}">Surnames</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Phonetic</li>
        </ol>
    </nav>

    <h1>Phonetic</h1>

    <div class="hstack gap-2">
        <a href="{{ route('surnames.index_metaphone') }}">Metaphone</a>
    </div>

    <div>
        <form method="POST" action="{{ route('surnames.store_phonetic') }}"  class="vstack gap-2">
            @csrf

            <div>Has metaphone: {{ $metaphoneCount }} / {{ $surnameCount }}</div>

            <div>Has soundex: {{ $soundexCount }} / {{ $surnameCount }}</div>

            <button class="btn btn-primary" type="submit" name="action" value="missing">Process remaining surnames phonetically</button>

            <button class="btn btn-primary" type="submit" name="action" value="all">Re-process all surnames phonetically</button>
        </form>
    </div>

</div>

@endsection
