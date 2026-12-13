<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
                self::searchText($query, $search);
            }
        }

        $outcome = $filters['outcome'] ?? null;
        if ($outcome === 'legacy') {
            $query->whereNull('decision');
        } elseif ($outcome !== null) {
            $query->where('decision', $outcome);
        }
    }

    public static function supportsFts5(): bool
    {
        return DB::connection()->getDriverName() === 'sqlite'
            && (int) DB::selectOne("SELECT sqlite_compileoption_used('ENABLE_FTS5') AS enabled")->enabled === 1;
    }

    private static function searchText(Builder $query, string $search): void
    {
        preg_match_all('/[\p{L}\p{N}\p{M}]+/u', mb_strtolower($search), $matches);
        $tokens = array_values(array_unique($matches[0]));
        if ($tokens === []) {
            $query->whereRaw('1 = 0');
            return;
        }
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $indexed = self::supportsFts5() ? array_filter($tokens, fn ($token) => mb_strlen($token) >= 3) : [];
        if ($indexed !== []) {
            // With trigram tokenization a quoted literal matches even inside a word.
            $match = implode(' AND ', array_map(fn ($token) => '"'.$token.'"', $indexed));
            $query->whereIn('id', DB::table('access_requests_fts')->select('rowid')
                ->whereRaw('access_requests_fts MATCH ?', [$match]));
        }

        $fallback = array_diff($tokens, $indexed);
        if ($fallback === []) {
            return;
        }
        if ($isSqlite) {
            // FTS5 trigrams cannot match one- or two-character fragments. SQLite LOWER
            // is ASCII-only, so short fragments use a Unicode-aware literal matcher.
            DB::connection()->getPdo()->sqliteCreateFunction('sb_contains', static fn ($text, $fragment): int =>
                $text !== null && mb_stripos((string) $text, (string) $fragment) !== false ? 1 : 0, 2);
        }
        foreach ($fallback as $token) {
            $query->where(function (Builder $where) use ($token, $isSqlite): void {
                if ($isSqlite) {
                    foreach (['public_number', 'email', 'name', 'message', 'decision_reason', 'admin_note'] as $column) {
                        $where->orWhereRaw("sb_contains($column, ?) = 1", [$token]);
                    }
                } else {
                    foreach (['CAST(public_number AS CHAR)', 'email', 'name', 'message', 'decision_reason', 'admin_note'] as $column) {
                        $where->orWhereRaw("LOWER($column) LIKE ?", ['%'.$token.'%']);
                    }
                }
            });
        }
    }
}
