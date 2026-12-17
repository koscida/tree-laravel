@extends('layouts.app')

@section('title', 'Surnames')

@section('content')

<div class="container-fluid py-3">

    <h1>Surnames</h1>

    <div class="hstack gap-2 mb-2">
        <a href="{{ route('surnames.index_phonetic') }}">Phonetic</a>
        <a href="{{ route('surnames.index_letter') }}">Letter</a>
    </div>

    <p>Total Primary: {{ count($dataTable) }}</p>

    @include('partials.table', [
        'tableColumns' => $tableColumns,
        'tableData' => $dataTable,
        'dataTree' => 1
    ])

</div>

@endsection
