<?php

namespace App\Filament\Widgets;

use App\Models\CareerValidation;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Throwable;

class CareerStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        try {
            $totalData    = CareerValidation::count();
            $statusColumn = $this->detectStatusColumn();

            $totalValid = $statusColumn
                ? CareerValidation::whereRaw("UPPER(TRIM({$statusColumn})) IN (?, ?, ?)", ['VALID', 'ASLI', 'LOLOS'])->count()
                : 0;

            $totalPerbaikan = $statusColumn
                ? CareerValidation::whereRaw("UPPER(TRIM({$statusColumn})) IN (?, ?, ?, ?)", ['TIDAK VALID', 'INVALID', 'PENOLAKAN', 'PERLU PERBAIKAN'])->count()
                : 0;

            $totalScam = $statusColumn
                ? CareerValidation::whereRaw("UPPER(TRIM({$statusColumn})) IN (?, ?)", ['SCAM', 'PENIPUAN'])->count()
                : 0;

            $pctTotal     = $totalData > 0 ? 100 : 0;
            $pctValid     = $totalData > 0 ? (int) round(($totalValid / $totalData) * 100) : 0;
            $pctPerbaikan = $totalData > 0 ? (int) round(($totalPerbaikan / $totalData) * 100) : 0;
            $pctScam      = $totalData > 0 ? (int) round(($totalScam / $totalData) * 100) : 0;

            $assets = '<link rel="preconnect" href="https://fonts.googleapis.com">'
                . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
                . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">'
                . '<style>
                    .fi-wi-stats-overview-stat {
                        padding: 0 !important;
                        border: none !important;
                        border-radius: 20px !important;
                        overflow: hidden !important;
                        box-shadow: 0 6px 16px -6px rgba(15, 23, 42, 0.10) !important;
                        transition: transform 0.2s ease, box-shadow 0.2s ease !important;
                    }
                    .fi-wi-stats-overview-stat:hover {
                        transform: translateY(-2px) !important;
                        box-shadow: 0 10px 20px -6px rgba(15, 23, 42, 0.14) !important;
                    }
                    .fi-wi-stats-overview-stat > div,
                    .fi-wi-stats-overview-stat .grid {
                        width: 100% !important;
                        display: block !important;
                        gap: 0 !important;
                    }
                    .fi-wi-stats-overview-stat .fi-wi-stats-overview-stat-label {
                        display: none !important;
                    }
                    .fi-wi-stats-overview-stat .fi-wi-stats-overview-stat-value {
                        font-size: inherit !important;
                        font-weight: inherit !important;
                        line-height: normal !important;
                    }
                </style>';

            return [
                // 1. Pastel Baby Blue (#A8DEFA)
                Stat::make('', new HtmlString($assets . $this->renderCard(
                    title: 'Total Pengajuan',
                    subtitle: 'Total CV & pesan HRD',
                    pillText: 'Semua Data',
                    value: number_format($totalData),
                    percent: $pctTotal,
                    bg: '#A8DEFA',
                    accent: '#2563EB'
                ))),

                // 2. Pastel Mint (#D0F4E0)
                Stat::make('', new HtmlString($this->renderCard(
                    title: 'Lolos Review',
                    subtitle: 'CV layak & email asli',
                    pillText: "{$pctValid}% total",
                    value: number_format($totalValid),
                    percent: $pctValid,
                    bg: '#D0F4E0',
                    accent: '#059669'
                ))),

                // 3. Pastel Butter Yellow (#FCF5BF)
                Stat::make('', new HtmlString($this->renderCard(
                    title: 'Perlu Perbaikan',
                    subtitle: 'CV revisi & penolakan',
                    pillText: "{$pctPerbaikan}% total",
                    value: number_format($totalPerbaikan),
                    percent: $pctPerbaikan,
                    bg: '#FCF5BF',
                    accent: '#D97706'
                ))),

                // 4. Pastel Pink (#FF99C8)
                Stat::make('', new HtmlString($this->renderCard(
                    title: 'Indikasi Scam',
                    subtitle: 'Pesan berisiko penipuan',
                    pillText: "{$pctScam}% total",
                    value: number_format($totalScam),
                    percent: $pctScam,
                    bg: '#FF99C8',
                    accent: '#BE185D'
                ))),
            ];
        } catch (Throwable $e) {
            return [];
        }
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

    protected function detectStatusColumn(): ?string
    {
        $columns = Schema::getColumnListing('career_validations');

        $candidates = [
            'status',
            'status_validasi',
            'ai_status',
            'status_ai',
            'hasil_validasi',
            'hasil_status',
            'hasil',
            'kategori',
        ];

        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        $sampleRows = DB::table('career_validations')->limit(10)->get();
        foreach ($sampleRows as $row) {
            foreach ((array) $row as $col => $val) {
                if (is_string($val) && in_array(strtoupper(trim($val)), ['VALID', 'ASLI', 'LOLOS', 'TIDAK VALID', 'INVALID', 'SCAM', 'PENOLAKAN', 'ERROR', 'PENDING'], true)) {
                    return $col;
                }
            }
        }

        return null;
    }
}