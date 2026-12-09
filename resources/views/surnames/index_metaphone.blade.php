@extends('layouts.app')

@section('title', 'Surnames Metaphone')

@section('content')

<div class="container-fluid py-3">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index') }}">Surnames</a>
            </li>
            <li class="breadcrumb-item">
                <a href="{{ route('surnames.index_phonetic') }}">Phonetic</a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Metaphone</li>
        </ol>
    </nav>

    <h1>Metaphone</h1>

    <a href="{{ route('surnames.index_metaphone_matches') }}">Matches</a>

    <div>
        @include('partials.table', [
            'tableColumns' => $tableColumns,
            'tableData' => array_values($surnames),
        ])
    </div>

    <div class="py-3">
        @php
            // Recursively render each metaphone character as a nested accordion.
            $renderMetaphoneTree = function (array $metaphoneKeys, string $parentId, string $charMap) use (&$renderMetaphoneTree, $surnames): void {

                echo '<div class="border mb-1" id="'.$parentId.'">';

                foreach ($metaphoneKeys as $character => $node) {
                    // Every character becomes an accordion item at this level.
                    $childCharMap = $charMap.($charMap == '' ? '' : '<span>&bull;</span>').'<span><b>'.$character.'</b></span>';
                    $itemId = $parentId . $character;

                    echo '<div class="accordion-item">';
                    echo '<h2 class="accordion-header">';
                    echo '<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#'.$itemId.'" aria-expanded="false" aria-controls="'.$itemId.'">';
                    echo '<span class="hstack gap-1">'.$childCharMap.'</span>';
                    echo '</button>';
                    echo '</h2>';
                    echo '<div id="'.$itemId.'" class="accordion-collapse collapse show" data-bs-parent="#'.$parentId.'">';
                    echo '<div class="accordion-body">';

                    // Branch: nest the next character level inside this item's body.
                    if (is_array($node) && !array_key_exists('surnames', $node)) {
                        $renderMetaphoneTree($node, $itemId.'-', $childCharMap);
                    } else {
                        // Leaf: show the surname reached by this character path.
                        $nodeSurnames = is_array($node) ? ($node['surnames'] ?? '') : '';
                        echo '<div>';
                        foreach($nodeSurnames as $nodeSurname) {
                            $surnameData = $surnames[$nodeSurname];
                            $spelling = $surnameData['surname'];
                            $metaphone = $surnameData['metaphone'];
                            echo '<div>';
                            echo '<span class="fw-semibold">'.e($spelling).'</span>';
                            if(array_key_exists('id', $surnameData)) {
                                echo '<span class="badge text-bg-secondary">Connected</span>';
                            }
                            echo '<span class="text-muted">'.e($metaphone).'</span>';
                            echo '</div>';
                        }

                        echo '</div>';
                    }

                    echo '</div></div></div>';
                }

                echo '</div>';
            };
        @endphp

        @if(!empty($metaphoneKeys))
            @php($renderMetaphoneTree($metaphoneKeys, 'metaphoneAccordion', ''))
        @endif
    </div>

</div>
@endsection
