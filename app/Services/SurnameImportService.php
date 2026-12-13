<?php

// app/Services/SurnameImportService.php

namespace App\Services;

use App\Models\FileConnection;
use App\Models\FileMapping;
use App\Models\FileUpload;
use App\Models\NamePart;
use App\Models\Relationship;
use App\Models\Surname;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SurnameImportService
{
    private const SURNAME_RELATIONSHIP_KEYS = ['child', 'father', 'mother'];

    private const SURNAME_NAME_PART_KEYS = ['last_name', 'last_name_standard'];

    public function import(array $spellings, ?Surname $canonical = null, ?FileUpload $fileUpload = null, string $matchMethod = 'manual')
    {
        // If single file, store as array
        $files = $fileUpload == null ? FileUpload::parsedFiles() : [$fileUpload];

        // Matches stores by file id
        $matches = $this->getFileSurnameMatches($files);

        // Remove files without spellings
        foreach ($matches as $id => $fileMatches) {
            $spellingsInFile = true;
            foreach ($spellings as $spelling) {
                if (! isset($fileMatches[$spelling])) {
                    $spellingsInFile = false;
                }
            }
            if (! $spellingsInFile) {
                unset($matches[$id]);
            }
        }
        if (count($matches) === 0) {
            return 'The surname '.$spellings[0].' was not found in the file data.';
        }

        if ($canonical) {

            // Propagate up canonical
            if ($canonical->canonical_surname_id !== null) {
                // Propagate only once
                $canonical = Surname::where('id', $canonical->canonical_surname_id)->first();
                // Check new canonical
                if ($canonical->canonical_surname_id !== null) {
                    return 'Surname cannot propagate canonical upwards, max depth reached.';
                }
            }
            // Now, `$canonical->canonical_surname_id` guaranteed null

            // Check if adding spelling as itself
            foreach ($spellings as $spelling) {
                if ($canonical->surname === $spelling) {
                    return 'A surname cannot be an alternative spelling of itself.';
                }
            }
        }

        $newConnections = 0;

        DB::transaction(function () use ($matches, $spellings, $canonical, &$newConnections, $matchMethod): void {
            foreach ($matches as $fileMatches) {
                foreach ($spellings as $spelling) {
                    if (isset($fileMatches[$spelling])) {
                        $newConnections += $this->importSurname($fileMatches[$spelling], $spelling, $canonical, $matchMethod);
                    }
                }
            }
        });

        return $newConnections;
    }

    private function getSurnameMappings(FileUpload $file): Collection
    {
        $relationshipIds = Relationship::whereIn('key', self::SURNAME_RELATIONSHIP_KEYS)->pluck('id');
        $namePartIds = NamePart::whereIn('key', self::SURNAME_NAME_PART_KEYS)->pluck('id');

        return FileMapping::query()
            ->where('file_upload_id', $file->id)
            ->where('map_kind', 'relationship')
            ->whereIn('relationship_id', $relationshipIds)
            ->whereIn('name_part_id', $namePartIds)
            ->orderBy('column_idx')
            ->get();
    }

    /**
     * @return array<string, array{row_numbers: array<int, int>, cells: list<array{file_row_id: int, file_mapping_id: int, row_number: int}>}>
     */
    public function getFileSurnameMatches(array|Collection $files): array
    {
        $matches = [];

        foreach ($files as $file) {
            // Get the file mappings
            $mappings = $this->getSurnameMappings($file);

            foreach ($file->fileRows()->where('is_header', false)->orderBy('row_number')->cursor() as $fileRow) {
                $data = $fileRow->data ?? [];

                foreach ($mappings as $mapping) {
                    $value = $data[$mapping->column_idx] ?? $data[(string) $mapping->column_idx] ?? null;

                    if ($value === null) {
                        continue;
                    }

                    $spelling = trim((string) $value);

                    if ($spelling === '') {
                        continue;
                    }

                    $matches[$file->id][$spelling]['row_numbers'][$fileRow->row_number] = $fileRow->row_number;
                    $matches[$file->id][$spelling]['cells'][] = [
                        'file_row_id' => $fileRow->id,
                        'file_mapping_id' => $mapping->id,
                        'row_number' => $fileRow->row_number,
                    ];
                }
            }
        }

        ksort($matches, SORT_NATURAL | SORT_FLAG_CASE);

        return $matches;
    }

    /**
     * @param  array{row_numbers: array<int, int>, cells: list<array{file_row_id: int, file_mapping_id: int, row_number: int}>}  $match
     */
    private function importSurname(array $match, string $spelling, ?Surname $canonical, string $matchMethod = 'manual'): int
    {
        // Check for existing surname
        $isNew = false;
        $surname = Surname::where('surname', $spelling)->first();
        if ($surname === null) {
            $isNew = true;
            $cleanSpelling = Surname::cleanToAlpha($spelling);
            // Create surname from spelling
            $surname = Surname::create([
                'surname' => $spelling,
                'metaphone' => Surname::generateMetaphone($cleanSpelling),
                'soundex' => Surname::generateSoundex($cleanSpelling),
                'canonical_surname_id' => $canonical?->id,
            ]);
        }

        // If the canonical id different from incoming id
        $oldCanonicalSurnameId = null;
        if ($canonical && $surname->canonical_surname_id != $canonical->id) {
            $oldCanonicalSurnameId = $surname->canonical_surname_id;
            // Update surname's canonical_surname_id
            $surname->update([
                'canonical_surname_id' => $canonical?->id,
            ]);
        }
        // If alt turning canon
        if (! $canonical && $surname->canonical_surname_id != null) {
            // Update surname's canonical_surname_id
            $surname->update([
                'canonical_surname_id' => null,
            ]);
        }

        // If any alt surnames were using this as canon, update them too
        if (! $isNew && isset($canonical)) {
            $altSurnames = Surname::where('canonical_surname_id', $surname->id)->get();
            foreach ($altSurnames as $altSurname) {
                $altSurname->update([
                    'canonical_surname_id' => $canonical->id,
                ]);
            }
        }

        $newConnections = 0;

        // Update all connections
        foreach ($match['cells'] as $cell) {
            // Create/Update the connection with new data
            $connection = FileConnection::firstOrCreate([
                'file_row_id' => $cell['file_row_id'],
                'file_mapping_id' => $cell['file_mapping_id'],
                'connection_kind' => 'surname',
                'surname_id' => $surname->id,
            ], ['match_method' => $matchMethod]);

            if ($connection->wasRecentlyCreated) {
                $newConnections++;
            }
        }

        return $newConnections;
    }

    // Static Helpers

    public static function getSurnameCandidates(array|Collection $files, ?array $filters)
    {
        $importer = new SurnameImportService;

        $matches = $importer->getFileSurnameMatches($files);
        $connectionCounts = SurnameImportService::connectionCountsBySurname($files);

        $surnameCandidates = [];

        foreach ($matches as $fileMatches) {
            foreach ($fileMatches as $spelling => $match) {
                // Filter spelling
                if ($filters != null) {
                    if (isset($filters['start'])) {
                        if (! str_starts_with(strtolower($spelling), strtolower($filters['start']))) {
                            continue;
                        }
                    }
                }

                // Store candidate spelling
                if (! array_key_exists($spelling, $surnameCandidates)) {
                    $cleanSpelling = Surname::cleanToAlpha($spelling);
                    $surnameCandidates[$spelling] = [
                        'surname' => $spelling,
                        'reference_count' => 0,
                        'connection_count' => 0,
                        'metaphone' => Surname::generateMetaphone($cleanSpelling),
                        'soundex' => Surname::generateSoundex($cleanSpelling),
                    ];
                }
                $surnameCandidates[$spelling]['reference_count'] += count($match['cells']);
                $surnameCandidates[$spelling]['connection_count'] += ($connectionCounts[$spelling] ?? 0);
            }
        }

        return $surnameCandidates;
    }

    public static function getSurnameImports(array|Collection $files, ?array $filters): Collection|array
    {
        $connectionCounts = SurnameImportService::connectionCountsBySurname($files);
        $connectionByCannonicalIdCounts = SurnameImportService::connectionCountsByCannonicalId($files);

        $fileIds = DataHelper::getIds($files);

        $importedSurnames = Surname::query()
            ->join('file_connections', 'file_connections.surname_id', '=', 'surnames.id')
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->leftJoin('surnames AS surnames_canonical', 'surnames.canonical_surname_id', '=', 'surnames_canonical.id')
            ->whereIn('file_rows.file_upload_id', $fileIds)
            ->select([
                'surnames.id',
                'surnames.surname',
                'surnames.metaphone',
                'surnames.soundex',
                'surnames.canonical_surname_id',
                'surnames_canonical.surname AS canonical_surname',
            ])
            ->distinct()
            ->orderBy('surnames.surname')
            ->get()
            ->map(function (Surname $surname) use ($connectionCounts, $connectionByCannonicalIdCounts): Surname {
                $connectionCount = $connectionCounts[$surname->surname] ?? 0;
                $surname->setAttribute('connection_count', $connectionCount);

                $altConnectionCount = empty($surname->canonical_surname_id) ? $connectionByCannonicalIdCounts[$surname->id] ?? 0 : 0;
                $surname->setAttribute('alt_connection_count', $altConnectionCount);

                $totalConnectionCount = empty($surname->canonical_surname_id) ? ($connectionCount + $altConnectionCount) : 0;
                $surname->setAttribute('total_connection_count', $totalConnectionCount);

                $surname->setAttribute('surname_group_id', $surname->canonical_surname_id ?? $surname->id);
                $surname->setAttribute('surname_group_surname', $surname->canonical_surname ?? $surname->surname);

                return $surname;
            });

        if ($filters != null) {
            $importedSurnames = $importedSurnames->reduce(function ($surnames, $surname) use ($filters) {
                if (isset($filters['start'])) {
                    if (str_starts_with(strtolower($surname->surname), strtolower($filters['start']))) {
                        $surnames[] = $surname;
                    }
                }

                return $surnames;
            }, []);
        }

        return $importedSurnames;
    }

    public static function getUnMatchedSpellings(array|Collection $files): Collection|array
    {
        $importer = new SurnameImportService;

        // Get unmatched surnames
        $unmatchedSpellings = [];
        $matches = $importer->getFileSurnameMatches($files);

        foreach ($matches as $fileMatches) {
            $spellings = array_keys($fileMatches);

            foreach ($spellings as $spelling) {
                // If spelling is not in Surnames
                $existing = Surname::where('surname', $spelling)->first();
                if (empty($existing)) {
                    $unmatchedSpellings[] = $spelling;
                }
            }
        }

        return $unmatchedSpellings;
    }

    /**
     * @return array<string, int>
     */
    public static function connectionCountsBySurname(array|Collection $files): array
    {
        $fileIds = DataHelper::getIds($files);

        return FileConnection::query()
            ->join('surnames', 'surnames.id', '=', 'file_connections.surname_id')
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->whereIn('file_rows.file_upload_id', $fileIds)
            ->select('surnames.surname')
            ->get()
            ->countBy('surname')
            ->all();
    }

    /**
     * @return array<string, int>
     */
    public static function connectionCountsByCannonicalId(array|Collection $files): array
    {
        $fileIds = DataHelper::getIds($files);

        return FileConnection::query()
            ->join('surnames', 'surnames.id', '=', 'file_connections.surname_id')
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->whereIn('file_rows.file_upload_id', $fileIds)
            ->select('surnames.canonical_surname_id')
            ->get()
            ->countBy('canonical_surname_id')
            ->all();
    }
}
