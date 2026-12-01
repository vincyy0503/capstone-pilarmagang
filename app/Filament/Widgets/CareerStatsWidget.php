<?php

namespace App\Filament\Widgets;

use App\Models\CareerValidation;
use App\Models\EvaluationLog;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class CareerStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $activeIds   = CareerValidation::pluck('id')->all();
        $activeCount = count($activeIds);

        if ($activeCount === 0 || !Schema::hasTable('evaluation_logs')) {
            $logs = collect();
        } elseif (
            Schema::hasColumn('evaluation_logs', 'career_validation_id')
            && EvaluationLog::whereIn('career_validation_id', $activeIds)->exists()
        ) {
            $latestIds = EvaluationLog::whereIn('career_validation_id', $activeIds)
                ->selectRaw('MAX(id) as id')
                ->groupBy('career_validation_id')
                ->pluck('id');

            $logs = EvaluationLog::whereIn('id', $latestIds)->get();
        } else {
            $logs = EvaluationLog::orderByDesc('id')->limit($activeCount)->get();
        }

        $totalCalls = $logs->count();
        $validRate  = $totalCalls > 0
            ? round(($logs->filter(fn ($log) => (bool) $log->is_valid_schema)->count() / $totalCalls) * 100, 1)
            : 100.0;
        $avgLatency = $totalCalls > 0
            ? (int) round((float) $logs->avg('latency_ms'))
            : 0;
        $cacheHits  = $logs->filter(fn ($log) => (bool) $log->cache_hit)->count();
        $rawCost    = (float) $logs->sum('cost_usd_est');
        $totalCost  = number_format($rawCost, 4);

        $latencyLabel = $avgLatency >= 1000
            ? number_format($avgLatency / 1000, 1) . 's'
            : number_format($avgLatency) . 'ms';

        $pctCalls   = $totalCalls > 0 ? 100 : 0;
        $pctValid   = (int) round($validRate);
        $pctLatency = $avgLatency > 0 ? min(100, max(15, (int) round(($avgLatency / 25000) * 100))) : 0;
        $pctCost    = $rawCost > 0 ? min(100, max(12, (int) round(($rawCost / 0.01) * 100))) : 0;

        return [
            // 5. Pastel Lilac (#E8C0FC)
            Stat::make('', new HtmlString($this->renderCard(
                title: 'Analisis AI',
                subtitle: 'Pemrosesan data aktif',
                pillText: "Cache: {$cacheHits}x",
                value: number_format($totalCalls),
                percent: $pctCalls,
                bg: '#E8C0FC',
                accent: '#7C3AED'
            ))),

            // 6. Pastel Aqua (#B8F2E6)
            Stat::make('', new HtmlString($this->renderCard(
                title: 'Validitas JSON',
                subtitle: 'Struktur hasil AI valid',
                pillText: 'Tervalidasi',
                value: "{$pctValid}%",
                percent: $pctValid,
                bg: '#B8F2E6',
                accent: '#0D9488',
                valueFontSize: '1.05rem'
            ))),

            // 7. Pastel Peach (#FFD6BA)
            Stat::make('', new HtmlString($this->renderCard(
                title: 'Latensi AI',
                subtitle: 'Rata-rata waktu respons',
                pillText: 'Gemini AI',
                value: $latencyLabel,
                percent: $pctLatency,
                bg: '#FFD6BA',
                accent: '#EA580C',
                valueFontSize: '0.96rem'
            ))),

            // 8. Pastel Periwinkle (#C7CEEA)
            Stat::make('', new HtmlString($this->renderCard(
                title: 'Biaya API',
                subtitle: 'Simulasi token aktif',
                pillText: 'Efisien',
                value: "\${$totalCost}",
                percent: $pctCost,
                bg: '#C7CEEA',
                accent: '#4338CA',
                valueFontSize: '0.72rem'
            ))),
        ];
    }

    protected function renderCard(
        string $title,
        string $subtitle,
        string $pillText,
        string $value,
        int $percent,
        string $bg,
        string $accent,
        string $valueFontSize = '1.35rem'
    ): string {
        $pct = max(0, min(100, $percent));

        return <<<HTML
        <div style="
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            background: {$bg};
            padding: 18px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 134px;
            box-sizing: border-box;
        ">
            <div style="flex: 1; min-width: 0; text-align: left;">
                <div style="color: #0f172a; font-size: 1.02rem; font-weight: 800; letter-spacing: -0.01em; line-height: 1.2; margin-bottom: 5px;">
                    {$title}
                </div>
                <div style="color: #334155; font-size: 0.80rem; font-weight: 500; line-height: 1.35; margin-bottom: 12px;">
                    {$subtitle}
                </div>
                <span style="
                    display: inline-block;
                    background: {$accent};
                    color: #ffffff;
                    font-size: 0.74rem;
                    font-weight: 700;
                    padding: 5px 12px;
                    border-radius: 9999px;
                    white-space: nowrap;
                    box-shadow: 0 3px 8px -2px rgba(15, 23, 42, 0.18);
                ">
                    {$pillText}
                </span>
            </div>

            <div style="
                width: 74px;
                height: 74px;
                border-radius: 50%;
                background-color: rgba(15, 23, 42, 0.14);
                background-image: conic-gradient({$accent} 0% {$pct}%, rgba(15, 23, 42, 0.14) {$pct}% 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            ">
                <div style="
                    width: 58px;
                    height: 58px;
                    border-radius: 50%;
                    background: {$bg};
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    color: #0f172a;
                    font-size: {$valueFontSize};
                    font-weight: 800;
                    white-space: nowrap;
                    font-variant-numeric: tabular-nums;
                ">
                    {$value}
                </div>
            </div>
        </div>
        HTML;
    }
}