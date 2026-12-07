<?php

namespace App\Services\Analytics;

use App\Models\Business;
use App\Models\BusinessFunnelMetric;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class FunnelAnalyticsService
{
    public const VALID_RANGES = ['today', '7d', '30d', 'all'];

    public function normalizeRange(?string $range): string
    {
        return in_array($range, self::VALID_RANGES, true) ? $range : '30d';
    }

    public function record(Business $business, FunnelEvent $event): void
    {
        try {
            $today = CarbonImmutable::today()->toDateString();
            $now = now();

            DB::table('business_funnel_metrics')->upsert(
                [
                    'business_id' => $business->getKey(),
                    'event_type' => $event->value,
                    'event_date' => $today,
                    'event_count' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                ['business_id', 'event_type', 'event_date'],
                [
                    'event_count' => DB::raw('event_count + 1'),
                    'updated_at' => $now,
                ]
            );
        } catch (Throwable $exception) {
            Log::warning('Funnel analytics recording failed.', [
                'event' => $event->value,
            ]);
        }
    }

    public function recordOnceInSession(Request $request, Business $business, FunnelEvent $event): void
    {
        try {
            $sessionKey = "funnel_tracked.{$business->getKey()}.{$event->value}";

            if ($request->session()->has($sessionKey)) {
                return;
            }

            $this->record($business, $event);
            $request->session()->put($sessionKey, true);
        } catch (Throwable $exception) {
            Log::warning('Session-scoped funnel analytics recording failed.', [
                'event' => $event->value,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function summaryForBusiness(Business $business, ?string $range = '30d'): array
    {
        $range = $this->normalizeRange($range);

        return $this->buildSummary(
            BusinessFunnelMetric::query()->forBusiness($business),
            $range
        );
    }

    /**
     * @param  list<int>  $businessIds
     * @return array<string, mixed>
     */
    public function summaryForBusinesses(array $businessIds, ?string $range = '30d'): array
    {
        $range = $this->normalizeRange($range);

        if ($businessIds === []) {
            return $this->emptySummary($range);
        }

        return $this->buildSummary(
            BusinessFunnelMetric::query()->whereIn('business_id', $businessIds),
            $range
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function platformSummary(?string $range = '30d'): array
    {
        $range = $this->normalizeRange($range);

        return $this->buildSummary(BusinessFunnelMetric::query(), $range);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSummary(Builder $baseQuery, string $range): array
    {
        $startDate = $this->startDateForRange($range);

        $totalsQuery = (clone $baseQuery)
            ->when($startDate !== null, fn (Builder $q) => $q->whereDate('event_date', '>=', $startDate))
            ->selectRaw('event_type, SUM(event_count) as total')
            ->groupBy('event_type')
            ->pluck('total', 'event_type');

        $views = (int) ($totalsQuery[FunnelEvent::PUBLIC_PAGE_VIEW->value] ?? 0);
        $selections = (int) ($totalsQuery[FunnelEvent::EXPERIENCE_SELECTED->value] ?? 0);
        $drafts = (int) ($totalsQuery[FunnelEvent::DRAFT_GENERATED->value] ?? 0);
        $handoffs = (int) ($totalsQuery[FunnelEvent::COPY_AND_OPEN_GOOGLE->value] ?? 0);

        $counts = [
            'public_page_view' => $views,
            'experience_selected' => $selections,
            'draft_generated' => $drafts,
            'copy_and_open_google' => $handoffs,
        ];

        $chartDays = $range === 'today' ? 1 : ($range === '7d' ? 7 : 14);
        $chartStart = CarbonImmutable::today()->subDays($chartDays - 1)->toDateString();

        $dailyRows = (clone $baseQuery)
            ->whereDate('event_date', '>=', $chartStart)
            ->selectRaw('event_date, event_type, SUM(event_count) as total')
            ->groupBy('event_date', 'event_type')
            ->get();

        $dailyMap = [];
        foreach ($dailyRows as $row) {
            $dateKey = $row->event_date instanceof \DateTimeInterface
                ? $row->event_date->format('Y-m-d')
                : (string) $row->event_date;
            $dailyMap[$dateKey][$row->event_type] = (int) $row->total;
        }

        $daily = [];
        $maxDaily = 0;
        for ($i = $chartDays - 1; $i >= 0; $i--) {
            $date = CarbonImmutable::today()->subDays($i);
            $key = $date->toDateString();
            $dayViews = $dailyMap[$key][FunnelEvent::PUBLIC_PAGE_VIEW->value] ?? 0;
            $dayHandoffs = $dailyMap[$key][FunnelEvent::COPY_AND_OPEN_GOOGLE->value] ?? 0;
            $maxDaily = max($maxDaily, $dayViews, $dayHandoffs);

            $daily[] = [
                'date' => $key,
                'label' => $date->format('M j'),
                'views' => $dayViews,
                'selections' => $dailyMap[$key][FunnelEvent::EXPERIENCE_SELECTED->value] ?? 0,
                'drafts' => $dailyMap[$key][FunnelEvent::DRAFT_GENERATED->value] ?? 0,
                'handoffs' => $dayHandoffs,
            ];
        }

        return [
            'range' => $range,
            'counts' => $counts,
            'has_activity' => array_sum($counts) > 0,
            'conversions' => [
                'selection_rate' => $views > 0 ? round(($selections / $views) * 100, 1) : 0.0,
                'draft_rate' => $selections > 0 ? round(($drafts / $selections) * 100, 1) : 0.0,
                'handoff_rate' => $views > 0 ? round(($handoffs / $views) * 100, 1) : 0.0,
            ],
            'daily' => $daily,
            'max_daily' => max($maxDaily, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(string $range): array
    {
        return [
            'range' => $range,
            'counts' => [
                'public_page_view' => 0,
                'experience_selected' => 0,
                'draft_generated' => 0,
                'copy_and_open_google' => 0,
            ],
            'has_activity' => false,
            'conversions' => [
                'selection_rate' => 0.0,
                'draft_rate' => 0.0,
                'handoff_rate' => 0.0,
            ],
            'daily' => [],
            'max_daily' => 1,
        ];
    }

    private function startDateForRange(string $range): ?string
    {
        return match ($range) {
            'today' => CarbonImmutable::today()->toDateString(),
            '7d' => CarbonImmutable::today()->subDays(6)->toDateString(),
            '30d' => CarbonImmutable::today()->subDays(29)->toDateString(),
            default => null,
        };
    }
}
