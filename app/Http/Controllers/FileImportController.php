<?php

namespace App\Http\Controllers;

use App\Models\DatePart;
use App\Models\FileConnection;
use App\Models\FileUpload;
use App\Models\Milestone;
use App\Models\NamePart;
use App\Models\RecordLabel;
use App\Models\Relationship;
use App\Models\SourcePart;
use App\Models\Surname;
use App\Services\SurnameImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FileImportController extends Controller
{
    public function index(): View
    {
        $fileUploads = FileUpload::parsedFiles();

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
                'surnames_canonical.surname AS canonical_surname',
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
        $importer = new SurnameImportService;

        $file = FileUpload::findValid($fileUploadId);

        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        $matches = $importer->getFileSurnameMatches([$file])[$file->id];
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

                return $surname;
            });

        return view('file_imports.surnames', [
            'file' => $file,
            'surnameCandidates' => $surnameCandidates,
            'importedSurnames' => $importedSurnames,
        ]);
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
