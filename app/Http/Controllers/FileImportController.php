<?php

namespace App\Http\Controllers;

use App\Models\DatePart;
use App\Models\FileConnection;
use App\Models\FileMapping;
use App\Models\FileUpload;
use App\Models\Milestone;
use App\Models\NamePart;
use App\Models\RecordLabel;
use App\Models\Relationship;
use App\Models\SourcePart;
use App\Models\Surname;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class FileImportController extends Controller
{
    private const SURNAME_RELATIONSHIP_KEYS = ['child', 'father', 'mother'];

    private const SURNAME_NAME_PART_KEYS = ['last_name', 'last_name_standard'];

    public function index(): View
    {
        $fileUploads = FileUpload::where('is_parsed', true)
            ->where('is_mapped', true)
            ->orderByDesc('created_at')
            ->get();

        return view('file_imports.index', ['fileUploads' => $fileUploads]);
    }

    public function show(Request $request, string $fileUploadId): View|RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);

        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        $headerRows = $file->fileRows()
            ->where('is_header', true)
            ->orderBy('row_number')
            ->get();

        $fileMappings = $file->fileMappings()
            ->orderBy('column_idx')
            ->get();
        $mappingsByColumnIdx = $fileMappings->keyBy('column_idx');

        $columnIdxs = $mappingsByColumnIdx->keys();

        // Sort rows

        $sortableColumns = $columnIdxs
            ->map(fn ($columnIdx) => (string) $columnIdx)
            ->prepend('row_number')
            ->all();

        $requestedSort = $request->query('sort', 'row_number');
        $sortBy = is_string($requestedSort) && in_array($requestedSort, $sortableColumns, true)
            ? $requestedSort
            : 'row_number';

        $requestedDirection = $request->query('direction', 'asc');
        $sortDirection = is_string($requestedDirection) && strtolower($requestedDirection) === 'desc'
            ? 'desc'
            : 'asc';

        $fileRowsQuery = $file->fileRows()
            ->where('is_header', false);

        if ($sortBy === 'row_number') {
            $fileRowsQuery->orderBy('row_number', $sortDirection);
        } else {
            $fileRowsQuery->orderByRaw(
                'JSON_UNQUOTE(JSON_EXTRACT(data, ?)) '.$sortDirection,
                ['$."'.$sortBy.'"']
            )->orderBy('row_number');
        }

        $fileRows = $fileRowsQuery->paginate(25)->withQueryString();
        $fileRowsByRowNumber = $fileRows->keyBy('row_number');

        $rowNumbers = $fileRowsByRowNumber->keys();

        // Get connections
        $connections = FileConnection::query()
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->join('file_mappings', 'file_mappings.id', '=', 'file_connections.file_mapping_id')
            ->join('surnames', 'surnames.id', '=', 'file_connections.surname_id')
            ->leftJoin('surnames AS surnames_canonical', 'surnames.canonical_surname_id', '=', 'surnames_canonical.id')
            ->where('file_rows.file_upload_id', $file->id)
            ->whereIn('file_rows.row_number', $rowNumbers)
            ->select([
                'file_connections.*',
                'file_rows.row_number',
                'file_mappings.column_idx',
                'surnames.id AS surname_id',
                'surnames.surname',
                'surnames_canonical.id AS canonical_surname_id',
                'surnames_canonical.surname AS canonical_surname'
            ])
            ->get()
            ->groupBy(['row_number', 'column_idx']);

        return view('file_imports.show', [
            'file' => $file,
            'headerRows' => $headerRows,
            'rowNumbers' => $rowNumbers,
            'fileRows' => $fileRows,
            'fileRowsByRowNumber' => $fileRowsByRowNumber,
            'columnIdxs' => $columnIdxs,
            'mappingsByColumnIdx' => $mappingsByColumnIdx,
            'sortBy' => $sortBy,
            'sortDirection' => $sortDirection,
            'connections' => $connections,
            'relationships' => Relationship::orderBy('id')->get(),
            'nameParts' => NamePart::orderBy('id')->get(),
            'milestones' => Milestone::orderBy('id')->get(),
            'dateParts' => DatePart::orderBy('id')->get(),
            'sourceParts' => SourcePart::orderBy('id')->get(),
            'recordLabels' => RecordLabel::orderBy('id')->get(),
        ]);
    }

    public function surnames(Request $request, string $fileUploadId): View|RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);

        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        $mappings = $this->surnameMappings($file);
        $matches = $this->surnameMatches($file, $mappings);
        $connectionCounts = $this->connectionCountsBySurname($file);
        $connectionByCannonicalIdCounts = $this->connectionCountsByCannonicalId($file);

        $surnameCandidates = [];

        foreach ($matches as $spelling => $match) {
            $surnameCandidates[] = [
                'surname' => $spelling,
                'reference_count' => count($match['cells']),
                'connection_count' => $connectionCounts[$spelling] ?? 0,
            ];
        }

        $importedSurnames = Surname::query()
            ->join('file_connections', 'file_connections.surname_id', '=', 'surnames.id')
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->leftJoin('surnames AS surnames_canonical', 'surnames.canonical_surname_id', '=', 'surnames_canonical.id')
            ->where('file_rows.file_upload_id', $file->id)
            ->select([
                'surnames.id',
                'surnames.surname',
                'surnames.canonical_surname_id',
                'surnames_canonical.surname AS canonical_surname'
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

                return $surname;
            });

        return view('file_imports.surnames', [
            'file' => $file,
            'surnameCandidates' => $surnameCandidates,
            'importedSurnames' => $importedSurnames,
        ]);
    }

    public function surnameStore(Request $request, string $fileUploadId): RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);

        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        $redirect = $request->__get('redirect') ?? 'file_imports.surnames';

        $validator = Validator::make($request->all(), [
            'action' => ['required', 'in:surname,alternative,bulk_surnames,bulk_alternatives'],
            'surname' => ['required_if:action,surname,alternative', 'string', 'max:255'],
            'surnames' => ['required_if:action,bulk_surnames,bulk_alternatives', 'array', 'min:1'],
            'surnames.*' => ['required', 'string', 'max:255'],
            'canonical_id' => ['required_if:action,alternative,bulk_alternatives', 'nullable', 'integer', 'exists:surnames,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->route($redirect, $file)
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $matches = $this->surnameMatches($file, $this->surnameMappings($file));
        $isBulk = in_array($validated['action'], ['bulk_surnames', 'bulk_alternatives'], true);
        $spellings = $isBulk
            ? array_map(fn (string $spelling): string => trim($spelling), $validated['surnames'])
            : [trim($validated['surname'])];

        foreach ($spellings as $spelling) {
            if (! isset($matches[$spelling])) {
                return redirect()->route($redirect, $file)
                    ->with('error', "The surname {$spelling} was not found in the file data.");
            }
        }

        $canonical = null;
        $setPrimaryToAlt = false;
        $overwriteCanonical = false;

        if (in_array($validated['action'], ['alternative', 'bulk_alternatives'], true)) {
            $canonical = Surname::find((int) $validated['canonical_id']);

            if ($canonical === null || $canonical->canonical_surname_id !== null) {
                return redirect()->route($redirect, $file)
                    ->withErrors(['canonical_id' => 'The canonical surname id must match a canonical surname.']);
            }

            foreach ($spellings as $spelling) {
                if ($canonical->surname === $spelling) {
                    return redirect()->route($redirect, $file)
                        ->withErrors(['canonical_id' => 'A surname cannot be an alternative spelling of itself.']);
                }

                $existing = Surname::where('surname', $spelling)->first();

                if ($existing === null) {
                    continue;
                }

                if ($existing->canonical_surname_id === null) {
                    $setPrimaryToAlt = true;
                }

                if ($existing->canonical_surname_id !== $canonical->id) {
                    $overwriteCanonical = true;
                }
            }
        }

        $newConnections = 0;

        DB::transaction(function () use ($matches, $spellings, $canonical, &$newConnections): void {
            foreach ($spellings as $spelling) {
                $newConnections += $this->importSurname($matches[$spelling], $spelling, $canonical);
            }
        });

        if ($isBulk) {
            return redirect()->route($redirect, $file)
                ->with('status', 'Imported '.count($spellings).' surnames with '.$newConnections.' new connections.');
        }

        return redirect()->route($redirect, $file)
            ->with('status', "Imported surname {$spellings[0]} with {$newConnections} new connections.");
    }

    /**
     * @param  array{row_numbers: array<int, int>, cells: list<array{file_row_id: int, file_mapping_id: int, row_number: int}>}  $match
     */
    private function importSurname(array $match, string $spelling, ?Surname $canonical): int
    {
        $surname = Surname::where('surname', $spelling)->first();

        // Create surname from spelling
        if ($surname === null) {
            $surname = Surname::create([
                'surname' => $spelling,
                'canonical_surname_id' => $canonical?->id,
            ]);
        }

        // If the canonical id different from incoming id, update it
        if ($canonical && $surname->canonical_surname_id != $canonical->id) {
            $surname->update([
                'canonical_surname_id' => $canonical?->id,
            ]);
        }

        $newConnections = 0;

        foreach ($match['cells'] as $cell) {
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

    /**
     * @return Collection<int, FileMapping>
     */
    private function surnameMappings(FileUpload $file): Collection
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
     * @param  Collection<int, FileMapping>  $mappings
     * @return array<string, array{row_numbers: array<int, int>, cells: list<array{file_row_id: int, file_mapping_id: int, row_number: int}>}>
     */
    private function surnameMatches(FileUpload $file, Collection $mappings): array
    {
        $matches = [];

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

                $matches[$spelling]['row_numbers'][$fileRow->row_number] = $fileRow->row_number;
                $matches[$spelling]['cells'][] = [
                    'file_row_id' => $fileRow->id,
                    'file_mapping_id' => $mapping->id,
                    'row_number' => $fileRow->row_number,
                ];
            }
        }

        ksort($matches, SORT_NATURAL | SORT_FLAG_CASE);

        return $matches;
    }

    /**
     * @return array<string, int>
     */
    private function connectionCountsBySurname(FileUpload $file): array
    {
        return FileConnection::query()
            ->join('surnames', 'surnames.id', '=', 'file_connections.surname_id')
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->where('file_rows.file_upload_id', $file->id)
            ->select('surnames.surname')
            ->get()
            ->countBy('surname')
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function connectionCountsByCannonicalId(FileUpload $file): array
    {
        return FileConnection::query()
            ->join('surnames', 'surnames.id', '=', 'file_connections.surname_id')
            ->join('file_rows', 'file_rows.id', '=', 'file_connections.file_row_id')
            ->where('file_rows.file_upload_id', $file->id)
            ->select('surnames.canonical_surname_id')
            ->get()
            ->countBy('canonical_surname_id')
            ->all();
    }

    public function families(Request $request, string $fileUploadId): View|RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);

        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        // Get all possible family connections from the file_rows

        // surnames


        return view('file_imports.families', [
            'file' => $file,
        ]);
    }
}
