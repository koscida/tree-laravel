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

    public function import(array $spellings, ?Surname $canonical = null, ?FileUpload $fileUpload = null)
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
            if(!$spellingsInFile) {
                unset($matches[$id]);
            }
        }
        if(count($matches) === 0) {
            return 'The surname '.$spellings[0].' was not found in the file data.';
        }

        if ($canonical) {

            // Propagate up canonical
            if($canonical->canonical_surname_id !== null) {
                // Propagate only once
                $canonical = Surname::where('id', $canonical->canonical_surname_id)->first();
                // Check new canonical
                if($canonical->canonical_surname_id !== null) {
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

        DB::transaction(function () use ($matches, $spellings, $canonical, &$newConnections): void {
            foreach ($matches as $fileMatches) {
                foreach ($spellings as $spelling) {
                    if(isset($fileMatches[$spelling])) {
                        $newConnections += $this->importSurname($fileMatches[$spelling], $spelling, $canonical);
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
    public function getFileSurnameMatches(mixed $files): array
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
    private function importSurname(array $match, string $spelling, ?Surname $canonical): int
    {
        // Check for existing surname
        $isNew = false;
        $surname = Surname::where('surname', $spelling)->first();
        if ($surname === null) {
            $isNew = true;
            // Create surname from spelling
            $surname = Surname::create([
                'surname' => $spelling,
                'canonical_surname_id' => $canonical?->id,
            ]);
        }

        // If the canonical id different from incoming id, update it
        $oldCanonicalSurnameId = null;
        if ($canonical && $surname->canonical_surname_id != $canonical->id) {
            $oldCanonicalSurnameId = $surname->canonical_surname_id;
            $surname->update([
                'canonical_surname_id' => $canonical?->id,
            ]);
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
            ], ['match_method' => 'manual']);

            if ($connection->wasRecentlyCreated) {
                $newConnections++;
            }
        }

        return $newConnections;
    }
}
