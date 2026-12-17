@extends('layouts.app')

@section('title', 'Import Families - Step 1')

@section('content')
    @php
        // Stay in step 3 after an import; the route needs both the file and the step.
        $redirect = 'file_imports.families_steps';
        $redirectData = [
            'fileUploadId' => $file->id,
            'stepId' => $stepId,
            // Filters
            ...$filters,
        ];
        $redirectRoute = route($redirect, $redirectData);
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
                @include('file_imports.partials.import_families_steps', [
                    'file' => $file,
                    'stepId' => 1
                ])
            </div>
        </nav>

        <h1 class="h3 mb-4">Import Families -- Step 1</h1>

        <div>

        </div>
    </div>

@endsection

@push('scripts')
    <script>
        // Queue surname->canonical alt changes, then save them one-by-one via AJAX.
        document.addEventListener('DOMContentLoaded', function () {

        });
    </script>
@endpush
