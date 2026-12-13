@extends('layouts.app')

@section('title', 'Import Surnames - Step 1')

@section('content')
    @php
        $importedCount = count($importedSurnames);
        $matchesCount = count($surnameMatches);
        $unmatchedSpellingsCount = count($unmatchedSpellings);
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
                    'stepId' => 1
                ])
            </div>
        </nav>

        <h1 class="h3 mb-4">Import Surnames -- Step 1</h1>

        <div>
            <label>Total Surnames Found: </label><span>{{ $matchesCount }}</span>
            <br/>
            <label>Imported: </label><span>{{ $importedCount }}</span>
            <br/>
            <label>Unmatched: </label><span>{{ $unmatchedSpellingsCount }}</span>
            <br/>

            @if($unmatchedSpellingsCount > 0)
                <form id="surname-import-form" method="post" action="{!! route('file_imports.store_surnames_steps', ['fileUploadId' => $file->id, 'stepId' => 1]) !!}">
                    @csrf
                    <input type="hidden" name="step" value="1"/>
                    <input type="hidden" name="action" value="import_all_surnames"/>
                    <button id="surname-import-button" type="submit" class="btn btn-primary">Import remaining {{ $unmatchedSpellingsCount }} surnames</button>
                </form>

                <!-- Status/progress messages from the AJAX import requests. -->
                <div id="surname-import-results" class="mt-3" aria-live="polite"></div>
            @endif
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

            const button = document.getElementById('surname-import-button');
            const results = document.getElementById('surname-import-results');


            continuousFetch(form, button, results)

            /*
            // Append a single progress/status message line.
            function addMessage(message, type) {
                const line = document.createElement('div');
                line.className = 'alert alert-' + type + ' py-2 mb-2';
                line.textContent = message;
                results.appendChild(line);
            }

            // Show the final completion state and a link to step 2.
            function showDone(nextUrl) {
                addMessage('All surnames have been imported.', 'success');

                const link = document.createElement('a');
                link.className = 'btn btn-success mt-2';
                link.href = nextUrl;
                link.textContent = 'Go to Step 2';
                results.appendChild(link);
            }

            // Send one import batch request; re-submit when more remain.
            async function submitBatch() {
                const formData = new FormData(form);

                try {
                    addMessage('Submitting', 'info');

                    // Use getAttribute because an input named "action" shadows form.action.
                    const response = await fetch(form.getAttribute('action'), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': formData.get('_token'),
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });

                    let data = null;
                    try {
                        data = await response.json();
                    } catch (e) {
                        data = null;
                    }

                    // Handle non-200 responses as errors.
                    if (!response.ok) {
                        const message = data && data.message ? data.message : 'Something went wrong';
                        addMessage(message, 'danger');
                        button.disabled = false;
                        return;
                    }

                    const message = data && data.message ? data.message : 'Batch completed.';
                    const status = data ? data.status : null;

                    if (status === 'pending') {
                        addMessage(message + ' (' + data.remaining + ' remaining)', 'info');
                        // Submit again to import the next batch.
                        await submitBatch();
                        return;
                    }

                    if (status === 'done') {
                        addMessage(message, 'success');
                        showDone(data.next_url);
                        return;
                    }

                    if (status === 'error') {
                        addMessage(message, 'danger');
                        button.disabled = false;
                        return;
                    }

                    addMessage('Something went wrong', 'danger');
                    button.disabled = false;
                } catch (error) {
                    addMessage('Something went wrong', 'danger');
                    button.disabled = false;
                }
            }

            // Intercept the form submit and start the AJAX batch loop.
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                button.disabled = true;
                results.innerHTML = '';
                submitBatch();
            });
            */
        });
    </script>
@endpush
