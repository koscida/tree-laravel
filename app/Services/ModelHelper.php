<?php

// app/Services/ModelHelper.php

namespace App\Services;

class ModelHelper
{
    /**
     * Ids are plain positive integers that fit a signed 64-bit primary key.
     */
    public static function isValidId(string $value): bool
    {
        if (preg_match('/^[0-9]+$/', $value) !== 1) {
            return false;
        }

        $digits = ltrim($value, '0');

        if ($digits === '') {
            return true;
        }

        $max = (string) PHP_INT_MAX;

        if (strlen($digits) !== strlen($max)) {
            return strlen($digits) < strlen($max);
        }

        return strcmp($digits, $max) <= 0;
    }
}
