<?php

// app/Services/DataHelper.php

namespace App\Services;

use Illuminate\Support\Collection;

class DataHelper
{
    public static function storeByFirstCharacter(array|Collection $data, ?string $key)
    {
        $dataByCharacter = [];
        foreach ($data as $dataCell) {
            // Value to sort by
            $value = $key == null
                ? $dataCell
                : $dataCell->$key ?? null;
            if ($value != null && is_string($value)) {
                $char = $value[0];
                if (! array_key_exists($char, $dataByCharacter)) {
                    $dataByCharacter[$char] = [];
                }
                $dataByCharacter[$char][] = $dataCell;
            }
        }

        return $dataByCharacter;
    }

    public static function storeByCharacters(array &$array, string $key, mixed $value): void
    {
        // An empty key has no characters to split, so it would otherwise
        // skip the loop and overwrite the whole array with the value.
        if ($key === '') {
            return;
        }

        $node = &$array;
        foreach (str_split($key) as $char) {
            $node = &$node[$char];
        }
        $node = $value;
    }

    public static function getIds(array|Collection $arr): array
    {
        $ids = [];

        foreach ($arr as $a) {
            $ids[] = $a->id;
        }

        return $ids;
    }
}
