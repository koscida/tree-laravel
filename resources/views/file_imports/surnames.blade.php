@extends('layouts.app')

@section('title', 'Imports')

@section('content')
    @php
    $surnameCandidatesCount = count($surnameCandidates);
    $surnameCandidatesDoneCount = array_reduce($surnameCandidates, function($c, $s){ return $c + ($s['reference_count'] == $s['connection_count'] ? 1 : 0); }, 0);
    $surnameCandidatesReferenceCount = array_reduce($surnameCandidates, function($c, $s){ return $c + ($s['reference_count'] ?? 0); }, 0);
    $surnameCandidatesConnectionCount = array_reduce($surnameCandidates, function($c, $s){ return $c + ($s['connection_count'] ?? 0); }, 0);

    $surnameCandidatesDonePerc = round(($surnameCandidatesDoneCount / $surnameCandidatesCount) * 100);
    $surnameReferencessDonePerc = round(($surnameCandidatesConnectionCount / $surnameCandidatesReferenceCount) * 100);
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

        <div class="row g-4 mb-2">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 card-title">Surnames in the file</h2>

                        <div class="pb-2 d-grid align-items-center" style="grid-template-columns: 1fr 1fr;">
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

                        @if ($surnameCandidates === [])
                            <p class="text-secondary fst-italic mb-0">No surnames were found in the mapped child and parent name columns.</p>
                        @else
                            <div class="d-flex align-items-center justify-content-between gap-3">
                                <input type="search" class="form-control" style="max-width: 18rem;" id="surname-search"
                                       placeholder="Search surnames" aria-label="Search surnames">

                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="hide-done-surnames" value="1">
                                    <label class="form-check-label" for="hide-done-surnames">Hide Connected</label>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('file_imports.surname_store', $file) }}" id="bulk-surname-form" class="d-none mt-3">
                                <div class="card">
                                    <div class="card-body p-2">
                                        <p class="card-title"><b>Bulk Options</b></p>

                                        @csrf
                                        <div class="d-flex flex-row flex-wrap align-items-center justify-content-start gap-2">

                                            <button type="submit" class="btn btn-sm btn-outline-primary" name="action" value="bulk_surnames">Import Surname</button>

                                            <span class="mx-2 my-0 p-0">|</span>

                                            <div class="input-group input-group-sm flex-nowrap" style="flex: 0;">
                                                <input type="number" name="canonical_id" class="form-control form-control-sm border border-secondary rounded-start"
                                                    placeholder="Surname ID" aria-label="Bulk canonical surname id"
                                                    id="bulk-canonical-id" value="{{ old('canonical_id') }}"
                                                    style="width: 120px; flex: 0 0 120px;">
                                                <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap" name="action" value="bulk_alternatives">Import as Alt</button>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 card-title">Imported surnames</h2>

                        @if ($importedSurnames->isEmpty())
                            <p class="text-secondary fst-italic mb-0">No surnames have been imported for this file.</p>
                        @else
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="hide-non-canonical-surnames" value="1">
                                <label class="form-check-label" for="hide-non-canonical-surnames">Hide non-canonical</label>
                            </div>


                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        @if (!($surnameCandidates === []))
                            <div class="table-responsive flex-grow-1" style="height: 400px; min-width: 0; overflow: auto;">
                                <table class="table table-striped align-middle js-sortable-table table-bordered"
                                    id="surname-candidates-table" style="--bs-table-border-color: #bbb;">
                                    <thead style="position: sticky; top: 0; z-index: 3;">
                                        <tr>
                                            <th scope="col" class="text-center text-nowrap" style="--bs-border-width: 1px;">
                                                <input class="form-check-input" type="checkbox" id="select-all-surnames" aria-label="Select all visible surnames">
                                            </th>
                                            <th scope="col" aria-sort="none" class="text-nowrap">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="surname" data-sort-type="text">
                                                    Surname <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="text-nowrap">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="references" data-sort-type="number">
                                                    References <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="text-nowrap">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="connections" data-sort-type="number">
                                                    Connections <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($surnameCandidates as $candidate)
                                            <tr data-surname="{{ $candidate['surname'] }}"
                                                data-references="{{ $candidate['reference_count'] }}"
                                                data-connections="{{ $candidate['connection_count'] }}">
                                                <td class="text-center" style="cursor: pointer;">
                                                    <input class="form-check-input js-surname-checkbox" type="checkbox"
                                                           value="{{ $candidate['surname'] }}"
                                                           aria-label="Select {{ $candidate['surname'] }}">
                                                </td>
                                                <td>{{ $candidate['surname'] }}</td>
                                                <td>{{ $candidate['reference_count'] }}</td>
                                                <td>{{ $candidate['connection_count'] }}</td>
                                                <td>
                                                    <div class="d-flex flex-column gap-2">
                                                        @include('file_imports.partials.surname_store', [
                                                            'file' => $file,
                                                            'surname' => $candidate['surname'],
                                                            'redirect' => 'file_imports.surnames'])

                                                        @include('file_imports.partials.surname_alt_store', [
                                                            'file' => $file,
                                                            'surname' => $candidate['surname'],
                                                            'redirect' => 'file_imports.surnames'])
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body">
                        @if (!$importedSurnames->isEmpty())
                            <div class="table-responsive flex-grow-1" style="height: 400px; min-width: 0; overflow: auto;">
                                <table class="table table-striped align-middle js-sortable-table table-bordered"
                                    id="imported-surnames-table" style="--bs-table-border-color: #bbb;">
                                    <thead style="position: sticky; top: 0; z-index: 3;">
                                        <tr>
                                            <th colspan="2" class="p-0" style="--bs-border-width: 1px;">
                                                <div class="p-1 text-center border border-primary">Surname</div>
                                            </th>
                                            <th colspan="3" class="p-0">
                                                <div class="p-1 text-center border border-secondary">Connections</div>
                                            </th>
                                            <th colspan="2" class="p-0">
                                                <div class="p-1 text-center border border-primary">Canonical</div>
                                            </th>
                                            <th colspan="1" class="p-0"></th>
                                        </tr>
                                        <tr>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="id" data-sort-type="number">
                                                    Id <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="surname" data-sort-type="text">
                                                    Surname <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="self-connections" data-sort-type="number">
                                                    Self <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="alt-connections" data-sort-type="number">
                                                    Alt <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="total-connections" data-sort-type="number">
                                                    Total <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="canonical-id" data-sort-type="number">
                                                    ID <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" aria-sort="none" class="p-0">
                                                <button type="button" class="btn btn-link p-0 text-decoration-none text-reset fw-semibold js-sort-button" data-sort-key="canonical-surname" data-sort-type="text">
                                                    Surname <span class="js-sort-indicator" aria-hidden="true"></span>
                                                </button>
                                            </th>
                                            <th scope="col" class="p-0">
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($importedSurnames as $surname)
                                            <tr data-id="{{ $surname->id }}"
                                                data-surname="{{ $surname->surname }}"
                                                data-connections="{{ $surname->connection_count }}"
                                                data-alt-connections="{{ $surname->alt_connection_count }}"
                                                data-total-connections="{{ $surname->total_connection_count }}"
                                                data-canonical-id="{{ $surname->canonical_surname_id ?? '' }}"
                                                data-canonical-surname="{{ $surname->canonical_surname ?? '' }}">
                                                <td>{{ $surname->id }}</td>
                                                <td>{{ $surname->surname }}</td>
                                                <td>{{ $surname->connection_count }}</td>
                                                <td>{{ $surname->canonical_surname_id ? '—' : $surname->alt_connection_count }}</td>
                                                <td>{{ $surname->canonical_surname_id ? '—' : $surname->total_connection_count }}</td>
                                                <td>{{ $surname->canonical_surname_id ?: '—' }}</td>
                                                <td>{{ $surname->canonical_surname_id ? $surname->canonical_surname : '—' }}</td>
                                                <td>
                                                    @if ($surname->canonical_surname_id)
                                                        @include('file_imports.partials.surname_alt_store', [
                                                            'file' => $file,
                                                            'surname' => $surname->surname,
                                                            'redirect' => 'file_imports.surnames'])
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const cookieName = 'tree-filters-file-imports-{{ $file->id }}-surnames';
                const cookieMaxAge = 30 * 24 * 60 * 60;
                const candidateTable = document.getElementById('surname-candidates-table');
                const importedTable = document.getElementById('imported-surnames-table');
                const searchInput = document.getElementById('surname-search');
                const hideDoneToggle = document.getElementById('hide-done-surnames');
                const hideNonCanonicalToggle = document.getElementById('hide-non-canonical-surnames');
                const bulkForm = document.getElementById('bulk-surname-form');
                const selectAllCheckbox = document.getElementById('select-all-surnames');

                const compareValues = (left, right, type, direction) => {
                    let result;

                    if (type === 'number') {
                        const leftNumber = left === '' ? Number.NEGATIVE_INFINITY : Number(left);
                        const rightNumber = right === '' ? Number.NEGATIVE_INFINITY : Number(right);
                        result = leftNumber - rightNumber;
                    } else {
                        result = String(left).localeCompare(String(right), undefined, { numeric: true, sensitivity: 'base' });
                    }

                    return direction === 'asc' ? result : -result;
                };

                const readCookie = () => {
                    const prefix = cookieName + '=';
                    const entry = document.cookie.split(';').map((part) => part.trim()).find((part) => part.startsWith(prefix));

                    if (!entry) {
                        return {};
                    }

                    try {
                        const state = JSON.parse(decodeURIComponent(entry.slice(prefix.length)));

                        return state !== null && typeof state === 'object' && !Array.isArray(state) ? state : {};
                    } catch (error) {
                        return {};
                    }
                };

                const sortState = (table) => {
                    if (!table) {
                        return null;
                    }

                    const header = table.querySelector('th[aria-sort="ascending"], th[aria-sort="descending"]');
                    const button = header ? header.querySelector('.js-sort-button') : null;

                    if (!button) {
                        return null;
                    }

                    return {
                        key: button.dataset.sortKey,
                        direction: header.getAttribute('aria-sort') === 'ascending' ? 'asc' : 'desc',
                    };
                };

                const saveState = () => {
                    const state = {
                        search: searchInput ? searchInput.value : '',
                        hideDone: hideDoneToggle ? hideDoneToggle.checked : false,
                        hideNonCanonical: hideNonCanonicalToggle ? hideNonCanonicalToggle.checked : false,
                        candidateSort: sortState(candidateTable),
                        importedSort: sortState(importedTable),
                    };

                    document.cookie = cookieName + '=' + encodeURIComponent(JSON.stringify(state)) + '; path=/; max-age=' + cookieMaxAge;
                };

                const applySort = (table, key, direction) => {
                    if (!table || !['asc', 'desc'].includes(direction)) {
                        return;
                    }

                    const button = Array.from(table.querySelectorAll('.js-sort-button'))
                        .find((candidate) => candidate.dataset.sortKey === key);

                    if (!button) {
                        return;
                    }

                    table.querySelectorAll('th[aria-sort]').forEach((header) => {
                        header.setAttribute('aria-sort', 'none');
                        const indicator = header.querySelector('.js-sort-indicator');
                        if (indicator) {
                            indicator.textContent = '';
                        }
                    });

                    const header = button.closest('th');
                    header.setAttribute('aria-sort', direction === 'asc' ? 'ascending' : 'descending');
                    const indicator = header.querySelector('.js-sort-indicator');
                    if (indicator) {
                        indicator.textContent = direction === 'asc' ? '↑' : '↓';
                    }

                    const datasetKey = key.replace(/-([a-z])/g, (_, char) => char.toUpperCase());
                    const rows = Array.from(table.querySelectorAll('tbody tr'));
                    rows.sort((leftRow, rightRow) => compareValues(
                        leftRow.dataset[datasetKey],
                        rightRow.dataset[datasetKey],
                        button.dataset.sortType || 'text',
                        direction
                    ));
                    rows.forEach((row) => table.querySelector('tbody').appendChild(row));
                };

                const applyVisibility = () => {
                    if (candidateTable) {
                        const search = (searchInput ? searchInput.value : '').trim().toLocaleLowerCase();
                        const hideDone = hideDoneToggle ? hideDoneToggle.checked : false;

                        candidateTable.querySelectorAll('tbody tr').forEach((row) => {
                            const matchesSearch = (row.dataset.surname || '').toLocaleLowerCase().includes(search);
                            const isDone = Number(row.dataset.references) === Number(row.dataset.connections);

                            row.classList.toggle('d-none', !matchesSearch || (hideDone && isDone));
                        });
                    }

                    if (importedTable && hideNonCanonicalToggle) {
                        importedTable.querySelectorAll('tbody tr').forEach((row) => {
                            row.classList.toggle('d-none', hideNonCanonicalToggle.checked && row.dataset.canonicalId !== '');
                        });
                    }
                };

                const visibleCandidateRows = () => Array.from(candidateTable ? candidateTable.querySelectorAll('tbody tr') : [])
                    .filter((row) => !row.classList.contains('d-none'));

                const rowCheckbox = (row) => row.querySelector('.js-surname-checkbox');

                const refreshSelection = () => {
                    if (!candidateTable) {
                        return;
                    }

                    const rows = visibleCandidateRows();
                    const checkedCount = rows.filter((row) => rowCheckbox(row)?.checked).length;

                    if (selectAllCheckbox) {
                        selectAllCheckbox.checked = rows.length > 0 && checkedCount === rows.length;
                        selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < rows.length;
                    }

                    if (bulkForm) {
                        bulkForm.querySelectorAll('input[data-bulk-surname]').forEach((input) => input.remove());

                        rows.forEach((row) => {
                            const checkbox = rowCheckbox(row);

                            if (!checkbox || !checkbox.checked) {
                                return;
                            }

                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'surnames[]';
                            input.value = row.dataset.surname || '';
                            input.setAttribute('data-bulk-surname', '');
                            bulkForm.appendChild(input);
                        });

                        bulkForm.classList.toggle('d-none', checkedCount === 0);
                    }
                };

                let anchorCheckbox = null;

                const handleCheckboxClick = (checkbox, event) => {
                    if (checkbox.checked && event.shiftKey && anchorCheckbox !== null) {
                        const rows = visibleCandidateRows();
                        const anchorIndex = rows.indexOf(anchorCheckbox.closest('tr'));
                        const targetIndex = rows.indexOf(checkbox.closest('tr'));

                        if (anchorIndex !== -1 && targetIndex !== -1) {
                            const start = Math.min(anchorIndex, targetIndex);
                            const end = Math.max(anchorIndex, targetIndex);

                            rows.slice(start, end + 1).forEach((row) => {
                                const rowBox = rowCheckbox(row);

                                if (rowBox) {
                                    rowBox.checked = true;
                                }
                            });
                        }
                    }

                    anchorCheckbox = checkbox;
                    refreshSelection();
                };

                if (candidateTable) {
                    candidateTable.querySelectorAll('tbody tr').forEach((row) => {
                        const cell = row.querySelector('td:first-child');
                        const checkbox = rowCheckbox(row);

                        if (!cell || !checkbox) {
                            return;
                        }

                        cell.addEventListener('click', (event) => {
                            if (event.target !== checkbox) {
                                event.preventDefault();
                                checkbox.checked = !checkbox.checked;
                                handleCheckboxClick(checkbox, event);
                            }
                        });

                        checkbox.addEventListener('click', (event) => {
                            handleCheckboxClick(checkbox, event);
                        });
                    });
                }

                if (selectAllCheckbox && candidateTable) {
                    selectAllCheckbox.addEventListener('change', () => {
                        visibleCandidateRows().forEach((row) => {
                            const checkbox = rowCheckbox(row);

                            if (checkbox) {
                                checkbox.checked = selectAllCheckbox.checked;
                            }
                        });

                        refreshSelection();
                    });
                }

                [candidateTable, importedTable].forEach((table) => {
                    if (!table) {
                        return;
                    }

                    table.querySelectorAll('.js-sort-button').forEach((button) => {
                        button.addEventListener('click', () => {
                            const header = button.closest('th');
                            const direction = header.getAttribute('aria-sort') === 'ascending' ? 'desc' : 'asc';

                            applySort(table, button.dataset.sortKey, direction);
                            applyVisibility();
                            refreshSelection();
                            saveState();
                        });
                    });
                });

                if (searchInput) {
                    searchInput.addEventListener('change', () => {
                        applyVisibility();
                        refreshSelection();
                        saveState();
                    });
                }

                if (hideDoneToggle) {
                    hideDoneToggle.addEventListener('change', () => {
                        applyVisibility();
                        refreshSelection();
                        saveState();
                    });
                }

                if (hideNonCanonicalToggle) {
                    hideNonCanonicalToggle.addEventListener('change', () => {
                        applyVisibility();
                        refreshSelection();
                        saveState();
                    });
                }

                const state = readCookie();

                if (searchInput && typeof state.search === 'string') {
                    searchInput.value = state.search;
                }

                if (hideDoneToggle) {
                    hideDoneToggle.checked = state.hideDone === true;
                }

                if (hideNonCanonicalToggle) {
                    hideNonCanonicalToggle.checked = state.hideNonCanonical === true;
                }

                [['candidateSort', candidateTable], ['importedSort', importedTable]].forEach(([key, table]) => {
                    const savedSort = state[key];

                    if (savedSort && typeof savedSort.key === 'string') {
                        applySort(table, savedSort.key, savedSort.direction);
                    }
                });

                applyVisibility();
                refreshSelection();
            });
        </script>
    @endpush
@endsection
