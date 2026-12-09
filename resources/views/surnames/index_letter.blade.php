@extends('layouts.app')

@section('title', 'Surname Letters')

@section('content')

<div class="container-fluid py-3">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index') }}">Surnames</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Letter</li>
        </ol>
    </nav>

    <h1>Surnames by Letter</h1>

    <div class="hstack gap-1">
        @foreach ($charKeys as $char)
            <a href="{{ route('surnames.show_letter', $char) }}">{{ $char }}</a>
            <span>/</span>
        @endforeach
    </div>

    <div class="form-check form-switch">
        <input class="form-check-input" type="checkbox" role="switch" id="showSecondarySurnames">
        <label class="form-check-label" for="showSecondarySurnames">Show secondary</label>
    </div>

    <div id="surnames-table">
        @foreach ($charKeys as $char)
            @php($charPrimarySurnames = $primarySurnamesByFirstCharacter[$char] ?? null)
            @php($charUnMatchedSurnames = $unMatchedSurnamesByFirstCharacter[$char] ?? null)
            <div class="row my-2">
                <div class="col"><h4>{{ $char }}</h4></div>
            </div>
            <div class="row">

                <!-- Matched Surnames -->
                <div class="col-6">
                    @if(isset($charPrimarySurnames))
                        <div class="row row-cols-3 g-4" data-masonry='{"itemSelector": ".grid-item" }'>
                            @foreach ($charPrimarySurnames as $primarySurname)
                                @php($id = $primarySurname->id)
                                <div class="grid-item">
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
                                                        <div class="text-nowrap flex flex-row align-items-center justify-content-end">
                                                            <div class="btn-group">
                                                                <button type="button" class="btn btn-secondary border-0">
                                                                    ID: {{ $secondarySurname->id }}
                                                                </button>
                                                                <button type="button" class="btn btn-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                                    <span class="visually-hidden">Toggle Dropdown</span>
                                                                </button>
                                                                <ul class="dropdown-menu p-1">
                                                                    <li><b>Actions</b></li>
                                                                    <li>
                                                                        @include('surnames.partials.surname_alt_store', [
                                                                            'surname' => $secondarySurname->surname,
                                                                            'redirect' => 'surnames.index_letter'])
                                                                    </li>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Unmatched Surnames from files -->
                <div class="col-6">
                    @if(isset($charUnMatchedSurnames))
                        <div class="row row-cols-3 g-4" data-masonry='{"itemSelector": ".grid-item" }'>
                            @foreach ($charUnMatchedSurnames as $unMatchedSurname)
                                <div class="grid-item">
                                    <div class="card">
                                        <div class="card-header">
                                            {{ $unMatchedSurname }}
                                        </div>
                                        <div class="card-body">
                                            @include('surnames.partials.surname_store', [
                                                'surname' => $unMatchedSurname,
                                                'redirect' => 'surnames.index_letter'])
                                            @include('surnames.partials.surname_alt_store', [
                                                'surname' => $unMatchedSurname,
                                                'redirect' => 'surnames.index_letter'])
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>
        @endforeach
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
