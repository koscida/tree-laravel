@extends('layouts.app')

@section('title', 'Import Surnames - Step 2')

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
            <p>Reduce duplicate primary surname metaphones</p>

            <p>Metaphones with dups: {{ $primaryDups }}</p>

            <form id="surname-import-form" method="post" action="{!! route('file_imports.store_surnames_steps', ['fileUploadId' => $file->id]) !!}">
                @csrf
                <input type="hidden" name="step" value="2"/>
                <input type="hidden" name="action" value="reduce_duplicates"/>
                <button id="surname-form-button" type="submit" class="btn btn-primary">Reduce {{ $primaryDups }} duplicates</button>
            </form>

            <!-- Status/progress messages from the AJAX import requests. -->
            <div id="surname-results" class="mt-3" aria-live="polite"></div>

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

@push('scripts')
    <script>
        // Handle the surname import as repeated AJAX batches until done.
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('surname-import-form');
            if (!form) {
                return;
            }

            const button = document.getElementById('surname-form-button');
            const results = document.getElementById('surname-results');

            continuousFetch(form, button, results);
        });
    </script>
@endpush
