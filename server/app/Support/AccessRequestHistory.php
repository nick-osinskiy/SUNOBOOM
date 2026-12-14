<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class AccessRequestHistory
{
    public static function page(array $filters): LengthAwarePaginator
    {
        $submitted = DB::table('access_requests')
            ->selectRaw("id AS request_id, public_number, email, created_at AS occurred_at,
                'submitted' AS event_kind, NULL AS decision, NULL AS reason, 0 AS priority, 0 AS event_id");
        $current = DB::table('access_requests')->whereNotNull('reviewed_at')
            ->selectRaw("id AS request_id, public_number, email, reviewed_at AS occurred_at,
                CASE WHEN decision_version > 1 THEN 'revised' ELSE 'decided' END AS event_kind,
                decision, decision_reason AS reason, 2 AS priority, decision_version AS event_id");
        $previous = DB::table('access_request_decision_history as previous')
            ->join('access_requests as request', 'request.id', '=', 'previous.access_request_id')
            ->selectRaw("request.id AS request_id, request.public_number, request.email,
                previous.decided_at AS occurred_at, 'previous' AS event_kind,
                previous.decision, previous.reason, 1 AS priority, previous.id AS event_id");

        $events = DB::query()->fromSub($submitted->unionAll($current)->unionAll($previous), 'events');
        if ($filters !== []) {
            $matching = DB::table('access_requests')->select('id');
            AccessRequestFilters::apply($matching, $filters);
            $events->whereIn('request_id', $matching);
        }

        return $events->orderByDesc('occurred_at')->orderByDesc('priority')
            ->orderByDesc('event_id')->orderByDesc('request_id')->paginate(30)
            ->appends(['section' => 'history'] + $filters);
    }
}
