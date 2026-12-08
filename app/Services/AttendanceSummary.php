<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Attendance reporting shared by the admin and trainer sides.
 */
class AttendanceSummary
{
    /** Parse "YYYY-MM" safely. Falls back to the current month; never returns a future month. */
    public static function parseMonth(?string $month): Carbon
    {
        try {
            $d = $month ? Carbon::createFromFormat('!Y-m', $month) : now();
        } catch (\Throwable $e) {
            $d = now();
        }

        if (!$d || $d->greaterThan(now())) {
            $d = now();
        }

        return $d->copy()->startOfMonth();
    }

    /**
     * Monthly overview: total check-ins, corporate vs non-corporate split,
     * and a per-client list for the month.
     *
     * @param string $type all | corporate | regular  (filters the client list only)
     */
    public static function monthOverview(?string $month, string $type = 'all'): array
    {
        $type = in_array($type, ['all', 'corporate', 'regular'], true) ? $type : 'all';

        $monthDate = self::parseMonth($month);
        $start = $monthDate->copy()->startOfMonth();
        $end   = $monthDate->copy()->endOfMonth();

        $clients = User::where('role', 'client')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'is_corporate', 'company_name']);

        $records = Attendance::whereBetween('attended_at', [$start, $end])
            ->whereIn('user_id', $clients->pluck('id'))
            ->get(['id', 'user_id', 'session_slot', 'attended_at']);

        $byUser = $records->groupBy('user_id');

        $rows = $clients->map(function ($client) use ($byUser) {
            $recs = $byUser->get($client->id, collect());
            $last = $recs->max('attended_at');

            return [
                'client'  => $client,
                'corp'    => (bool) $client->is_corporate,
                'count'   => $recs->count(),
                'last'    => $last ? Carbon::parse($last)->format('d M') : null,
            ];
        });

        $corpRows    = $rows->filter(fn ($r) => $r['corp']);
        $regularRows = $rows->filter(fn ($r) => !$r['corp']);

        $totals = [
            'all'              => $rows->sum('count'),
            'corporate'        => $corpRows->sum('count'),
            'regular'          => $regularRows->sum('count'),
            'corporate_active' => $corpRows->where('count', '>', 0)->count(),
            'regular_active'   => $regularRows->where('count', '>', 0)->count(),
            'corporate_clients' => $corpRows->count(),
            'regular_clients'   => $regularRows->count(),
            'morning'          => $records->where('session_slot', 'morning')->count(),
            'midday'           => $records->where('session_slot', 'midday')->count(),
            'evening'          => $records->where('session_slot', 'evening')->count(),
        ];

        $list = match ($type) {
            'corporate' => $corpRows,
            'regular'   => $regularRows,
            default     => $rows,
        };

        // Most active first, then alphabetical (people with no visits fall to the bottom)
        $list = $list->sort(function ($a, $b) {
            return [$b['count'], $a['client']->name] <=> [$a['count'], $b['client']->name];
        })->values();

        // Per-company totals (shown on the corporate tab)
        $companies = $corpRows
            ->groupBy(fn ($r) => $r['client']->company_name ?: 'Unnamed company')
            ->map(fn ($group) => [
                'members' => $group->count(),
                'active'  => $group->where('count', '>', 0)->count(),
                'count'   => $group->sum('count'),
            ])
            ->sortByDesc('count');

        $next = $monthDate->copy()->addMonth()->startOfMonth();

        return [
            'month'       => $monthDate->format('Y-m'),
            'monthLabel'  => $monthDate->format('F Y'),
            'inProgress'  => $monthDate->isSameMonth(now()),
            'prev'        => $monthDate->copy()->subMonth()->format('Y-m'),
            'next'        => $next->lte(now()) ? $next->format('Y-m') : null,
            'type'        => $type,
            'totals'      => $totals,
            'rows'        => $list,
            'companies'   => $companies,
        ];
    }

    /**
     * One client's attendance for a day, a week (Mon–Sun) or a month.
     *
     * @param string|null $view day | week | month
     * @param string|null $date any date inside the wanted period (or "YYYY-MM" for months)
     */
    public static function clientPeriod(int $clientId, ?string $view, ?string $date): array
    {
        $view = in_array($view, ['day', 'week', 'month'], true) ? $view : 'month';

        try {
            if ($date && preg_match('/^\d{4}-\d{2}$/', $date)) {
                $date .= '-01';
            }
            $anchor = $date ? Carbon::parse($date) : now();
        } catch (\Throwable $e) {
            $anchor = now();
        }

        if ($anchor->greaterThan(now())) {
            $anchor = now();
        }
        $anchor = $anchor->copy()->startOfDay();

        switch ($view) {
            case 'day':
                $start = $anchor->copy();
                $end   = $anchor->copy()->endOfDay();
                $label = $anchor->format('l, d M Y');
                $prev  = $anchor->copy()->subDay();
                $next  = $anchor->copy()->addDay();
                break;
            case 'week':
                $start = $anchor->copy()->startOfWeek();
                $end   = $anchor->copy()->endOfWeek();
                $label = $start->format('d M') . ' – ' . $end->format('d M Y');
                $prev  = $start->copy()->subWeek();
                $next  = $start->copy()->addWeek();
                break;
            default: // month
                $start = $anchor->copy()->startOfMonth();
                $end   = $anchor->copy()->endOfMonth();
                $label = $start->format('F Y');
                $prev  = $start->copy()->subMonth();
                $next  = $start->copy()->addMonth();
                break;
        }

        $records = Attendance::where('user_id', $clientId)
            ->whereBetween('attended_at', [$start, $end])
            ->with('trainer:id,name')
            ->orderBy('attended_at')
            ->get();

        $byDate = $records->groupBy(fn ($r) => Carbon::parse($r->attended_at)->toDateString());

        // Day-by-day breakdown for week and month views
        $days = [];
        if ($view !== 'day') {
            foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $d) {
                $days[] = [
                    'date'    => $d->copy(),
                    'records' => $byDate->get($d->toDateString(), collect()),
                    'future'  => $d->greaterThan(today()),
                ];
            }
        }

        // How many days of this period have already happened (for "X of Y days")
        $lastDay = $end->copy()->startOfDay();
        if ($lastDay->greaterThan(today())) {
            $lastDay = today();
        }
        $elapsed = $view === 'day'
            ? 1
            : (int) abs($start->copy()->startOfDay()->diffInDays($lastDay)) + 1;

        $format = $view === 'month' ? 'Y-m' : 'Y-m-d';

        return [
            'view'          => $view,
            'anchor'        => $anchor,
            'anchorValue'   => $anchor->format($format),
            'start'         => $start,
            'end'           => $end,
            'label'         => $label,
            'prevDate'      => $prev->toDateString(),
            'nextDate'      => $next->lte(now()) ? $next->toDateString() : null,
            'records'       => $records,
            'byDate'        => $byDate,
            'days'          => $days,
            'total'         => $records->count(),
            'daysAttended'  => $byDate->count(),
            'daysElapsed'   => $elapsed,
            'slots'         => [
                'morning' => $records->where('session_slot', 'morning')->count(),
                'midday'  => $records->where('session_slot', 'midday')->count(),
                'evening' => $records->where('session_slot', 'evening')->count(),
            ],
            'lifetime'      => Attendance::where('user_id', $clientId)->count(),
        ];
    }
}
