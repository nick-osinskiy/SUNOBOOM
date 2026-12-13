<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class AccessRequestNumbers
{
    // Call inside the same transaction as the request insert or migration backfill.
    public static function reserve(): int
    {
        $numbers = DB::table('access_request_numbers');
        for ($attempt = 0; $attempt < 20; ++$attempt) {
            $number = random_int(10000, 99999);
            if ($numbers->insertOrIgnore(['number' => $number]) === 1) {
                return $number;
            }
        }

        // Keep allocation reliable even when a significant part of the range is taken.
        $free = array_values(array_diff(range(10000, 99999), $numbers->pluck('number')->all()));
        while ($free !== []) {
            $index = random_int(0, count($free) - 1);
            $number = $free[$index];
            $free[$index] = $free[count($free) - 1];
            array_pop($free);
            if ($numbers->insertOrIgnore(['number' => $number]) === 1) {
                return $number;
            }
        }

        throw new RuntimeException('Access request number range exhausted.');
    }
}
