<?php

namespace App\Models;

use App\Services\ModelHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Surname extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'surname',
        'metaphone',
        'soundex',
        'canonical_surname_id',
    ];

    public function canonicalSurname(): BelongsTo
    {
        return $this->belongsTo(self::class, 'canonical_surname_id');
    }

    public function fileConnections(): HasMany
    {
        return $this->hasMany(FileConnection::class);
    }

    /**
     * Return the upload for a valid id, or the message explaining why it is invalid.
     */
    public static function findValid(string $surnameId): Surname|string
    {
        if (! is_numeric($surnameId)) {
            return 'The surname id must be numeric.';
        }

        if (! ModelHelper::isValidId($surnameId)) {
            return 'The surname id format must be valid.';
        }

        $surname = self::find((int) $surnameId);

        if ($surname === null) {
            return "The surname id {$surnameId} did not match an existing surname.";
        }

        return $surname;
    }

    public static function cleanToAlpha(string $surname): string
    {
        // Standize to lowercase
        $surname = strtolower($surname);

        // Remove [sic]
        $surname = preg_replace('[sic]', '', $surname);

        // Try to split
        foreach (['/', '?', ' '] as $delim) {
            $parts = explode($delim, $surname);
            if (count($parts) > 1) {
                $surname = $parts[0];
            }
        }

        // Remove anything inbetween symbols
        $regex = [
            '/\([^)]*\)/',      // parentheses
            '/\[[^)]*\]/',      // square brackets
            '/\{[^)]*\}/',      // curly brackets
        ];
        foreach ($regex as $reg) {
            $newSurname = preg_replace($reg, '', $surname);
            if ($newSurname != '') {
                $surname = $newSurname;
            }
        }

        // Replace all non-letter characters
        $surname = preg_replace('/[^\p{L}]/u', '', $surname);

        // Remove ending "in"
        $surname = rtrim($surname, 'in');

        return $surname;
    }

    public static function generatePhonetic(string $surname): array
    {
        return [
            'metaphone' => Surname::generateMetaphone($surname),
            'soundex' => Surname::generateSoundex($surname),
        ];
    }

    public static function generateMetaphone(string $surname): string
    {
        return metaphone($surname);
    }

    public static function generateSoundex(string $surname): string
    {
        return soundex($surname);
    }

    public static function generateTextSimilar(string $surname, string $match): array
    {
        // Clean names
        $surnameClean = Surname::cleanToAlpha($surname);
        $matchClean = Surname::cleanToAlpha($match);

        // Get similarity
        $similarity = similar_text($surnameClean, $matchClean, $perc);

        return [$similarity, $perc];
    }
}
