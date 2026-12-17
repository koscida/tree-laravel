@extends('layouts.app')

@section('title', 'Import Surnames - Step 3')

@section('content')
    @php
        // Stay in step 3 after an import; the route needs both the file and the step.
        $redirect = 'file_imports.surnames_steps';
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
                @include('file_imports.partials.import_surnames_steps', [
                    'file' => $file,
                    'stepId' => 3
                ])
            </div>
        </nav>

        <h1 class="h3 mb-4">Import Surnames -- Step 3</h1>

        <div>
            <div>
                <p>Reduce similar primary surname spellings</p>
                <p>Primary Surnames: {!! count($primarySurnames) !!}</p>
                <p>Matches: {!! count($matchSurnames['primary'] ?? []) !!} primary / {!! count($matchSurnames['alt'] ?? []) !!} alt</p>
            </div>

            {{-- Search and filters; every control shows or hides whole metaphone cards. --}}
            <div id="surname-filters" class="card mb-3 p-2">
                <form method="GET" action="{!! $redirectRoute !!}">
                    <div class="card-body">

                        <div class="row g-3 mb-1">
                            <div class="col-md-3">
                                <label for="grouping-status" class="form-label">Grouping Status</label>
                                <select class="form-select form-select-sm" id="grouping-status" name="groupingStatus">
                                    @php
                                    $groupingStatuses = [
                                        [ 'value' => 'closed', 'label' => 'Closed'],
                                        [ 'value' => 'mixed', 'label' => 'Mixed'],
                                        [ 'value' => 'all', 'label' => 'Show All'],
                                    ]
                                    @endphp
                                    @foreach ($groupingStatuses as $data)
                                        <option value="{{ $data['value'] }}"  {!! $filters['groupingStatus'] == $data['value'] ? 'selected' : '' !!}>{{ $data['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label for="show-no-matches" class="form-label">Show surnames with no matches</label>
                                <select class="form-select form-select-sm" id="show-no-matches" name="showNoMatches">
                                    @php
                                    $noMatches = [
                                        [ 'value' => 1, 'label' => 'Yes'],
                                        [ 'value' => 0, 'label' => 'No'],
                                    ]
                                    @endphp
                                    @foreach ($noMatches as $data)
                                        <option value="{{ $data['value'] }}"  {!! $filters['showNoMatches'] == $data['value'] ? 'selected' : '' !!}>{{ $data['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label for="include-alts" class="form-label">Include alts</label>
                                <select class="form-select form-select-sm" id="include-alts" name="includeAlts">
                                    @php
                                    $noMatches = [
                                        [ 'value' => 0, 'label' => 'No'],
                                        [ 'value' => 1, 'label' => 'Yes'],
                                    ]
                                    @endphp
                                    @foreach ($noMatches as $data)
                                        <option value="{{ $data['value'] }}"  {!! $filters['includeAlts'] == $data['value'] ? 'selected' : '' !!}>{{ $data['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                        </div>

                        <div class="row mb-1">

                            <div class="col-md-3">
                                <label for="primary-connection-type" class="form-label">Primary Connections</label>
                                <select class="form-select form-select-sm" id="primary-connection-type" name="primaryConnectionType">
                                    @php
                                    $connectionTypes = [
                                        [ 'value' => 'self', 'label' => 'Self'],
                                        [ 'value' => 'total', 'label' => 'Total'],
                                    ]
                                    @endphp
                                    @foreach ($connectionTypes as $data)
                                        <option value="{{ $data['value'] }}"  {!! $filters['primaryConnectionType'] == $data['value'] ? 'selected' : '' !!}>{{ $data['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                @include('partials.double_range', [
                                    'label' => 'Primary Connections',
                                    'range' => [0, $filters['primaryConnectionsMaxRange']],
                                    'step' => 50,
                                    'minName' => 'primaryConnectionsMin',
                                    'minValue' => $filters['primaryConnectionsMin'],
                                    'maxName' => 'primaryConnectionsMax',
                                    'maxValue' => $filters['primaryConnectionsMax'],
                                ])
                            </div>

                            <div class="col-md-3">
                                <label for="match-connection-type" class="form-label">Match Connections</label>
                                <select class="form-select form-select-sm" id="match-connection-type" name="matchConnectionType">
                                    @foreach ($connectionTypes as $data)
                                        <option value="{{ $data['value'] }}"  {!! $filters['matchConnectionType'] == $data['value'] ? 'selected' : '' !!}>{{ $data['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                @include('partials.double_range', [
                                    'label' => 'Match Connections',
                                    'range' => [0, $filters['matchConnectionsMaxRange']],
                                    'step' => 50,
                                    'minName' => 'matchConnectionsMin',
                                    'minValue' => $filters['matchConnectionsMin'],
                                    'maxName' => 'matchConnectionsMax',
                                    'maxValue' => $filters['matchConnectionsMax'],
                                ])
                            </div>
                        </div>

                        <div class="row mb-1">

                            <div class="col-md-3">
                                <label for="limit-matches" class="form-label">Limit Matches</label>
                                <select class="form-select form-select-sm" id="show-no-matches" name="limitMatches">
                                    @php
                                    $noMatches = [
                                        [ 'value' => 0, 'label' => 'Show All'],
                                        [ 'value' => 3, 'label' => 'Top 3'],
                                        [ 'value' => 5, 'label' => 'Top 5'],
                                        [ 'value' => 10, 'label' => 'Top 10'],
                                    ]
                                    @endphp
                                    @foreach ($noMatches as $data)
                                        <option value="{{ $data['value'] }}"  {!! $filters['limitMatches'] == $data['value'] ? 'selected' : '' !!}>{{ $data['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-3">
                                @include('partials.double_range', [
                                    'label' => 'Similarity Value',
                                    'range' => [3, 15],
                                    'step' => 1,
                                    'minName' => 'simValueMin',
                                    'minValue' => $filters['simValueMin'],
                                    'maxName' => 'simValueMax',
                                    'maxValue' => $filters['simValueMax'],
                                ])
                            </div>

                            <div class="col-md-3">
                                @include('partials.double_range', [
                                    'label' => 'Similarity Percent',
                                    'range' => [50, 100],
                                    'step' => 5,
                                    'minName' => 'simPercMin',
                                    'minValue' => $filters['simPercMin'],
                                    'maxName' => 'simPercMax',
                                    'maxValue' => $filters['simPercMax'],
                                ])
                            </div>

                        </div>

                    </div>
                    <div>
                        <button type="submit" class="btn btn-outline-primary">Filter</button>
                    </div>
                </form>
            </div>

            {{-- Left: surname cards. Right: queued alt changes to save one-by-one. --}}
            <div class="row">
                <div class="col-lg-9">

                    @php
                        $linear_color = function (string $from, string $to, float $ratio): string {
                            // Normalize ratio to the 0..1 range.
                            $ratio = max(0.0, min(1.0, $ratio));

                            // Convert hex color strings (with or without #) to integers.
                            $fromInt = (int) hexdec(ltrim($from, '#'));
                            $toInt = (int) hexdec(ltrim($to, '#'));

                            $rf = ($fromInt >> 16) & 0xFF;
                            $gf = ($fromInt >> 8) & 0xFF;
                            $bf = $fromInt & 0xFF;
                            $rt = ($toInt >> 16) & 0xFF;
                            $gt = ($toInt >> 8) & 0xFF;
                            $bt = $toInt & 0xFF;

                            // Interpolate each channel as an integer to avoid float-to-int warnings.
                            $r = (int) round($rf + (($rt - $rf) * $ratio));
                            $g = (int) round($gf + (($gt - $gf) * $ratio));
                            $b = (int) round($bf + (($bt - $bf) * $ratio));

                            $color = ($r << 16) | ($g << 8) | $b;

                            return str_pad(dechex($color), 6, '0', STR_PAD_LEFT);
                        };
                    @endphp

                    @foreach ($primarySurnames as $primarySurname)
                        {{-- Compute the grouping state here so the @if directive stays simple. --}}
                        @php
                            $isClosed = in_array($primarySurname->surname, $closedGroups) || in_array($primarySurname->surname, $closedGroupDups);
                            $cardClass = $isClosed ? 'text-bg-success' : 'text-bg-warning';
                            $showCard = $filters['groupingStatus'] === 'all'
                                || ($filters['groupingStatus'] === 'closed' && $isClosed)
                                || ($filters['groupingStatus'] === 'mixed' && !$isClosed);
                        @endphp

                        @if($showCard)
                            <div class="card mb-3 surname-card" data-surname-id="{{ $primarySurname->id }}" data-surname-name="{{ $primarySurname->surname }}">
                                <div class="card-header {{ $cardClass }}">
                                    {{ $primarySurname->surname ?? "-" }}
                                    ({{ $primarySurname->metaphone ?? "-" }})
                                    (ID: {{ $primarySurname->id }})
                                </div>
                                <div class="card-body">
                                    <p>Connections: {{ $primarySurname->connection_count }} ({{ $primarySurname->total_connection_count }})</p>
                                    <div class="mb-2">
                                        @include('surnames.partials.actions', [
                                            'surname' => $primarySurname,
                                            'redirect' => $redirect,
                                            'redirectData' => $redirectData,
                                        ])
                                    </div>

                                    {{-- Queue this primary surname as an alt of another canonical surname. --}}
                                    <div class="mb-2 d-flex gap-1 align-items-center flex-wrap">
                                        <input type="number" class="form-control form-control-sm surname-canonical-input" value="{{ $primarySurname->id }}" style="width: 110px;" aria-label="Canonical surname id">
                                        <button type="button" class="btn btn-sm btn-outline-secondary surname-queue-btn">Queue as alt</button>
                                    </div>

                                    @foreach($matches as $matchKey => $matchKeySurnames)
                                        @if(array_key_exists($primarySurname->surname, $matchKeySurnames) && count($matchKeySurnames[$primarySurname->surname]) > 0)
                                            <hr/>
                                            <b>{!! e(ucfirst($matchKey)) !!} Matches</b>
                                            <div class="d-flex flex-row gap-1 flex-wrap">
                                                @foreach ($matchKeySurnames[$primarySurname->surname] as $matchSurname => $matchData)
                                                    <div class="border p-1 surname-match" data-surname-id="{{ $matchData['surname']->id }}" data-surname-name="{{ $matchSurname }}">
                                                        <p>
                                                            <b>{{ $matchSurname }}</b> ({{ $matchData['surname']->metaphone }}) (ID:{{ $matchData['surname']->id }})
                                                            @if(($matchData['surname']->canonical_surname) !== null)
                                                                <br/>
                                                                [Primary: <b>{{ $matchData['surname']->canonical_surname }}</b> (ID:{{ $matchData['surname']->canonical_surname_id }})]
                                                            @endif
                                                        </p>

                                                        <div>Similarity:</div>
                                                        <div class="d-grid" style="grid-template-columns: 20px 1fr 20px 1fr">
                                                            @php
                                                                $simValueColor = $linear_color('#ff0000', '#00ff00', (($matchData['similarity']-3)/max(strlen($primarySurname->surname), strlen($matchData['surname']->surname))) );
                                                                $simPercColor = $linear_color('#ff0000', '#00ff00', (($matchData['percentage']-50)/(100-50)) );
                                                            @endphp
                                                            <div style="background: #{{ $simValueColor }};"></div>
                                                            <div class="p-1" style="border: 1px solid #{{ $simValueColor }};">{{ $matchData['similarity'] }}</div>
                                                            <div style="background: #{{ $simPercColor }};"></div>
                                                            <div class="p-1" style="border: 1px solid #{{ $simPercColor }};">{{ round($matchData['percentage'],1) }} %</div>
                                                        </div>

                                                        <div>Connections:</div>
                                                        <div class="d-grid" style="grid-template-columns: 20px 1fr 20px 1fr">
                                                            @php
                                                                $conn = $matchData['surname']->connection_count;
                                                                if($conn < 100) {
                                                                    $conColor = $linear_color('#ff0000', '#ffbbbb', ($conn/100) );
                                                                } elseif($conn < 1000) {
                                                                    $conColor = $linear_color('#0000ff', '#bbbbff', (($conn-100)/(1000-100)) );
                                                                } else {
                                                                    $conColor = $linear_color('#00ff00', '#bbffbb', (($conn-1000)/(4000-1000)) );
                                                                }

                                                                $connTotal = $matchData['surname']->total_connection_count;
                                                                if($connTotal < 100) {
                                                                    $conTotalColor = $linear_color('#ff0000', '#ffbbbb', ($connTotal/100) );
                                                                } elseif($connTotal < 1000) {
                                                                    $conTotalColor = $linear_color('#0000ff', '#bbbbff', (($connTotal-100)/(1000-100)) );
                                                                } else {
                                                                    $conTotalColor = $linear_color('#00ff00', '#bbffbb', (($connTotal-1000)/(4000-1000)) );
                                                                }
                                                            @endphp
                                                            <div style="background: #{{ $conColor }};"></div>
                                                            <div class="p-1" style="border: 1px solid #{{ $conColor }};">{{ $conn }}</div>
                                                            <div style="background: #{{ $conTotalColor }};"></div>
                                                            <div class="p-1" style="border: 1px solid #{{ $conTotalColor }};">{{ $connTotal }}</div>
                                                        </div>

                                                        @include('surnames.partials.actions', [
                                                            'surname' => $matchData['surname'],
                                                            'redirect' => $redirect,
                                                            'redirectData' => $redirectData,
                                                            'canonical_surname_id' => $primarySurname->id,
                                                        ])

                                                        <div class="mt-2 d-flex gap-1 align-items-center flex-wrap">
                                                            <input type="number" class="form-control form-control-sm surname-canonical-input" value="{{ $primarySurname->id }}" style="width: 110px;" aria-label="Canonical surname id">
                                                            <button type="button" class="btn btn-sm btn-outline-secondary surname-queue-btn">Queue as alt</button>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endforeach

                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                {{-- Right panel: queued changes saved one-by-one via AJAX. --}}
                <div class="col-lg-3">
                    <div class="card mb-3 sticky-top" style="top: 1rem;">
                        <div class="card-header">Queued changes</div>
                        <div class="card-body">
                            <p class="small text-muted mb-2">Queue surnames to set as alts, then save. Saving refreshes this page.</p>
                            <ul id="surname-queue-list" class="list-group list-group-flush mb-3"></ul>
                            <button type="button" id="surname-queue-save" class="btn btn-primary btn-sm" disabled>Save queued changes</button>
                            <div id="surname-queue-results" class="mt-3" aria-live="polite"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

@endsection

@push('scripts')
    <script>
        // Queue surname->canonical alt changes, then save them one-by-one via AJAX.
        document.addEventListener('DOMContentLoaded', function () {
            const queue = [];
            const queuedIds = new Set();
            const queuedCanonicalIds = new Set();

            const list = document.getElementById('surname-queue-list');
            const saveButton = document.getElementById('surname-queue-save');
            const results = document.getElementById('surname-queue-results');
            const storeUrl = @json(route('file_imports.store_surnames_steps', ['fileUploadId' => $file->id]));
            const refreshUrl = @json($redirectRoute);
            const csrfToken = @json(csrf_token());

            function addMessage(message, type) {
                const line = document.createElement('div');
                line.className = 'alert alert-' + type + ' py-2 mb-2';
                line.textContent = message;
                results.appendChild(line);
            }

            // Remove a surname's primary card and all match blocks by surname id.
            function removeSurnameFromCards(surnameId) {
                document.querySelectorAll('.surname-card[data-surname-id="' + surnameId + '"]').forEach(function (el) {
                    el.remove();
                });
                document.querySelectorAll('.surname-match[data-surname-id="' + surnameId + '"]').forEach(function (el) {
                    el.remove();
                });
            }

            // Add a queued change to the right panel list.
            function appendQueueRow(item) {
                const row = document.createElement('li');
                row.className = 'list-group-item px-0 py-1 small';
                row.textContent = item.surnameName + ' (ID ' + item.surnameId + ') -> canonical ID ' + item.canonicalId;
                list.appendChild(row);
            }

            // Queue a surname as an alt of the entered canonical id.
            document.addEventListener('click', function (event) {
                const button = event.target.closest('.surname-queue-btn');
                if (!button) {
                    return;
                }

                // The surname block is the closest card (primary) or match block.
                const block = button.closest('.surname-match') || button.closest('.surname-card');
                if (!block) {
                    return;
                }

                const surnameId = parseInt(block.dataset.surnameId, 10);
                const surnameName = block.dataset.surnameName || ('ID ' + surnameId);
                const input = button.parentElement.querySelector('.surname-canonical-input');
                const canonicalId = input ? parseInt(input.value, 10) : NaN;

                // Basic client-side checks; the server re-validates.
                if (!surnameId || !canonicalId) {
                    addMessage('Enter a valid canonical surname id for ' + surnameName + '.', 'warning');
                    return;
                }
                if (surnameId === canonicalId) {
                    addMessage('Surname ' + surnameName + ' cannot be its own canonical.', 'warning');
                    return;
                }
                if (queuedIds.has(surnameId)) {
                    addMessage(surnameName + ' (ID ' + surnameId + ') is already queued.', 'warning');
                    return;
                }
                if (queuedCanonicalIds.has(surnameId)) {
                    addMessage(surnameName + ' (ID ' + surnameId + ') is already used as a canonical in the queue.', 'warning');
                    return;
                }

                const item = {
                    surnameId: surnameId,
                    surnameName: surnameName,
                    canonicalId: canonicalId,
                };

                queue.push(item);
                queuedIds.add(surnameId);
                queuedCanonicalIds.add(canonicalId);
                appendQueueRow(item);
                removeSurnameFromCards(surnameId);
                saveButton.disabled = queue.length === 0;
            });

            // Save queued changes one-by-one; stop on the first error.
            saveButton.addEventListener('click', async function () {
                if (queue.length === 0) {
                    return;
                }

                saveButton.disabled = true;
                results.innerHTML = '';

                for (let index = 0; index < queue.length; index++) {
                    const item = queue[index];
                    addMessage('Saving ' + (index + 1) + ' of ' + queue.length + ': ' + item.surnameName + ' (ID ' + item.surnameId + ')...', 'info');

                    let response;
                    let payload = null;
                    try {
                        response = await fetch(storeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                step: 3,
                                action: 'apply_alt_surname',
                                surname_id: item.surnameId,
                                canonical_surname_id: item.canonicalId,
                            }),
                        });
                        payload = await response.json();
                    } catch (error) {
                        addMessage('Something went wrong while saving ' + item.surnameName + '.', 'danger');
                        saveButton.disabled = false;
                        return;
                    }

                    if (!response.ok || !payload) {
                        const message = (payload && payload.message) ? payload.message : 'Something went wrong.';
                        addMessage(message, 'danger');
                        saveButton.disabled = false;
                    }

                    if (payload.status === 'error') {
                        addMessage(payload.message || 'An error occurred.', 'danger');
                        saveButton.disabled = false;
                        return;
                    }

                    addMessage(payload.message || 'Saved.', 'success');
                }

                addMessage('All queued changes saved. Refreshing...', 'success');
                window.location.href = refreshUrl;
            });
        });
    </script>
@endpush
