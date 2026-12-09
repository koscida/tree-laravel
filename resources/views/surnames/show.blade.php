@extends('layouts.app')

@section('title', 'Surname')

@section('content')

<div class="container-fluid py-3">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index') }}">Surnames</a>
            </li>
            <li class="breadcrumb-item">
                @php($char = $surname->surname[0])
                <a href="{{ route('surnames.show_letter', $char) }}">{{ $char }}</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                {{ $surname->surname }}
            </li>
        </ol>
    </nav>

    <h1>{{ $surname->surname }}</h1>

    @if($surname->canonical_surname_id == null)
        <div>
            <label>Alt Surnames:</label>
            <ul>
                @foreach($alts as $alt)
                    <li><a href="{{ route('surnames.show', $alt->id) }}">{{ $alt->surname }}</a></li>
                @endforeach
            </ul>
        </div>
    @else
        <div>
            Primary Surname: <a href="{{ route('surnames.show', $primary->id) }}">{{ $primary->surname }}</a>
        </div>
    @endif


</div>

@endsection
