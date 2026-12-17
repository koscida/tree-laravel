<?php

use App\Http\Controllers\FileImportController;
use App\Http\Controllers\FileImportFamiliesController;
use App\Http\Controllers\FileMappingController;
use App\Http\Controllers\FileRowController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SurnamesController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Files
Route::get('/files', [FileUploadController::class, 'index'])->name('files.index');
Route::post('/files', [FileUploadController::class, 'store'])->name('files.store');
Route::get('/files/{fileUploadId}', [FileUploadController::class, 'show'])->name('files.show');
// File Rows
Route::get('/files/{fileUploadId}/file_rows', [FileRowController::class, 'index'])->name('file_rows.index');
Route::post('/files/{fileUploadId}/file_rows', [FileRowController::class, 'store'])->name('file_rows.store');
// File Mappings
Route::get('/files/{fileUploadId}/file_mappings', [FileMappingController::class, 'index'])->name('file_mappings.index');
Route::post('/files/{fileUploadId}/file_mappings', [FileMappingController::class, 'store'])->name('file_mappings.store');

// File Imports
Route::get('/file_imports', [FileImportController::class, 'index'])->name('file_imports.index');
Route::get('/file_imports/{fileUploadId}', [FileImportController::class, 'show'])->name('file_imports.show');
// Surnames
Route::get('/file_imports/{fileUploadId}/surnames', [FileImportController::class, 'surnames'])->name('file_imports.surnames');
Route::post('/file_imports/{fileUploadId}/surnames/steps/store', [FileImportController::class, 'storeSurnamesStep'])->name('file_imports.store_surnames_steps');
Route::get('/file_imports/{fileUploadId}/surnames/steps/{stepId}', [FileImportController::class, 'surnamesStep'])->name('file_imports.surnames_steps');
// Families
Route::get('/file_imports/{fileUploadId}/families', [FileImportFamiliesController::class, 'index'])->name('file_imports.families');
Route::post('/file_imports/{fileUploadId}/families/steps/store', [FileImportFamiliesController::class, 'storeStep'])->name('file_imports.store_families_steps');
Route::get('/file_imports/{fileUploadId}/families/steps/{stepId}', [FileImportFamiliesController::class, 'indexStep'])->name('file_imports.families_steps');

// File Settings
Route::get('/file_settings', [SettingsController::class, 'index'])->name('file_settings.index');

// Surnames
Route::get('/surnames', [SurnamesController::class, 'index'])->name('surnames.index');
Route::post('/surnames/store', [SurnamesController::class, 'store'])->name('surnames.store');
// Phonetic
Route::get('/surnames/phonetic', [SurnamesController::class, 'indexPhonetic'])->name('surnames.index_phonetic');
Route::post('/surnames/phonetic/store', [SurnamesController::class, 'storePhonetic'])->name('surnames.store_phonetic');
// Phonetic - Metaphone
Route::get('/surnames/phonetic/metaphone/matches', [SurnamesController::class, 'indexMetaphoneMatches'])->name('surnames.index_metaphone_matches');
Route::get('/surnames/phonetic/metaphone', [SurnamesController::class, 'indexMetaphone'])->name('surnames.index_metaphone');
// By letter
Route::get('/surnames/letter', [SurnamesController::class, 'indexLetter'])->name('surnames.index_letter');
Route::get('/surnames/letter/{letter}', [SurnamesController::class, 'showLetter'])->name('surnames.show_letter');
// Surname by id
Route::get('/surnames/{surnameId}', [SurnamesController::class, 'show'])->name('surnames.show');
