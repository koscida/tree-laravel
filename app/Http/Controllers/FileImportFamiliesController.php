<?php

namespace App\Http\Controllers;

use App\Models\FileUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FileImportFamiliesController extends Controller
{
    public function index(string $fileUploadId): View
    {
        $file = FileUpload::findValid($fileUploadId);
        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        return view('file_imports.families', [
            'file' => $file,
        ]);

    }

    public function indexStep(Request $request, string $fileUploadId, string $stepId): View|RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);
        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }

        if ($stepId == 1) {
            return view('file_imports.families_step_1', [
                'file' => $file,
                'stepId' => $stepId,
                'filters' => [],
            ]);
        }

        return view('file_imports.families', [
            'file' => $file,
        ]);
    }

    public function storeStep(Request $request, string $fileUploadId): View|RedirectResponse
    {
        $file = FileUpload::findValid($fileUploadId);
        if (is_string($file)) {
            return redirect()->route('file_imports.index')->with('error', $file);
        }


        return view('file_imports.families', [
            'file' => $file,
        ]);
    }
}
