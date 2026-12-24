<?php

namespace Minio\Services\Admin;

use Minio\Models\PageVisit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Aggregates site traffic from the page_visits table for the admin
 * dashboard.
 *
 * Kept deliberately join-free: every query reads page_visits only (the
 * path column survives page deletion), so the homepage chart stays fast
 * and independent of the pages table.
 */
class AnalyticsService
{
    /**
     * Number of visits per day for the last $days days, oldest first.
     *
     * Every day in the window is included (zero-filled), so the line
     * chart always renders a continuous axis.
     *
     * @return Collection<string, int> label (d/m) => visits
     */
    public function visitsByDay(int $days = 30): Collection
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $end = now()->endOfDay();

        $rows = PageVisit::query()
            ->whereBetween('visited_at', [$start, $end])
            ->selectRaw('DATE(visited_at) as visited_date, COUNT(*) as total')
            ->groupBy('visited_date')
            ->pluck('total', 'visited_date');

        $labels = collect();

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $start->copy()->addDays($i);
            $key = $day->format('Y-m-d');

            $labels[$day->format('d/m')] = (int) ($rows[$key] ?? 0);
        }

        return $labels;
    }

    public function totalVisits(?int $days = null): int
    {
        return PageVisit::query()
            ->when($days !== null, fn ($query) => $query->where(
                'visited_at',
                '>=',
                now()->startOfDay()->subDays($days - 1),
            ))
            ->count();
    }

    public function visitsToday(): int
    {
        return $this->totalVisits(1);
    }

    /**
     * Page views for the previous period of the same length, used to
     * compute the "vs previous period" delta shown on the chart header.
     */
    public function previousPeriodVisits(int $days): int
    {
        $end = now()->startOfDay()->subDays($days);

        return PageVisit::query()
            ->whereBetween('visited_at', [
                $end->copy()->subDays($days - 1),
                $end->copy()->endOfDay(),
            ])
            ->count();
    }

    /**
     * Most visited pages for the given period, without joining pages —
     * the stored path is already human readable (/about-us).
     *
     * @return Collection<int, array{path: string, visits: int}>
     */
    public function topPages(int $days = 30, int $limit = 5): Collection
    {
        $start = now()->startOfDay()->subDays($days - 1);

        return PageVisit::query()
            ->where('visited_at', '>=', $start)
            ->select('path')
            ->selectRaw('COUNT(*) as visits')
            ->groupBy('path')
            ->orderByDesc('visits')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'path' => $row->path,
                'visits' => (int) $row->visits,
            ])
            ->values();
    }

    /**
     * One-line summary used by the four dashboard highlight cards:
     * today's visits and its delta against the previous day.
     *
     * @return array{count: int, delta: int, deltaPercent: float}
     */
    public function highlights(): array
    {
        $today = (int) PageVisit::query()
            ->where('visited_at', '>=', now()->startOfDay())
            ->count();

        $yesterday = (int) PageVisit::query()
            ->whereBetween('visited_at', [
                now()->startOfDay()->subDay(),
                now()->startOfDay()->subSecond(),
            ])
            ->count();

        $delta = $today - $yesterday;
        $deltaPercent = $yesterday > 0
            ? round($delta / $yesterday * 100, 1)
            : 0.0;

        return [
            'count' => $today,
            'delta' => $delta,
            'deltaPercent' => $deltaPercent,
        ];
    }

    /**
     * Unique/returning approximation: visits that came with a referrer
     * external to the site vs same-site navigation, for the last period.
     */
    public function referralSplit(int $days = 30): array
    {
        $start = now()->startOfDay()->subDays($days - 1);

        $base = config('app.url');

        $external = (int) PageVisit::query()
            ->where('visited_at', '>=', $start)
            ->whereNotNull('referrer')
            ->where('referrer', 'not like', $base.'%')
            ->count();

        $total = (int) PageVisit::query()
            ->where('visited_at', '>=', $start)
            ->count();

        return [
            'direct' => max(0, $total - $external),
            'external' => $external,
        ];
    }
}