<?php

namespace App\Models;

use App\Services\ModelHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FileUpload extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'filename',
        'filepath',
        'record_type',
        'header_rows',
        'is_parsed',
        'parsed_date',
        'is_mapped',
        'mapped_date',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_parsed' => 'boolean',
        'parsed_date' => 'datetime',
        'is_mapped' => 'boolean',
        'mapped_date' => 'datetime',
    ];

    public function fileRows(): HasMany
    {
        return $this->hasMany(FileRow::class);
    }

    public function fileRowLogs(): HasMany
    {
        return $this->hasMany(FileRowLog::class);
    }

    public function fileMappings(): HasMany
    {
        return $this->hasMany(FileMapping::class);
    }

    public function fileConnections(): array
    {
        $connections = [];
        foreach (($this->fileRows())->get() as $fileRow) {
            $connections = array_merge($connections, [...$fileRow->fileConnections()->get()]);
        }

        return $connections;
    }

    /**
     * Return the upload for a valid id, or the message explaining why it is invalid.
     */
    public static function findValid(string $fileUploadId): FileUpload|string
    {
        if (! is_numeric($fileUploadId)) {
            return 'The file upload id must be numeric.';
        }

        if (! ModelHelper::isValidId($fileUploadId)) {
            return 'The file upload id format must be valid.';
        }

        $file = self::find((int) $fileUploadId);

        if ($file === null) {
            return "The file upload id {$fileUploadId} did not match an existing file upload.";
        }

        return $file;
    }

    public static function parsedFiles()
    {
        return FileUpload::where('is_parsed', true)
            ->where('is_mapped', true)
            ->orderByDesc('created_at')
            ->get();
    }
}
