<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSurnameRequest;
use App\Models\FileUpload;
use App\Models\Surname;
use App\Services\DataHelper;
use App\Services\SurnameImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SurnamesController extends Controller
{
    public function index(): View
    {
        $importedSurnames = SurnameImportService::getSurnameImports(
            FileUpload::parsedFiles(),
            null
        );

        // Transform data
        $surnames = [];
        foreach ($importedSurnames as $surname) {
            $surnames[] = is_array($surname) ? $surname : $surname->toArray();
        }

        // Store by tree
        $dataTable = [];
        foreach ($surnames as $surname) {
            // Store primary
            if ($surname['canonical_surname_id'] == null) {
                $dataTable[$surname['id']] = $surname;
                $dataTable[$surname['id']]['actions'] = view('surnames.partials.actions', [
                    'surname' => $surname,
                    'redirect' => 'surnames.index',
                ])->render();
            }
        }
        foreach ($surnames as $surname) {
            // Store secondary
            if ($surname['canonical_surname_id'] != null) {
                if (! array_key_exists('_children', $dataTable[$surname['canonical_surname_id']])) {
                    $dataTable[$surname['canonical_surname_id']]['_children'] = [];
                }

                $surname['actions'] = view('surnames.partials.actions', [
                    'surname' => $surname,
                    'redirect' => 'surnames.index',
                ])->render();

                $dataTable[$surname['canonical_surname_id']]['_children'][] = $surname;
            }
        }

        // Remove keys
        $dataTable = array_values($dataTable);

        // Get all columns
        $tableColumns = [
            [
                'title' => 'ID',
                'field' => 'id',
            ],
            [
                'title' => 'Surname',
                'field' => 'surname',
            ],
            [
                'title' => 'Metaphone',
                'field' => 'metaphone',
            ],
            [
                'title' => 'Soundex',
                'field' => 'soundex',
            ],
            [
                'title' => 'Connections',
                'field' => 'connection_count',
            ],
            [
                'title' => 'Total Connections',
                'field' => 'total_connection_count',
            ],
            [
                'title' => 'Actions',
                'field' => 'actions',
                'formatter' => 'html',
            ],
        ];

        return view('surnames.index', [
            'tableColumns' => $tableColumns,
            'dataTable' => $dataTable,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $importer = new SurnameImportService;
        $storeReq = new StoreSurnameRequest;

        // Build the page to return to after the import attempt.
        $defaultRedirect = 'surnames.index';
        $redirect = $request->input('redirect') ?? $defaultRedirect;
        $redirectData = $request->input('redirectData');

        // Normalise the route parameters so one value and named parameters are handled alike.
        $redirectParams = $redirectData !== null ? (array) $redirectData : [];

        $fileUploadId = $request->input('fileUploadId') ?? null;

        $file = null;
        if ($fileUploadId) {
            $file = FileUpload::findValid($fileUploadId);
            if (is_string($file)) {
                return redirect()->route($defaultRedirect)->with('error', $file);
            }

            // Fall back to the file itself when the caller sent no explicit route parameters.
            if ($redirectParams === []) {
                $redirectParams = [$file];
            }
        }

        $redirectRoute = redirect()->route($redirect, $redirectParams);

        // Validate
        $validator = Validator::make($request->all(), $storeReq->rules());
        if ($validator->fails()) {
            return $redirectRoute
                ->withErrors($validator)
                ->withInput();
        }
        $validated = $validator->validated();

        $isBulk = in_array($validated['action'], ['bulk_surnames', 'bulk_alternatives'], true);
        $spellings = $isBulk
            ? array_map(fn (string $spelling): string => trim($spelling), $validated['surnames'])
            : [trim($validated['surname'])];

        $canonical = null;
        if (in_array($validated['action'], ['alternative', 'bulk_alternatives'], true)) {
            $canonical = Surname::find((int) $validated['canonical_id']);
        }

        $importRes = $importer->import($spellings, $canonical, $file, 'manual');

        $newConnections = 0;
        if (is_string($importRes)) {
            return $redirectRoute
                ->withErrors('error', $importRes);
        } else {
            $newConnections = $importRes;
        }

        if ($isBulk) {
            return $redirectRoute
                ->with('status', 'Imported '.count($spellings).' surnames with '.$newConnections.' new connections.');
        }

        return $redirectRoute
            ->with('status', "Imported surname {$spellings[0]} with {$newConnections} new connections.");
    }

    public function show(string $surnameId): View|RedirectResponse
    {
        $surname = Surname::findValid($surnameId);
        if (is_string($surname)) {
            return redirect()->route('surnames.index')->with('error', $surname);
        }

        $primary = null;
        if ($surname->canonical_surname_id) {
            $primary = Surname::where('id', $surname->canonical_surname_id)->first();
        }

        $alts = null;
        if ($surname->canonical_surname_id == null) {
            $alts = Surname::where('canonical_surname_id', $surname->id)->get();
        }

        $surnameCandidates = SurnameImportService::getSurnameCandidates(
            FileUpload::parsedFiles(),
            null
        );

        return view('surnames.show', [
            'surname' => $surname,
            'primary' => $primary,
            'alts' => $alts,
        ]);
    }

    public function indexLetter(): View
    {
        $importer = new SurnameImportService;

        // Get all the canonical surnames
        $primarySurnames = Surname::query()
            ->whereNull('canonical_surname_id')
            ->get()
            ->sortBy(['surname'])
            ->all();

        // Store by first character
        $primarySurnamesByFirstCharacter = DataHelper::storeByFirstCharacter($primarySurnames, 'surname');

        // Get just the alt surnames
        $secondarySurnamesUnkeyed = Surname::query()
            ->whereNotNull('canonical_surname_id')
            ->get()
            ->all();

        // Store by canonical surname
        $secondarySurnames = [];
        foreach ($secondarySurnamesUnkeyed as $s) {
            $secondarySurnames[$s->canonical_surname_id][] = $s;
        }

        // Get all the surnames matches
        $unMatchedSurnames = [];
        $matches = $importer->getFileSurnameMatches(FileUpload::parsedFiles());
        foreach ($matches as $fileMatches) {
            $spellings = array_keys($fileMatches);
            foreach ($spellings as $spelling) {
                // If spelling is not in Surnames
                $existing = Surname::where('surname', $spelling)->first();
                if (empty($existing)) {
                    $unMatchedSurnames[] = $spelling;
                }
            }
        }
        // Get by first character
        $unMatchedSurnamesByFirstCharacter = DataHelper::storeByFirstCharacter($unMatchedSurnames, null);

        $charKeys = array_unique([
            ...array_keys($primarySurnamesByFirstCharacter),
            ...array_keys($unMatchedSurnamesByFirstCharacter),
        ]);

        return view('surnames.index_letter', [
            'primarySurnames' => $primarySurnames,
            'primarySurnamesByFirstCharacter' => $primarySurnamesByFirstCharacter,
            'secondarySurnames' => $secondarySurnames,
            'unMatchedSurnames' => $unMatchedSurnames,
            'unMatchedSurnamesByFirstCharacter' => $unMatchedSurnamesByFirstCharacter,
            'charKeys' => $charKeys,
        ]);
    }

    public function showLetter(string $letter): View
    {
        $surnameCandidates = SurnameImportService::getSurnameCandidates(
            FileUpload::parsedFiles(),
            [
                'start' => $letter,
            ]
        );
        $importedSurnames = SurnameImportService::getSurnameImports(
            FileUpload::parsedFiles(),
            [
                'start' => $letter,
            ]
        );

        return view('surnames.show_letter', [
            'letter' => $letter,
            'surnameCandidates' => $surnameCandidates,
            'importedSurnames' => $importedSurnames,
        ]);
    }

    public function indexPhonetic(): View|RedirectResponse
    {
        $surnames = Surname::get();

        $surnameCount = count($surnames);
        $metaphoneCount = count($surnames->whereNotNull('metaphone'));
        $soundexCount = count($surnames->whereNotNull('soundex'));

        return view('surnames.index_phonetic', [
            'surnameCount' => $surnameCount,
            'metaphoneCount' => $metaphoneCount,
            'soundexCount' => $soundexCount,
        ]);
    }

    public function storePhonetic(Request $request): RedirectResponse
    {
        $rules = [
            'action' => ['required'],
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->route('surnames.index_phonetic')
                ->withErrors($validator);
        }
        $data = $request->all();

        function updateSurnames(Collection $surnames, bool $redoMetaphone, bool $redoSoundex)
        {
            foreach ($surnames as $surname) {
                $surnameClean = Surname::cleanToAlpha($surname->surname);
                $updateData = [];

                if ($redoMetaphone) {
                    $metaphone = Surname::generateMetaphone($surnameClean);
                    $updateData['metaphone'] = $metaphone;
                }
                if ($redoSoundex) {
                    $soundex = Surname::generateSoundex($surnameClean);
                    $updateData['soundex'] = $soundex;
                }

                if ($updateData != []) {
                    $surname->update($updateData);
                }
            }
        }

        if ($data['action'] == 'all') {
            updateSurnames(Surname::get(), true, true);
        } elseif ($data['action'] == 'missing') {
            $surnamesNoMetaphone = Surname::whereNull('metaphone')->get();
            if (count($surnamesNoMetaphone) > 0) {
                updateSurnames($surnamesNoMetaphone, true, false);
            }

            $surnamesNoSoundex = Surname::whereNull('soundex')->get();
            if (count($surnamesNoSoundex) > 0) {
                updateSurnames($surnamesNoSoundex, false, true);
            }
        }

        return redirect()->route('surnames.index_phonetic')
            ->with('status', 'Updated phonetic surnames.');
    }

    public function indexMetaphone(): View
    {
        $importedSurnames = SurnameImportService::getSurnameImports(
            FileUpload::parsedFiles(),
            null
        );
        $surnameCandidates = SurnameImportService::getSurnameCandidates(
            FileUpload::parsedFiles(),
            null
        );

        // store by spelling
        $surnamesBySpelling = $this->storeByKey($importedSurnames, $surnameCandidates, 'surname');

        $tableColumns = [
            [
                'title' => 'Metaphone',
                'field' => 'metaphone',
            ],
            [
                'title' => 'Surname',
                'field' => 'surname',
            ],
            [
                'title' => 'Imported',
                'field' => 'id',
            ],
        ];

        // Store by each letter
        $metaphoneKeys = [];
        foreach ($surnamesBySpelling as $surname) {
            // Treat an empty metaphone like a missing one so it still gets a node.
            $metaphone = ($surname['metaphone'] ?? '') ?: '-';

            $node = &$metaphoneKeys;
            foreach (str_split($metaphone) as $char) {
                $node = &$node[$char];
            }
            $node['surnames'][] = $surname['surname'];
        }

        return view('surnames.index_metaphone', [
            'tableColumns' => $tableColumns,
            'surnames' => $surnamesBySpelling,
            'metaphoneKeys' => $metaphoneKeys,
        ]);
    }

    public function indexMetaphoneMatches(): View
    {
        // Load imported surnames (primaries and alts) and file-derived candidates.
        $importedSurnames = SurnameImportService::getSurnameImports(
            FileUpload::parsedFiles(),
            null
        );
        $surnameCandidates = SurnameImportService::getSurnameCandidates(
            FileUpload::parsedFiles(),
            null
        );

        // Build a lookup of imported spellings so imported rows are filtered out of the candidates display.
        $importedSpellings = [];
        foreach ($importedSurnames as $importedSurname) {
            $importedSpellings[$importedSurname->surname] = true;
        }

        // Group imported surnames by canonical id so children can be attached recursively.
        $childrenByCanonicalId = [];
        foreach ($importedSurnames as $importedSurname) {
            $canonicalId = $importedSurname->canonical_surname_id;
            if ($canonicalId !== null) {
                $childrenByCanonicalId[(int) $canonicalId][] = $importedSurname;
            }
        }

        // Build an import node (and its alt children) from an imported surname model.
        $buildNode = function ($importedSurname) use (&$buildNode, $childrenByCanonicalId): array {
            $id = (int) $importedSurname->id;
            $children = [];

            foreach (($childrenByCanonicalId[$id] ?? []) as $childSurname) {
                $children[] = $buildNode($childSurname);
            }

            return [
                'id' => $id,
                'surname' => $importedSurname->surname,
                'metaphone' => ($importedSurname->metaphone ?? '') ?: '-',
                'connection_count' => (int) ($importedSurname->connection_count ?? 0),
                'alt_connection_count' => (int) ($importedSurname->alt_connection_count ?? 0),
                'total_connection_count' => (int) ($importedSurname->total_connection_count ?? 0),
                'children' => $children,
                // Candidates whose metaphone matches this node are attached for nested display.
                'candidates' => [],
            ];
        };

        // Create cards

        // Cards keyed by metaphone: each holds root import nodes and card-level candidates.
        $cards = [];

        // Place primary imports as root nodes on the card for their own metaphone.
        foreach ($importedSurnames as $importedSurname) {
            if ($importedSurname->canonical_surname_id !== null) {
                continue;
            }

            $metaphone = ($importedSurname->metaphone ?? '') ?: '-';
            if (! isset($cards[$metaphone])) {
                $cards[$metaphone] = ['imports' => [], 'candidates' => []];
            }
            $cards[$metaphone]['imports'][] = $buildNode($importedSurname);
        }

        // Index all import nodes by metaphone so candidates can be attached to matching nodes.
        $nodesByMetaphone = [];
        $indexNodes = function (array &$node) use (&$indexNodes, &$nodesByMetaphone): void {
            $metaphone = $node['metaphone'] ?: '-';
            $nodesByMetaphone[$metaphone][] = &$node;
            foreach ($node['children'] as &$child) {
                $indexNodes($child);
            }
            unset($child);
        };
        foreach ($cards as &$card) {
            foreach ($card['imports'] as &$node) {
                $indexNodes($node);
            }
            unset($node);
        }
        unset($card);

        // Add non-imported candidates. If a candidate metaphone matches any imported node (primary or
        // alt, nested), attach it to those nodes so it shows in the nested view. Only candidates whose
        // metaphone matches no imported node metaphone become a new candidate-only card.
        foreach ($surnameCandidates as $candidate) {
            $spelling = $candidate['surname'] ?? '-';
            if (isset($importedSpellings[$spelling])) {
                continue;
            }

            $metaphone = ($candidate['metaphone'] ?? '') ?: '-';
            $candidateRow = [
                'surname' => $spelling,
                'reference_count' => (int) ($candidate['reference_count'] ?? 0),
                'connection_count' => (int) ($candidate['connection_count'] ?? 0),
                'metaphone' => $metaphone,
            ];

            if (isset($nodesByMetaphone[$metaphone])) {
                foreach ($nodesByMetaphone[$metaphone] as &$matchedNode) {
                    $matchedNode['candidates'][] = $candidateRow;
                }
                unset($matchedNode);
            } else {
                if (! isset($cards[$metaphone])) {
                    $cards[$metaphone] = ['imports' => [], 'candidates' => []];
                }
                $cards[$metaphone]['candidates'][] = $candidateRow;
            }
        }

        // Sort cards by metaphone key.
        ksort($cards);

        return view('surnames.index_metaphone_matches', [
            'cards' => $cards,
        ]);
    }

    // Private functions

    private function storeByKey(array|Collection $importedSurnames, array|Collection $surnameCandidates, string $key): array
    {
        $surnamesByKey = [];
        $importedKeys = [];

        // add imported
        foreach ($importedSurnames as $surname) {
            $surname = is_array($surname) ? $surname : $surname->toArray();

            $keyValue = $surname[$key] ?? '-';

            // Add to imported spellings
            $importedKeys[$keyValue] = $keyValue;

            // store by metaphone
            if ($surname['canonical_surname_id'] == null) {
                $surnamesByKey[$keyValue]['imports'][] = $surname;
            } else {
                $surnamesByKey[$keyValue]['alts'][] = $surname;
            }
        }
        // if not imported, add candidate
        foreach ($surnameCandidates as $surname) {
            $keyValue = $surname[$key] ?? '-';

            if (! array_key_exists($keyValue, $importedKeys)) {
                // store by metaphone
                $surnamesByKey[$keyValue]['candidates'][] = $surname;
            }
        }

        return $surnamesByKey;
    }
}
