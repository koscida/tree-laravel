@extends('layouts.app')

@section('title', 'Surnames Metaphone')

@section('content')
@php
    $redirect = 'surnames.index_metaphone_matches'
@endphp

<div class="container-fluid py-3">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index') }}">Surnames</a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index_phonetic') }}">Phonetic</a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index_metaphone_matches') }}">Metaphone</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Matches</li>
        </ol>
    </nav>

    <h1>Metaphone</h1>

    <div class="py-3">

        {{-- Render an imported surname node, its matched candidates, and its alt children recursively. --}}
        @php
            $renderNode = function (array $node, string $cardMetaphone, array &$displayedCandidates) use (&$renderNode, $redirect): void {
                $matchesMetaphone = ($node['metaphone'] ?? '-') === $cardMetaphone;
                $badgeClass = $matchesMetaphone ? 'text-bg-success' : 'text-bg-danger';

                echo '<li class="mb-2">';
                echo '<div class="hstack gap-2 flex-wrap">';
                echo '<span data-surname="'.e($node['surname']).'">'.e($node['surname']).'</span>';
                echo '<span>(ID: '.e($node['id']).')</span>';
                echo '<span class="badge text-bg-secondary">connections '.e((string) $node['connection_count']).'</span>';
                if (($node['alt_connection_count'] ?? 0) > 0 || ($node['total_connection_count'] ?? 0) > 0) {
                    echo '<span class="badge text-bg-light text-dark">alt '.e((string) $node['alt_connection_count']).' / total '.e((string) $node['total_connection_count']).'</span>';
                }
                echo '<span class="badge '.$badgeClass.'" data-metaphone-label="'.e($node['metaphone'] ?? '-').'">'.e($node['metaphone'] ?? '-').'</span>';
                echo view('surnames.partials.actions', [
                    'surname' => $node,
                    'redirect' => $redirect
                ])->render();
                echo '</div>';

                $children = $node['children'] ?? [];

                // Show each candidate once per card, under the first matching node.
                $matchedCandidates = [];
                foreach (($node['candidates'] ?? []) as $candidate) {
                    $candidateSurname = $candidate['surname'] ?? '-';

                    if (isset($displayedCandidates[$candidateSurname])) {
                        continue;
                    }

                    $displayedCandidates[$candidateSurname] = true;
                    $matchedCandidates[] = $candidate;
                }

                if ($children !== [] || $matchedCandidates !== []) {
                    echo '<ul class="mt-1">';

                    if($matchedCandidates !== []) {

                        // Show candidates whose metaphone matches this imported node, nested under the matched node.
                        foreach ($matchedCandidates as $candidate) {
                            echo '<li class="mb-1" data-surname="'.e($candidate['surname']).'" data-references="'.e((string) $candidate['reference_count']).'" data-candidate-scope="matched">';
                            echo '<div class="hstack gap-2 flex-wrap">';
                            echo '<span>'.e($candidate['surname']).'</span>';
                            echo '<span class="badge text-bg-info">candidate</span>';
                            echo '<span class="badge text-bg-secondary">references '.e((string) $candidate['reference_count']).'</span>';
                            echo '<span class="badge text-bg-secondary">connections '.e((string) $candidate['connection_count']).'</span>';

                            echo view('surnames.partials.actions', [
                                'surname' => $candidate,
                                'redirect' => $redirect,
                                'canonical_surname_id' => $node['id']
                            ])->render();

                            echo '</div>';
                            echo '</li>';
                        }

                        // Add bulk
                        echo '<li class="mb-1">';
                        echo '<form action="'.route('surnames.store').'" method="POST">';
                        echo '<div>';
                        foreach ($matchedCandidates as $candidate) {
                            echo '<input type="hidden" name="surnames[]" value="'.$candidate['surname'].'">';
                        }
                        echo '<input type="hidden" name="canonical_id" value="'.$node['id'].'">';
                        echo '<input type="hidden" name="redirect" value="'.$redirect.'">';
                        echo '<button type="submit" class="btn btn-sm btn-outline-primary text-nowrap" name="action" value="bulk_alternatives">Import all as Alt</button>';
                        echo '</div>';
                        echo '</form>';
                        echo '</li>';
                    }

                    // Group alt/import children by metaphone so matching sounds are displayed together.
                    $childrenByMetaphone = [];
                    foreach ($children as $child) {
                        $childMetaphone = $child['metaphone'] ?? '-';
                        $childrenByMetaphone[$childMetaphone][] = $child;
                    }
                    ksort($childrenByMetaphone);

                    foreach ($childrenByMetaphone as $childMetaphone => $groupChildren) {
                        // Label the metaphone group before rendering its alt nodes.
                        echo '<li class="mb-1 mt-1">';
                        echo '<span class="badge text-bg-light text-dark border" data-metaphone-label="'.e((string) $childMetaphone).'">metaphone '.e((string) $childMetaphone).'</span>';
                        echo '<ul class="mt-1">';
                        foreach ($groupChildren as $child) {
                            $renderNode($child, $cardMetaphone, $displayedCandidates);
                        }
                        echo '</ul>';
                        echo '</li>';
                    }

                    echo '</ul>';
                }

                echo '</li>';
            };

            // Check whether any import node (recursively) has attached candidates.
            $hasNestedCandidates = function (array $nodes) use (&$hasNestedCandidates): bool {
                foreach ($nodes as $node) {
                    if (($node['candidates'] ?? []) !== []) {
                        return true;
                    }
                    if ($hasNestedCandidates($node['children'] ?? [])) {
                        return true;
                    }
                }

                return false;
            };

            // Pad every card to a three-character group key; null marks the pad so AB and ABC stay distinct groups.
            $metaphoneGroupKey = function (string $metaphone): string {
                return str_pad(substr($metaphone, 0, 3), 3, "\0");
            };

            // Show a node key without its null padding.
            $metaphoneNodeLabel = function (string $key): string {
                return str_replace("\0", '', $key);
            };

            // Use ~ for the null padding in the DOM and cookie; a metaphone cannot contain ~.
            $metaphoneNodeId = function (string $key): string {
                return str_replace("\0", '~', $key);
            };

            // Build a trie of padded group keys from the card keys.
            $metaphoneTree = ['key' => '', 'children' => [], 'cards' => []];
            foreach (array_keys($cards) as $metaphoneKey) {
                $paddedKey = $metaphoneGroupKey((string) $metaphoneKey);
                $branch = &$metaphoneTree;
                $prefix = '';
                foreach (str_split($paddedKey) as $metaphoneChar) {
                    $prefix .= $metaphoneChar;
                    if (! isset($branch['children'][$metaphoneChar])) {
                        $branch['children'][$metaphoneChar] = ['key' => $prefix, 'children' => [], 'cards' => []];
                    }
                    $branch = &$branch['children'][$metaphoneChar];
                }
                $branch['cards'][] = (string) $metaphoneKey;
                unset($branch);
            }

            // A cardless level-2 node with one child is replaced by that child, so ACB/BAC/BBB sit at level 2.
            $compressMetaphoneLevelTwo = function (array $node) use ($metaphoneNodeLabel): array {
                $children = array_values($node['children']);

                if ($node['cards'] === [] && count($children) === 1) {
                    return [
                        'id' => $children[0]['key'],
                        'label' => $metaphoneNodeLabel($children[0]['key']),
                        'cards' => $children[0]['cards'],
                        'children' => [],
                    ];
                }

                return [
                    'id' => $node['key'],
                    'label' => $metaphoneNodeLabel($node['key']),
                    'cards' => $node['cards'],
                    'children' => array_map(
                        fn (array $child): array => [
                            'id' => $child['key'],
                            'label' => $metaphoneNodeLabel($child['key']),
                            'cards' => $child['cards'],
                            'children' => [],
                        ],
                        $children
                    ),
                ];
            };

            // Build the rendered tree, merging a one-character group into its level-1 node.
            $metaphoneNodes = [];
            foreach (array_values($metaphoneTree['children']) as $firstCharacterNode) {
                $renderedNode = [
                    'id' => $firstCharacterNode['key'],
                    'label' => $metaphoneNodeLabel($firstCharacterNode['key']),
                    'cards' => $firstCharacterNode['cards'],
                    'children' => [],
                ];

                foreach (array_values($firstCharacterNode['children']) as $secondCharacterNode) {
                    $childNode = $compressMetaphoneLevelTwo($secondCharacterNode);

                    if ($childNode['label'] === $renderedNode['label']) {
                        $renderedNode['cards'] = array_merge($renderedNode['cards'], $childNode['cards']);
                    } else {
                        $renderedNode['children'][] = $childNode;
                    }
                }

                $metaphoneNodes[] = $renderedNode;
            }

            // Sort each level by label and the full metaphones inside a group alphabetically.
            $sortMetaphoneNodes = function (array &$nodes) use (&$sortMetaphoneNodes): void {
                usort($nodes, fn (array $a, array $b): int => strcmp($a['label'], $b['label']));

                foreach ($nodes as &$node) {
                    sort($node['cards'], SORT_STRING);
                    $sortMetaphoneNodes($node['children']);
                }
                unset($node);
            };
            $sortMetaphoneNodes($metaphoneNodes);

            // Remember the rendered checkbox that hides each card.
            $metaphoneNodeIdByCard = [];
            $collectMetaphoneNodeIds = function (array $nodes) use (&$collectMetaphoneNodeIds, &$metaphoneNodeIdByCard, $metaphoneNodeId): void {
                foreach ($nodes as $node) {
                    foreach ($node['cards'] as $cardMetaphone) {
                        $metaphoneNodeIdByCard[$cardMetaphone] = $metaphoneNodeId($node['id']);
                    }
                    $collectMetaphoneNodeIds($node['children']);
                }
            };
            $collectMetaphoneNodeIds($metaphoneNodes);

            // Render the grouped tree as one checkbox per node, labelled with the full prefix, all checked by default.
            $renderMetaphoneTree = function (array $nodes) use (&$renderMetaphoneTree, $metaphoneNodeId): void {
                echo '<ul class="list-unstyled mb-0 p-0">';
                foreach ($nodes as $node) {
                    $nodeLabel = $node['label'];
                    $nodePath = $metaphoneNodeId($node['id']);
                    $checkboxId = 'metaphone-tree-'.$nodePath;
                    $nodeCollapseId = $checkboxId."-collapse";

                    echo '<li class="border p-1 mb-1">';

                    echo '<div class="hstack gap-2 mb-1">';
                    echo '<button class="btn btn-sm btn-secondary btn-primary px-1 py-0 m-0" type="button" data-bs-toggle="collapse" data-bs-target="#'.$nodeCollapseId.'" aria-expanded="false" aria-controls="'.$nodeCollapseId.'">';
                    echo '+';
                    echo '</button>';
                    echo '<div class="form-check">';
                    echo '<input class="form-check-input" type="checkbox" id="'.e($checkboxId).'" data-metaphone-path="'.e($nodePath).'" checked>';
                    echo '<label class="form-check-label" for="'.e($checkboxId).'">'.e($nodeLabel).'</label>';
                    echo '</div>';
                    echo '</div>';

                    echo '<div class="collapse ms-4" id="'.$nodeCollapseId.'">';
                    // List the full metaphones that belong to this group as plain text.
                    if ($node['cards'] !== []) {
                        echo '<ul class="ps-4 ms-4 mb-1">';
                        foreach ($node['cards'] as $cardMetaphone) {
                            echo '<li class="text-secondary small">'.e($cardMetaphone).'</li>';
                        }
                        echo '</ul>';
                    }

                    if ($node['children'] !== []) {
                        $renderMetaphoneTree($node['children']);
                    }
                    echo '</div>';


                    echo '</li>';
                }
                echo '</ul>';
            };

            // Find the highest reference count so the range inputs cover the whole page.
            $maxReferenceCount = 0;
            $collectReferenceCounts = function (array $nodes) use (&$collectReferenceCounts, &$maxReferenceCount): void {
                foreach ($nodes as $node) {
                    foreach (($node['candidates'] ?? []) as $candidate) {
                        $maxReferenceCount = max($maxReferenceCount, (int) $candidate['reference_count']);
                    }
                    $collectReferenceCounts($node['children'] ?? []);
                }
            };
            foreach ($cards as $card) {
                $collectReferenceCounts($card['imports'] ?? []);
                foreach (($card['candidates'] ?? []) as $candidate) {
                    $maxReferenceCount = max($maxReferenceCount, (int) $candidate['reference_count']);
                }
            }
        @endphp

        @if($cards !== [])
            {{-- Search and filters; every control shows or hides whole metaphone cards. --}}
            <div id="metaphone-filters" class="card mb-3">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="metaphone-search" class="form-label">Search</label>
                            <input type="search" class="form-control form-control-sm" id="metaphone-search"
                                   placeholder="Surname or metaphone (* wildcard)" autocomplete="off">
                        </div>

                        <div class="col-md-3">
                            <label for="metaphone-status" class="form-label">Status</label>
                            <select class="form-select form-select-sm" id="metaphone-status">
                                <option value="candidates">Candidates</option>
                                <option value="mixed">Mixed</option>
                                <option value="done">Done</option>
                                <option value="all" selected>Show All</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <div class="form-label mb-1">Candidate references</div>
                            <label for="metaphone-references-min" class="form-label small mb-0">Min: <span id="metaphone-references-min-value">0</span></label>
                            <input type="range" class="form-range" id="metaphone-references-min" min="0" max="{{ $maxReferenceCount }}" step="1" value="0">
                            <label for="metaphone-references-max" class="form-label small mb-0">Max: <span id="metaphone-references-max-value">{{ $maxReferenceCount }}</span></label>
                            <input type="range" class="form-range" id="metaphone-references-max" min="0" max="{{ $maxReferenceCount }}" step="1" value="{{ $maxReferenceCount }}">
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="fw-semibold">Metaphones</div>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Metaphone filter shortcuts">
                                <button type="button" class="btn btn-outline-secondary" id="metaphone-tree-select-all">Select All</button>
                                <button type="button" class="btn btn-outline-secondary" id="metaphone-tree-clear">Clear</button>
                            </div>
                        </div>
                        {{-- Tracks whether every metaphone checkbox is checked so the cookie can omit the checked-id list. --}}
                        <input type="hidden" id="metaphone-tree-all-checked" value="1">
                        <div id="metaphone-tree" class="border rounded p-2" style="max-height: 14rem; overflow-y: auto;">
                            @php $renderMetaphoneTree($metaphoneNodes); @endphp
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @foreach($cards as $metaphone => $card)
            @php
                $imports = $card['imports'] ?? [];
                $candidates = $card['candidates'] ?? [];
                $hasImports = $imports !== [];
                $hasCardCandidates = $candidates !== [];
                $hasMatchedCandidates = $hasImports && $hasNestedCandidates($imports);
                $hasCandidates = $hasCardCandidates || $hasMatchedCandidates;

                // Card color and Status filter value: success/done = imports only, info/candidates = candidates only, warning/mixed = both.
                $cardClass = 'text-bg-info';
                $cardStatus = 'candidates';
                if ($hasImports && $hasCandidates) {
                    $cardClass = 'text-bg-warning';
                    $cardStatus = 'mixed';
                } elseif ($hasImports) {
                    $cardClass = 'text-bg-success';
                    $cardStatus = 'done';
                }
            @endphp

            <div class="card mb-3" data-metaphone="{{ $metaphone }}" data-metaphone-node="{{ $metaphoneNodeIdByCard[$metaphone] ?? '' }}" data-card-status="{{ $cardStatus }}">
                <div class="card-header {{ $cardClass }}">{{ $metaphone }}</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-7">
                            <div class="fw-semibold mb-2">Imports</div>
                            @if($hasImports)
                                @php $displayedCandidates = []; @endphp
                                <ul class="mb-0 ps-3">
                                    @foreach($imports as $node)
                                        @php $renderNode($node, $metaphone, $displayedCandidates); @endphp
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-secondary mb-0">No imports.</p>
                            @endif
                        </div>

                        <div class="col-md-5">
                            <div class="fw-semibold mb-2">Candidates</div>
                            @if($hasCardCandidates)
                                {{-- Candidate-only metaphone card (no matching imported node metaphone). --}}
                                <ul class="mb-0 ps-3">
                                    @foreach($candidates as $candidate)
                                        <li data-surname="{{ $candidate['surname'] }}" data-references="{{ $candidate['reference_count'] }}" data-candidate-scope="card">
                                            <div class="hstack gap-2 flex-wrap">
                                                <span>{{ $candidate['surname'] }}</span>
                                                <span class="badge text-bg-secondary">references {{ $candidate['reference_count'] }}</span>
                                                <span class="badge text-bg-secondary">connections {{ $candidate['connection_count'] }}</span>
                                                @include('surnames.partials.actions', [
                                                    'surname' => $candidate,
                                                    'redirect' => $redirect
                                                ])
                                            </div>
                                        </li>
                                    @endforeach
                                    <form method="post" action="{{ route('surnames.store') }}">
                                        @foreach($candidates as $candidate)
                                            <input type="hidden" name="surnames[]" value="{{ $candidate['surname'] }}">
                                        @endforeach
                                        <div class="input-group input-group-sm flex-nowrap">
                                            <input type="number" name="canonical_id" class="form-control border border-secondary rounded-start"
                                                    placeholder="Surname ID" aria-label="Canonical surname id"
                                                    value="{{  old('canonical_id') }}" style="width: 120px; flex: 0 0 120px;">
                                            <input type="hidden" name="redirect" value="{{ $redirect }}">
                                            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap" name="action" value="bulk_alternatives">Import all as alt</button>
                                        </div>
                                    </form>
                                </ul>
                            @else
                                <p class="text-secondary mb-0">No unmatched candidates.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        @if($cards === [])
            <p class="text-secondary mb-0">No metaphone groups found.</p>
        @endif
    </div>

