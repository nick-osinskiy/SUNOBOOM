<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;

final class AccessRequestFilters
{
    public static function parameters(Request $request, bool $reviewed): array
    {
        $raw = $request->query('q');
        $search = is_string($raw) ? mb_substr(trim($raw), 0, 254) : '';
        $outcome = $request->query('outcome');
        return array_filter([
            'status' => $reviewed ? 'reviewed' : null,
            'q' => $search,
            'outcome' => $reviewed && in_array($outcome, ['approved', 'rejected', 'legacy'], true) ? $outcome : null,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public static function apply(Builder $query, array $filters): void
    {
        $search = $filters['q'] ?? null;
        if ($search !== null) {
            if (preg_match('/^(?:[№#]\s*)?([1-9]\d{4})$/u', $search, $parts)) {
                $query->where('public_number', (int) $parts[1]);
            } else {
                $literal = strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']);
                $query->whereRaw("LOWER(email) LIKE ? ESCAPE '!'", ['%'.$literal.'%']);
            }
        }

        $outcome = $filters['outcome'] ?? null;
        if ($outcome === 'legacy') {
            $query->whereNull('decision');
        } elseif ($outcome !== null) {
            $query->where('decision', $outcome);
        }
    }
}
