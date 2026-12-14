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
use App\Services\ModelHelper;
use App\Services\SurnameImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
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
        $file = FileUpload::findValid($fileUploadId);
        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        $surnameCandidates = SurnameImportService::getSurnameCandidates([$file], null);
        $importedSurnames = SurnameImportService::getSurnameImports([$file], null);

        return view('file_imports.surnames', [
            'file' => $file,
            'surnameCandidates' => $surnameCandidates,
            'importedSurnames' => $importedSurnames,
        ]);
    }

    public function surnamesStep(string $fileUploadId, string $stepId): View|RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);
        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        // Check valid step
        if (! is_numeric($stepId) || ! ModelHelper::isValidId($stepId)) {
            return redirect()->route('file_imports.surnames', ['fileUploadId' => $file->id])->with('error', 'Invalid Step ID');
        }

        // Get surnames
        $importedSurnames = SurnameImportService::getSurnameImports([$file], null);

        // Steps

        // Import all unmatched surnames
        if ($stepId == 1) {
            // Get step specific data
            $importer = new SurnameImportService;
            $surnameMatches = $importer->getFileSurnameMatches([$file])[$file->id];
            $unmatchedSpellings = SurnameImportService::getUnMatchedSpellings([$file]);

            // Import all surnames
            return view('file_imports.surnames_step_1', [
                'file' => $file,
                'importedSurnames' => $importedSurnames,
                'surnameMatches' => $surnameMatches,
                'unmatchedSpellings' => $unmatchedSpellings,
            ]);
        } elseif ($stepId == 2) {
            $primarySurnames = [];
            $altSurnames = [];
            foreach ($importedSurnames as $surname) {
                if ($surname->canonical_surname_id == null) {
                    if (! array_key_exists($surname->metaphone, $primarySurnames)) {
                        $primarySurnames[$surname->metaphone] = [];
                    }
                    $primarySurnames[$surname->metaphone][] = $surname;
                } else {
                    if (! array_key_exists($surname->canonical_surname_id, $altSurnames)) {
                        $altSurnames[$surname->canonical_surname_id] = [];
                    }
                    $altSurnames[$surname->canonical_surname_id][] = $surname;
                }
            }
            ksort($primarySurnames);

            $primaryDups = 0;
            foreach ($primarySurnames as $surnames) {
                if (count($surnames) > 1) {
                    $primaryDups++;
                }
            }

            // Reduce duplicate metaphones
            return view('file_imports.surnames_step_2', [
                'file' => $file,
                'primarySurnames' => $primarySurnames,
                'primaryDups' => $primaryDups,
                'altSurnames' => $altSurnames,
            ]);
        } elseif ($stepId == 3) {
            $primarySurnames = [];
            foreach ($importedSurnames as $surname) {
                if ($surname->canonical_surname_id == null) {
                    $primarySurnames[$surname->surname] = $surname;
                }
            }

            // Sort spellings
            ksort($primarySurnames);

            $matches = [];

            // Calculate similar matches for each surname
            foreach ($primarySurnames as $primarySpelling => $primarySurname) {
                $primaryMatches = [];
                foreach ($primarySurnames as $matchSpelling => $matchSurname) {
                    // skip this spelling
                    if ($primarySpelling == $matchSpelling) {
                        continue;
                    }
                    // Get match rating
                    $similarity = similar_text($primarySpelling, $matchSpelling, $perc);

                    // Add as match if potential
                    if ($similarity >= 5 && $perc >= 85) {
                        $primaryMatches[$matchSpelling] = [
                            'similarity' => $similarity,
                            'percentage' => $perc,
                            'surname' => $matchSurname,
                        ];
                    }
                }

                // Check alts
                if (count($primaryMatches) >= 1) {
                    // If any alts, store
                    $matches[$primarySpelling] = $primaryMatches;
                } else {
                    // Else, unset primary
                    unset($primarySurnames[$primarySpelling]);
                }
            }

            // Get closed groupings
            $closedGroups = [];
            $closedGroupDups = [];
            $openMatches = [];
            foreach ($matches as $primarySpelling => $primaryMatches) {
                // Check if spelling has already been processed
                if (in_array($primarySpelling, $closedGroups)
                    || in_array($primarySpelling, $closedGroupDups)
                    || in_array($primarySpelling, $openMatches)) {
                    continue;
                }

                // Get match group for this surname
                $primaryMatchSpellings = array_keys($primaryMatches);
                $group = array_merge([$primarySpelling], $primaryMatchSpellings);

                $closedGroupCount = 0;

                // Check if all matches have same match group
                foreach ($primaryMatchSpellings as $matchSpelling) {
                    // If match in the list of matches
                    if (array_key_exists($matchSpelling, $matches)) {
                        // Get the match's matches
                        $matchMatchSpellings = array_keys($matches[$matchSpelling]);
                        $subGroup = array_merge([$matchSpelling], $matchMatchSpellings);

                        // Check if matches are the same
                        if (count(array_diff($group, $subGroup)) == 0 && count(array_diff($subGroup, $group)) == 0) {
                            $closedGroupCount++;
                        }
                    }
                }

                if ($closedGroupCount == count($primaryMatchSpellings)) {
                    // Closed group found, add primary and dups
                    $closedGroups[] = $primarySpelling;
                    $closedGroupDups += $primaryMatchSpellings;
                } else {
                    // Open group found, add as open match
                    $openMatches[] = $primarySpelling;
                    $openMatches += $primaryMatchSpellings;
                }
            }

            // Reduce duplicate spellings
            return view('file_imports.surnames_step_3', [
                'file' => $file,
                'stepId' => $stepId,
                'primarySurnames' => $primarySurnames,
                'matches' => $matches,
                'closedGroups' => $closedGroups,
                'closedGroupDups' => $closedGroupDups,
            ]);
        }

        // Else, step id not found
        return redirect()->route('file_imports.surnames', ['fileUploadId' => $file->id])->with('error', 'Step ID not found');
    }

    public function storeSurnamesStep(Request $request, string $fileUploadId): JsonResponse
    {
        // Resolve the file upload; return a JSON error if the id is invalid.
        $file = FileUpload::findValid($fileUploadId);
        if (is_string($file)) {
            return response()->json([
                'status' => 'error',
                'message' => $file,
            ], 422);
        }

        // Validate the incoming step/action fields.
        $rules = [
            'action' => ['required', 'in:import_all_surnames,reduce_duplicates'],
            'step' => ['required', 'integer', 'min:1', 'max:2'],
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }
        $validated = $validator->validated();

        // Steps
        $stepId = $validated['step'];

        // Step 1: Import all surnames
        if ($stepId == 1 && $validated['action'] == 'import_all_surnames') {
            // Import a batch of unmatched surnames (max 10 per request).
            $importer = new SurnameImportService;
            $unmatchedSpellings = SurnameImportService::getUnMatchedSpellings([$file]);
            $total = count($unmatchedSpellings);
            $newConnections = 0;
            $processed = 0;

            foreach ($unmatchedSpellings as $spelling) {
                // Stop after 10 surnames so the request stays within timeout limits.
                if ($processed >= 10) {
                    break;
                }

                $importRes = $importer->import([$spelling], null, $file, 'auto');

                // If the service reports an error, return it to the client.
                if (is_string($importRes)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $importRes,
                        'processed' => $processed,
                        'remaining' => $total - $processed,
                        'total' => $total,
                    ]);
                }

                $newConnections += $importRes;
                $processed++;
            }

            // Recompute remaining unmatched surnames after this batch.
            $remainingSpellings = SurnameImportService::getUnMatchedSpellings([$file]);
            $remaining = count($remainingSpellings);
            $isDone = $remaining === 0;
            $status = $isDone ? 'done' : 'pending';
            $message = 'Imported '.$processed.' surnames with '.$newConnections.' new connections.'
                .($status == 'pending' ? (' ('.$remaining.' remaining)') : '');

            // Build the JSON response, including the next step URL when done.
            $response = [
                'status' => $status,
                'message' => $message,
                'processed' => $processed,
                'remaining' => $remaining,
                'total' => $total,
            ];

            if ($isDone) {
                $response['next_url'] = route('file_imports.surnames_steps', [
                    'fileUploadId' => $file->id,
                    'stepId' => $stepId + 1,
                ]);
            }

            return response()->json($response);
        } elseif ($stepId == 2 && $validated['action'] == 'reduce_duplicates') {
            $importedSurnames = SurnameImportService::getSurnameImports([$file], null);

            // Get primary surnames by metaphone
            $primarySurnames = [];
            $altSurnames = [];
            foreach ($importedSurnames as $surname) {
                if ($surname->canonical_surname_id == null) {
                    // Primary
                    if (! array_key_exists($surname->metaphone, $primarySurnames)) {
                        $primarySurnames[$surname->metaphone] = [];
                    }
                    $primarySurnames[$surname->metaphone][] = $surname;
                } else {
                    // Alt
                    if (! array_key_exists($surname->canonical_surname_id, $altSurnames)) {
                        $altSurnames[$surname->canonical_surname_id] = [];
                    }
                    $altSurnames[$surname->canonical_surname_id][] = $surname;
                }
            }

            Log::debug('con', [
                'primarySurnames' => count($primarySurnames),
                'altSurnames' => count($altSurnames),
            ]);

            // Save
            $touched = 0;
            $processed = 0;
            $altsAdded = 0;
            $importLimit = 20;

            // Save one primary per metaphone
            foreach ($primarySurnames as $surnames) {
                $touched++;

                // Stop after 50 surnames so the request stays within timeout limits.
                if ($processed >= $importLimit) {
                    break;
                }
                // If only 1 surname for metaphone, skip
                if (count($surnames) <= 1) {
                    continue;
                }

                Log::debug('new metaphone', ['surnames count' => count($surnames)]);

                // Primary for this metaphone
                $metaphonePrimary = null;

                // Collect all primaries with alts
                $primariesWithAlts = [];
                foreach ($surnames as $surname) {
                    if (count($altSurnames[$surname->id] ?? []) > 0) {
                        $primariesWithAlts[] = $surname;
                    }
                }

                // If more than one primary with alts, skip auto-match
                if (count($primariesWithAlts) > 1) {
                    Log::debug('more than 1 primary with alts');

                    continue;
                }
                // If only 1 primary with alt, mark as primary
                elseif (count($primariesWithAlts) == 1) {
                    $metaphonePrimary = $primariesWithAlts[0];
                } else {
                    // Find surname with most connections
                    foreach ($surnames as $surname) {
                        if ($metaphonePrimary == null || $surname->connection_count > $metaphonePrimary->connection_count) {
                            $metaphonePrimary = $surname;
                        }
                    }
                }

                Log::debug('primary surname', ['metaphonePrimary' => $metaphonePrimary]);

                // Update remaining as alts
                foreach ($surnames as $surname) {
                    // Skip primary surname
                    if ($surname->id == $metaphonePrimary->id) {
                        continue;
                    }
                    $s = Surname::find($surname->id);
                    if ($s) {
                        Log::debug('alt surname', ['s' => $s]);
                        // Update alts
                        $s->update([
                            'canonical_surname_id' => $metaphonePrimary->id,
                        ]);
                        $altsAdded++;
                    }
                }
                $processed++;

            }

            // Recompute remaining unmatched surnames after this batch.
            $remaining = count($primarySurnames) - $importLimit;
            $isDone = $remaining <= 0;
            $status = $isDone ? 'done' : 'pending';
            $message = 'Looked at '.$touched.' metaphones. Processed '.$processed.' duplicate metaphones, recuded '.$altsAdded.' surnames.';

            // Build the JSON response, including the next step URL when done.
            $response = [
                'status' => $status,
                'message' => $message,
            ];

            if ($isDone) {
                $response['next_url'] = route('file_imports.surnames_steps', [
                    'fileUploadId' => $file->id,
                    'stepId' => $stepId + 1,
                ]);
            }

            return response()->json($response);
        }
        // End of step-by-step

        return response()->json([
            'status' => 'error',
            'message' => 'Invalid action.',
        ], 422);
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