</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const filters = document.getElementById('metaphone-filters');

            if (!filters) {
                return;
            }

            const cookieName = 'tree-filters-surnames-metaphone-matches';
            const cookieMaxAge = 30 * 24 * 60 * 60;
            const searchInput = document.getElementById('metaphone-search');
            const statusSelect = document.getElementById('metaphone-status');
            const minInput = document.getElementById('metaphone-references-min');
            const maxInput = document.getElementById('metaphone-references-max');
            const minValue = document.getElementById('metaphone-references-min-value');
            const maxValue = document.getElementById('metaphone-references-max-value');
            const tree = document.getElementById('metaphone-tree');
            const allCheckedInput = document.getElementById('metaphone-tree-all-checked');
            const selectAllButton = document.getElementById('metaphone-tree-select-all');
            const clearButton = document.getElementById('metaphone-tree-clear');
            const cards = Array.from(document.querySelectorAll('[data-metaphone]'));
            const treeCheckboxes = Array.from(tree.querySelectorAll('input[data-metaphone-path]'));
            const checkboxByPath = new Map(treeCheckboxes.map((checkbox) => [checkbox.dataset.metaphonePath, checkbox]));

            let rangeActive = false;

            // Restore the saved filter object from the page cookie.
            function readFilterState() {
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

            // Persist every filter value. An all-checked tree saves only the flag; manual selections save the checked ids.
            function saveFilterState() {
                const state = {
                    search: searchInput.value,
                    allMetaphonesChecked: allCheckedInput.value === '1',
                    rangeActive: rangeActive,
                    rangeMin: Number(minInput.value),
                    rangeMax: Number(maxInput.value),
                    status: statusSelect.value,
                };

                // Select All leaves the list out of the cookie, so every node loads checked.
                if (allCheckedInput.value !== '1') {
                    state.checkedNodes = treeCheckboxes.filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.dataset.metaphonePath);
                }

                console.log("saveFilterState state: ", state);

                document.cookie = cookieName + '=' + encodeURIComponent(JSON.stringify(state)) + '; path=/; max-age=' + cookieMaxAge;
            }

            // Turn the search text into a case-insensitive pattern where * matches anything.
            function buildSearchPattern() {
                const search = searchInput.value.trim();

                if (search === '') {
                    return null;
                }

                const parts = search.split('*').map((part) => part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));

                return new RegExp(parts.join('.*'), 'i');
            }

            // Cascade a node's new state to every checkbox below it.
            function setDescendants(path, checked) {
                treeCheckboxes.forEach((checkbox) => {
                    if (checkbox.dataset.metaphonePath !== path && checkbox.dataset.metaphonePath.startsWith(path)) {
                        checkbox.checked = checked;
                        checkbox.indeterminate = false;
                    }
                });
            }

            // A parent is indeterminate when its descendant checkboxes mix checked and unchecked.
            function updateIndeterminateStates() {
                treeCheckboxes.forEach((checkbox) => {
                    const path = checkbox.dataset.metaphonePath;
                    const descendants = treeCheckboxes.filter((candidate) => candidate !== checkbox && candidate.dataset.metaphonePath.startsWith(path));
                    const checkedCount = descendants.filter((candidate) => candidate.checked).length;

                    checkbox.indeterminate = descendants.length > 0 && checkedCount > 0 && checkedCount < descendants.length;
                });
            }

            // Keep the hidden flag in step with the whole checkbox list.
            function syncAllCheckedState() {
                allCheckedInput.value = treeCheckboxes.every((checkbox) => checkbox.checked) ? '1' : '0';
            }

            function syncRangeLabels() {
                minValue.textContent = minInput.value;
                maxValue.textContent = maxInput.value;
            }

            // Keep min and max from crossing each other.
            function clampRange(changedInput) {
                if (Number(minInput.value) > Number(maxInput.value)) {
                    if (changedInput === minInput) {
                        maxInput.value = minInput.value;
                    } else {
                        minInput.value = maxInput.value;
                    }
                }
            }

            function cardIsVisible(card, pattern) {
                // Search: match any metaphone or surname rendered inside the card.
                if (pattern) {
                    const metaphones = [card.dataset.metaphone].concat(
                        Array.from(card.querySelectorAll('[data-metaphone-label]')).map((el) => el.dataset.metaphoneLabel)
                    );
                    const surnames = Array.from(card.querySelectorAll('[data-surname]')).map((el) => el.dataset.surname);
                    const matches = metaphones.concat(surnames).some((value) => pattern.test(value));

                    if (!matches) {
                        return false;
                    }
                }

                // Tree: the card's group checkbox and every rendered ancestor must be checked.
                const nodeId = card.dataset.metaphoneNode;

                if (nodeId) {
                    const groupCheckbox = checkboxByPath.get(nodeId);

                    if (groupCheckbox && !groupCheckbox.checked) {
                        return false;
                    }
                }

                // Range: an active range requires a reference count inside the bounds.
                if (rangeActive) {
                    const references = Array.from(card.querySelectorAll('[data-references]')).map((el) => Number(el.dataset.references));

                    if (references.length === 0) {
                        return false;
                    }

                    const min = Number(minInput.value);
                    const max = Number(maxInput.value);
                    if (!references.some((value) => value >= min && value <= max)) {
                        return false;
                    }
                }

                // Status: keep only cards whose header class matches the selected status.
                if (statusSelect.value !== 'all' && card.dataset.cardStatus !== statusSelect.value) {
                    return false;
                }

                return true;
            }

            function applyFilters() {
                const pattern = buildSearchPattern();

                cards.forEach((card) => {
                    card.classList.toggle('d-none', !cardIsVisible(card, pattern));
                });
            }

            function handleFilterChange() {
                applyFilters();
                saveFilterState();
            }

            searchInput.addEventListener('input', handleFilterChange);
            statusSelect.addEventListener('change', handleFilterChange);

            minInput.addEventListener('input', () => {
                rangeActive = true;
                clampRange(minInput);
                syncRangeLabels();
                handleFilterChange();
            });

            maxInput.addEventListener('input', () => {
                rangeActive = true;
                clampRange(maxInput);
                syncRangeLabels();
                handleFilterChange();
            });

            tree.addEventListener('change', (event) => {
                const checkbox = event.target.closest('input[data-metaphone-path]');

                if (!checkbox) {
                    return;
                }

                setDescendants(checkbox.dataset.metaphonePath, checkbox.checked);
                updateIndeterminateStates();
                syncAllCheckedState();
                handleFilterChange();
            });

            // Bulk-check every metaphone checkbox; the checked list is omitted from the cookie.
            selectAllButton.addEventListener('click', () => {
                treeCheckboxes.forEach((checkbox) => {
                    checkbox.checked = true;
                    checkbox.indeterminate = false;
                });
                allCheckedInput.value = '1';
                handleFilterChange();
            });

            // Bulk-uncheck every metaphone checkbox and save the resulting empty checked list.
            clearButton.addEventListener('click', () => {
                treeCheckboxes.forEach((checkbox) => {
                    checkbox.checked = false;
                    checkbox.indeterminate = false;
                });
                allCheckedInput.value = '0';
                handleFilterChange();
            });

            // Apply the saved state on load; every checkbox starts checked and every range starts inactive.
            const savedState = readFilterState();
            console.log("saveState: ", savedState);

            // Restore the tree: an included checked-id list pre-checks only those nodes;
            // an all-checked flag (or no cookie) leaves every checkbox checked.
            if (Array.isArray(savedState.checkedNodes)) {
                treeCheckboxes.forEach((checkbox) => {
                    checkbox.checked = false;
                });
                savedState.checkedNodes.forEach((nodeId) => {
                    const checkbox = checkboxByPath.get(nodeId);

                    if (checkbox) {
                        checkbox.checked = true;
                    }
                });
                syncAllCheckedState();
            } else if (savedState.allMetaphonesChecked === true) {
                allCheckedInput.value = '1';
            }

            if (typeof savedState.search === 'string') {
                searchInput.value = savedState.search;
            }

            if (['candidates', 'mixed', 'done'].includes(savedState.status)) {
                statusSelect.value = savedState.status;
            }

            const highestReference = Number(maxInput.max);
            const clampToHighest = (value) => Math.min(Math.max(Number(value), 0), highestReference);

            if (typeof savedState.rangeMin === 'number') {
                minInput.value = clampToHighest(savedState.rangeMin);
            }

            if (typeof savedState.rangeMax === 'number') {
                maxInput.value = clampToHighest(savedState.rangeMax);
            }

            if (Number(minInput.value) > Number(maxInput.value)) {
                minInput.value = maxInput.value;
            }

            rangeActive = savedState.rangeActive === true;
            updateIndeterminateStates();
            syncRangeLabels();
            applyFilters();
        });
    </script>
@endpush

@endsection
