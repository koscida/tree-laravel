@extends('layouts.app')

@section('title', 'Import Surnames - Step 1')

@section('content')
    @php
    @endphp
    <div class="container-fluid py-3">
        <nav aria-label="breadcrumb" class="row">
            <div class="col-md-6">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item">
                        <a href="{{ route('file_imports.index') }}">File Imports</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('file_imports.show', [ 'fileUploadId' => $file->id ]) }}">{{ $file->filename }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('file_imports.surnames', [ 'fileUploadId' => $file->id ]) }}">Import Surnames</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Steps</li>
                </ol>
            </div>
            <div class="col-md-6">
                @include('file_imports.partials.import_surnames_steps', [
                    'file' => $file,
                    'stepId' => 2
                ])
            </div>
        </nav>

        <h1 class="h3 mb-4">Import Surnames -- Step 2</h1>

        <div>
            <label>Duplicate primary metaphones</label>
            @foreach ($primarySurnames as $metaphone => $surnames)
                @if(count($surnames) > 1)
                    <div class="card mb-3" data-metaphone="{{ $metaphone }}">
                        <div class="card-header">{{ $metaphone ?? "-" }}</div>
                        <div class="card-body">
                            <div class="row">
                                @foreach ($surnames as $surname)
                                    <div class="col">
                                        <p><b>{{ $surname->surname }}</b></p>
                                        <p>Connections: {{ $surname->connection_count }}</p>
                                        <p>Alts: {{ count($altSurnames[$surname->id] ?? []) }}</p>
                                        @if(count($altSurnames[$surname->id] ?? []) > 1)
                                            <ul>
                                                @foreach ($altSurnames[$surname->id] as $alt)
                                                    <li>{{ $alt->surname }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

    </div>

@endsection
