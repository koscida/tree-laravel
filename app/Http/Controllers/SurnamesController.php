<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSurnameRequest;
use App\Models\FileUpload;
use App\Models\Surname;
use App\Services\SurnameImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SurnamesController extends Controller
{
    public function index(): View
    {
        $primarySurnames = Surname::query()
            ->whereNull('canonical_surname_id')
            ->get()
            ->sortBy(['surname'])
            ->all();

        $secondarySurnamesUnkeyed = Surname::query()
            ->whereNotNull('canonical_surname_id')
            ->get()
            ->all();

        $secondarySurnames = [];
        foreach ($secondarySurnamesUnkeyed as $s) {
            $secondarySurnames[$s->canonical_surname_id][] = $s;
        }

        return view('surnames.index', [
            'primarySurnames' => $primarySurnames,
            'secondarySurnames' => $secondarySurnames,
        ]);
    }

    public function store(Request $request, ?string $fileUploadId = null): RedirectResponse
    {
        $importer = new SurnameImportService;
        $storeReq = new StoreSurnameRequest;

        $redirect = $request->__get('redirect') ?? 'surnames.index';
        $redirectRoute = redirect()->route($redirect);

        $file = null;
        if ($fileUploadId) {
            $file = FileUpload::findValid($fileUploadId);
            if (is_string($file)) {
                return redirect()->route($redirect)->with('error', $file);
            }
            $redirectRoute = redirect()->route($redirect, $file);
        }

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

        $importRes = $importer->import($spellings, $canonical, $file);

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
}
