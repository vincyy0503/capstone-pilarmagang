<?php

namespace App\Filament\Resources\CareerValidationResource\Pages;

use App\Filament\Resources\CareerValidationResource;
use App\Models\CareerValidation;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class ListCareerValidations extends ListRecords
{
    protected static string $resource = CareerValidationResource::class;

    public string $activeTabFilter = 'semua';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('+ TAMBAH DATA KARIER')
                ->color('primary'),
        ];
    }

    public function setActiveTabFilter(string $tab): void
    {
        $this->activeTabFilter = in_array($tab, ['semua', 'cv', 'email', 'scam'], true) ? $tab : 'semua';
        $this->resetTable();
    }

    protected function getTableQuery(): Builder
    {
        $query = parent::getTableQuery();
        $columns = Schema::hasTable('career_validations')
            ? Schema::getColumnListing('career_validations')
            : [];

        $serviceCol = null;
        foreach (['fitur_ai', 'fitur', 'jenis_fitur', 'layanan', 'tipe_layanan', 'tipe'] as $col) {
            if (in_array($col, $columns, true)) {
                $serviceCol = $col;
                break;
            }
        }

        $statusCol = null;
        foreach (['status', 'status_validasi', 'status_hasil', 'kategori'] as $col) {
            if (in_array($col, $columns, true)) {
                $statusCol = $col;
                break;
            }
        }

        $emailValues = [
            'AI Klasifikasi Email / Pesan HRD',
            'email_classification',
            'klasifikasi_email',
            'cek_email',
        ];

        if ($this->activeTabFilter === 'cv' && $serviceCol) {
            $query->whereNotIn($serviceCol, $emailValues);
        } elseif ($this->activeTabFilter === 'email' && $serviceCol) {
            $query->whereIn($serviceCol, $emailValues);
        } elseif ($this->activeTabFilter === 'scam' && $statusCol) {
            $query->whereRaw("UPPER(TRIM({$statusCol})) IN (?, ?)", ['SCAM', 'PENIPUAN']);
        }

        return $query;
    }

    public function getSubheading(): string | Htmlable | null
    {
        $totalSemua = CareerValidation::count();

        $columns = Schema::hasTable('career_validations')
            ? Schema::getColumnListing('career_validations')
            : [];

        $serviceCol = null;
        foreach (['fitur_ai', 'fitur', 'jenis_fitur', 'layanan', 'tipe_layanan', 'tipe'] as $col) {
            if (in_array($col, $columns, true)) {
                $serviceCol = $col;
                break;
            }
        }

        $statusCol = null;
        foreach (['status', 'status_validasi', 'status_hasil', 'kategori'] as $col) {
            if (in_array($col, $columns, true)) {
                $statusCol = $col;
                break;
            }
        }

        $emailValues = [
            'AI Klasifikasi Email / Pesan HRD',
            'email_classification',
            'klasifikasi_email',
            'cek_email',
        ];

        $totalCv = $serviceCol ? CareerValidation::whereNotIn($serviceCol, $emailValues)->count() : 0;
        $totalEmail = $serviceCol ? CareerValidation::whereIn($serviceCol, $emailValues)->count() : 0;
        $totalScam = $statusCol ? CareerValidation::whereRaw("UPPER(TRIM({$statusCol})) IN (?, ?)", ['SCAM', 'PENIPUAN'])->count() : 0;

        $tabHtml = '<div id="pm-unified-tabs" style="display:flex; flex-wrap:wrap; align-items:center; gap:8px; background:#f1f5f9; padding:6px; border-radius:14px; border:1px solid #e2e8f0;">'
            . $this->renderTabButton('semua', 'Semua', $totalSemua, '#4f46e5', '#eef2ff')
            . ($serviceCol ? $this->renderTabButton('cv', 'Review CV', $totalCv, '#0284c7', '#e0f2fe') : '')
            . ($serviceCol ? $this->renderTabButton('email', 'Email HRD', $totalEmail, '#059669', '#dcfce7') : '')
            . ($statusCol ? $this->renderTabButton('scam', 'Indikasi Scam', $totalScam, '#dc2626', '#fee2e2') : '')
            . '</div>';

        return new HtmlString(
            '<link rel="preconnect" href="https://fonts.googleapis.com">'
            . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">'
            . '<style>
                .fi-page, .fi-page * {
                    font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif !important;
                }
                .fi-main {
                    background: linear-gradient(135deg, #f3e8ff 0%, #eff6ff 50%, #ecfdf5 100%) !important;
                }
                .fi-header-actions .fi-btn {
                    border-radius: 12px !important;
                    background: rgba(255, 255, 255, 0.92) !important;
                    color: #334155 !important;
                    border: 1px solid #cbd5e1 !important;
                    font-weight: 800 !important;
                    letter-spacing: 0.03em !important;
                    font-size: 0.78rem !important;
                    padding: 8px 14px !important;
                    box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.08) !important;
                }
                .fi-page > .fi-page-header-main-ctn ~ .fi-tabs,
                .fi-tabs[role="tablist"] {
                    display: none !important;
                }
                .fi-ta-ctn {
                    border-radius: 18px !important;
                    border: 1px solid #e2e8f0 !important;
                    border-top: 4px solid #818cf8 !important;
                    box-shadow: 0 8px 22px -10px rgba(15, 23, 42, 0.10) !important;
                    background: rgba(255, 255, 255, 0.95) !important;
                    overflow-x: auto !important;
                }
                .fi-ta-header-toolbar {
                    display: flex !important;
                    flex-wrap: wrap !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 10px !important;
                    padding: 10px 14px !important;
                    background: #ffffff !important;
                    border-bottom: 1px solid #f1f5f9 !important;
                }

                /* Tabel sedikit lebih kompak agar tombol Delete tidak kepotong + kolom tengah rapi */
                .fi-ta-table {
                    width: 100% !important;
                    table-layout: auto !important;
                }
                .fi-ta-table thead tr {
                    background: linear-gradient(90deg, #eef2ff 0%, #f0f9ff 100%) !important;
                }
                .fi-ta-table thead th {
                    font-size: 0.73rem !important;
                    font-weight: 800 !important;
                    color: #334155 !important;
                    text-transform: none !important;
                    letter-spacing: 0 !important;
                    padding: 7px 6px !important;
                    white-space: nowrap !important;
                }
                .fi-ta-table thead th:nth-child(1) .fi-ta-header-cell-label,
                .fi-ta-table thead th:nth-child(2) .fi-ta-header-cell-label,
                .fi-ta-table thead th:nth-child(3) .fi-ta-header-cell-label,
                .fi-ta-table thead th:nth-child(5) .fi-ta-header-cell-label {
                    justify-content: center !important;
                    text-align: center !important;
                    width: 100% !important;
                }
                .fi-ta-table thead th:nth-child(1) button,
                .fi-ta-table thead th:nth-child(2) button,
                .fi-ta-table thead th:nth-child(3) button,
                .fi-ta-table thead th:nth-child(5) button {
                    justify-content: center !important;
                    width: 100% !important;
                }
                .fi-ta-table tbody tr {
                    transition: background-color 0.15s ease !important;
                }
                .fi-ta-table tbody tr:hover {
                    background-color: #f8fafc !important;
                }
                .fi-ta-table tbody td {
                    padding: 8px 6px !important;
                    font-size: 0.78rem !important;
                    font-weight: 600 !important;
                    color: #1e293b !important;
                    vertical-align: middle !important;
                }
                .fi-ta-table tbody td:nth-child(1),
                .fi-ta-table tbody td:nth-child(2),
                .fi-ta-table tbody td:nth-child(3),
                .fi-ta-table tbody td:nth-child(5) {
                    text-align: center !important;
                }
                .fi-ta-table tbody td:nth-child(1) > div,
                .fi-ta-table tbody td:nth-child(2) > div,
                .fi-ta-table tbody td:nth-child(3) > div,
                .fi-ta-table tbody td:nth-child(5) > div {
                    justify-content: center !important;
                    text-align: center !important;
                }
                .fi-ta-table tbody td:first-child {
                    padding-left: 8px !important;
                }
                .fi-ta-table tbody td:last-child {
                    padding-right: 8px !important;
                    white-space: nowrap !important;
                }
                .fi-ta-record-actions {
                    flex-wrap: nowrap !important;
                    gap: 4px !important;
                }
                .fi-ta-record-actions .fi-link,
                .fi-ta-record-actions .fi-btn {
                    font-size: 0.71rem !important;
                    font-weight: 700 !important;
                    white-space: nowrap !important;
                }
                .fi-badge {
                    border-radius: 8px !important;
                    padding: 2px 7px !important;
                    font-weight: 700 !important;
                    font-size: 0.69rem !important;
                    white-space: nowrap !important;
                }
            </style>'
            . '<div style="margin-top:3px; color:#475569; font-size:0.84rem; font-weight:500;">'
            . 'Kelola dan pantau hasil review CV ATS serta verifikasi pesan HRD berbasis Gemini AI.'
            . '</div>'
            . '<script>
                (function () {
                    function moveTabsIntoToolbar() {
                        const tabsEl = document.getElementById("pm-unified-tabs");
                        const toolbar = document.querySelector(".fi-ta-header-toolbar");
                        if (!tabsEl || !toolbar) return;
                        if (tabsEl.parentElement !== toolbar) {
                            toolbar.prepend(tabsEl);
                        }
                    }
                    document.addEventListener("DOMContentLoaded", moveTabsIntoToolbar);
                    document.addEventListener("livewire:navigated", moveTabsIntoToolbar);
                    document.addEventListener("livewire:morph.updated", moveTabsIntoToolbar);
                    const observer = new MutationObserver(moveTabsIntoToolbar);
                    observer.observe(document.body, { childList: true, subtree: true });
                    moveTabsIntoToolbar();
                })();
            </script>'
            . $tabHtml
        );
    }

    protected function renderTabButton(string $key, string $label, int $count, string $color, string $badgeBg): string
    {
        $isActive = $this->activeTabFilter === $key;
        $btnStyle = $isActive
            ? "background:#ffffff; color:{$color}; box-shadow:0 2px 8px rgba(15,23,42,0.10);"
            : 'background:transparent; color:#334155;';

        return '<button type="button" wire:click="setActiveTabFilter(\'' . $key . '\')" style="'
            . $btnStyle
            . ' display:inline-flex; align-items:center; gap:7px; padding:7px 14px; border-radius:10px; border:none; cursor:pointer; font-size:0.86rem; font-weight:800; transition:all 0.15s ease; white-space:nowrap;">'
            . '<span>' . e($label) . '</span>'
            . '<span style="background:' . $badgeBg . '; color:' . $color . '; padding:2px 8px; border-radius:999px; font-size:0.76rem; font-weight:800;">' . $count . '</span>'
            . '</button>';
    }
}