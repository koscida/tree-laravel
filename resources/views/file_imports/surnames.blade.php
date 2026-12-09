@extends('layouts.app')

@section('title', 'Import Surnames')

@section('content')
    @php
    if($surnameCandidates == []) {
        $surnameCandidatesCount = 0;
        $surnameCandidatesDoneCount = 0;
        $surnameCandidatesReferenceCount = 0;
        $surnameCandidatesConnectionCount = 0;

        $surnameCandidatesDonePerc = 0;
        $surnameReferencessDonePerc = 0;
    } else {
        $surnameCandidatesCount = count($surnameCandidates);
        $surnameCandidatesDoneCount = array_reduce($surnameCandidates, function($c, $s){ return $c + ($s['reference_count'] == $s['connection_count'] ? 1 : 0); }, 0);
        $surnameCandidatesReferenceCount = array_reduce($surnameCandidates, function($c, $s){ return $c + ($s['reference_count'] ?? 0); }, 0);
        $surnameCandidatesConnectionCount = array_reduce($surnameCandidates, function($c, $s){ return $c + ($s['connection_count'] ?? 0); }, 0);

        $surnameCandidatesDonePerc = round(($surnameCandidatesDoneCount / $surnameCandidatesCount) * 100);
        $surnameReferencessDonePerc = round(($surnameCandidatesConnectionCount / $surnameCandidatesReferenceCount) * 100);
    }

    if($importedSurnames == []) {
        $importedSurnamesCount = 0;
        $importedSurnamesPrimaryCount = 0;
        $importedSurnamesPrimaryPerc = 0;
        $importedSurnamesSecondaryCount = 0;
        $importedSurnamesSecondaryPerc = 0;
    } else {
        $importedSurnamesCount = count($importedSurnames);
        $importedSurnamesPrimaryCount = $importedSurnames->reduce(function($c, $s){ return $c + (is_null($s['canonical_surname_id']) ? 1 : 0); }, 0);
        $importedSurnamesPrimaryPerc = round(($importedSurnamesPrimaryCount / $importedSurnamesCount) * 100);
        $importedSurnamesSecondaryCount = $importedSurnames->reduce(function($c, $s){ return $c + (is_null($s['canonical_surname_id']) ? 0 : 1); }, 0);
        $importedSurnamesSecondaryPerc = round(($importedSurnamesSecondaryCount / $importedSurnamesCount) * 100);
    }
    @endphp
    <div class="container-fluid py-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('file_imports.index') }}">File Imports</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('file_imports.show', [ 'fileUploadId' => $file->id ]) }}">{{ $file->filename }}</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Import Surnames</li>
            </ol>
        </nav>

        <h1 class="h3 mb-4">Import Surnames</h1>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-2 mb-2">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 card-title">Surnames in the file</h2>

                        <div class="d-grid align-items-center" style="grid-template-columns: 1fr 1fr;">
                            <div>
                                <label>Surnames</label>:
                                <span>
                                    {{ $surnameCandidatesDoneCount }} / {{ $surnameCandidatesCount }}
                                    ({{ $surnameCandidatesDonePerc }}%)
                                </span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Surnames done percent" aria-valuenow="{{ $surnameCandidatesDonePerc }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $surnameCandidatesDonePerc }}%"></div>
                            </div>

                            <div>
                                <label>References</label>:
                                <span>
                                    {{ $surnameCandidatesConnectionCount }} / {{ $surnameCandidatesReferenceCount }}
                                    ({{ $surnameReferencessDonePerc }}%)
                                </span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="References done percent" aria-valuenow="{{ $surnameReferencessDonePerc }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $surnameReferencessDonePerc }}%"></div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 card-title">Imported surnames</h2>
                        <div class="d-grid align-items-center" style="grid-template-columns: 1fr 1fr;">
                            <div>
                                <label>Surnames</label>:
                                <span>
                                    {{ $importedSurnamesCount }}
                                </span>
                            </div>
                            <div></div>

                            <div>
                                <label>Primary</label>:
                                <span>
                                    {{ $importedSurnamesPrimaryCount }}
                                    ({{ $importedSurnamesPrimaryPerc }}%)
                                </span>
                                <label>Alternative</label>:
                                <span>
                                    {{ $importedSurnamesSecondaryCount }}
                                    ({{ $importedSurnamesSecondaryPerc }}%)
                                </span>
                            </div>
                            <div class="progress" role="progressbar" aria-label="Primary/Secondary ratio" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: {{ $importedSurnamesPrimaryPerc }}%" aria-valuenow="{{ $importedSurnamesPrimaryPerc }}"></div>
                                <div class="progress-bar bg-info" style="width: {{ $importedSurnamesSecondaryPerc }}%" aria-valuenow="{{ $importedSurnamesSecondaryPerc }}"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @include('surnames.partials.surnames_candidates_imported', [
            'surnameCandidates' => $surnameCandidates,
            'importedSurnames' => $importedSurnames,
            'cookieName' => 'tree-filters-file-imports-'.$file->id.'-surnames',
            'redirect' => 'file_imports.surnames',
            'redirectData' => $file->id
        ])

    </div>

@endsection
