@extends('layouts.app')

@section('title', 'Imports')

@section('content')

<div class="container-fluid py-3">

    <h1>Surnames</h1>

    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="showSecondarySurnames">
        <label class="form-check-label" for="showSecondarySurnames">Show secondary</label>
    </div>

    <div id="surnames-table">
        <div class="row row-cols-1 row-cols-md-6 g-4">
            @if(count($primarySurnames) > 0)
                @foreach ($primarySurnames as $primarySurname)
                    @php($id = $primarySurname->id)
                    <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex flex-row justify-content-between align-items-center">
                                <span>{{ $primarySurname->surname }}</span>
                                <span>({{ $id }})</span>
                            </div>
                        </div>

                        @if(!empty($secondarySurnames[$id]))
                            <div class="card-body">
                                @foreach ($secondarySurnames[$id] as $secondarySurname)
                                    <div class="d-flex flex-row justify-content-between align-items-center">
                                        <span>{{ $secondarySurname->surname }}</span>
                                        <span>
                                            {{ $secondarySurname->id }}
                                            <div class="dropdown">
                                                <button class="btn btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        @include('surnames.partials.surname_alt_store', [
                                                            'surname' => $secondarySurname->surname,
                                                            'redirect' => 'surnames.index'])
                                                    </li>
                                                </ul>
                                            </div>
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const cookieName = 'tree-filters-surnames';
            const cookieMaxAge = 30 * 24 * 60 * 60;

            const showSecondarySurnamesToggle = document.getElementById('showSecondarySurnames');
            const surnamesTable = document.getElementById('surnames-table');

            let pageFilters = {};

            function updateFilterState() {
                pageFilters.showSecondarySurnames = showSecondarySurnamesToggle.checked
            }

            function applyFilters() {
                if (surnamesTable) {
                    surnamesTable.querySelectorAll('.card-body').forEach((row) => {
                        if(pageFilters.showSecondarySurnames) {
                            row.classList.remove('d-none');
                        } else {
                            row.classList.add('d-none');

                        }
                    });

                    showSecondarySurnamesToggle.checked = pageFilters.showSecondarySurnames;
                }
            }

            function saveFilerState() {
                const state = pageFilters;
                document.cookie = cookieName + '=' + encodeURIComponent(JSON.stringify(state)) + '; path=/; max-age=' + cookieMaxAge;
            }

            function readFilerState() {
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
            }

            if (showSecondarySurnamesToggle) {
                showSecondarySurnamesToggle.addEventListener('change', (checkbox, event) => {
                    updateFilterState();
                    applyFilters();
                    saveFilerState();
                });
            }

            pageFilters = readFilerState();
            applyFilters();
        })
    </script>
@endpush

@endsection
