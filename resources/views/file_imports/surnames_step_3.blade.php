@extends('layouts.app')

@section('title', 'Import Surnames - Step 3')

@section('content')
    @php
        // Stay in step 3 after an import; the route needs both the file and the step.
        $redirect = 'file_imports.surnames_steps';
        $redirectData = [
            'fileUploadId' => $file->id,
            'stepId' => $stepId,
        ];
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

        <h1 class="h3 mb-4">Import Surnames -- Step 3</h1>

        <div>
            <p>Reduce similar primary surname spellings</p>

            {{-- <form id="surname-import-form" method="post" action="{!! route('file_imports.store_surnames_steps', ['fileUploadId' => $file->id]) !!}">
                @csrf
                <input type="hidden" name="step" value="{{ $stepId }}"/>
                <input type="hidden" name="action" value="reduce_similar"/>
                <button id="surname-form-button" type="submit" class="btn btn-primary">Reduce {!! count($closedGroups) !!} closed groups</button>
            </form> --}}

            <!-- Status/progress messages from the AJAX import requests. -->
            <div id="surname-results" class="mt-3" aria-live="polite"></div>

            @foreach ($primarySurnames as $primarySurname)
                @php
                    // Card color
                    $cardClass = 'text-bg-warning';
                    if (in_array($primarySurname->surname, $closedGroups) || in_array($primarySurname->surname, $closedGroupDups)) {
                        $cardClass = 'text-bg-success';
                    }
                @endphp
                <div class="card mb-3">
                    <div class="card-header {{ $cardClass }}">{{ $primarySurname->surname ?? "-" }} ({{ $primarySurname->metaphone ?? "-" }}) (ID: {{ $primarySurname->id }})</div>
                    <div class="card-body">
                        <p>Connections: {{ $primarySurname->connection_count }} ({{ $primarySurname->total_connection_count }})</p>
                        <div class="mb-2">
                            @include('surnames.partials.actions', [
                                'surname' => $primarySurname,
                                'redirect' => $redirect,
                                'redirectData' => $redirectData,
                            ])
                        </div>
                        <div class="hstack gap-1">
                            @foreach ($matches[$primarySurname->surname] as $matchSurname => $matchData)

                                <div class="border p-1">
                                    <p><b>{{ $matchSurname }}</b> ({{ $matchData['surname']->metaphone }}) (ID: {{ $matchData['surname']->id }})</p>
                                    <p>Similarity: {{ $matchData['similarity'] }} ({{ $matchData['percentage'] }} %)</p>
                                    <p>Connections: {{ $matchData['surname']->connection_count }} ({{ $matchData['surname']->total_connection_count }})</p>
                                    @include('surnames.partials.actions', [
                                        'surname' => $matchData['surname'],
                                        'redirect' => $redirect,
                                        'redirectData' => $redirectData,
                                        'canonical_surname_id' => $primarySurname->id,
                                    ])
                                </div>

                            @endforeach
                        </div>
                    </div>
                </div>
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
