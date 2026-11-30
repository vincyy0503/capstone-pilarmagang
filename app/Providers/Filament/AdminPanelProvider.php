<?php

namespace App\Providers\Filament;

use App\Filament\Resources\CareerValidationResource;
use App\Filament\Widgets\CareerStatsOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->registration()
            ->brandName('PilarMagang')
            ->brandLogo(fn () => new HtmlString('
                <div style="display:flex;align-items:center;gap:11px;">
                    <div style="width:38px;height:38px;border-radius:11px;background:linear-gradient(135deg,#6366f1,#0ea5e9);color:#ffffff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;box-shadow:0 4px 14px rgba(99,102,241,0.45);">
                        PM
                    </div>
                    <div style="display:flex;flex-direction:column;line-height:1.15;">
                        <span style="font-size:15.5px;font-weight:700;letter-spacing:-0.02em;color:#ffffff;">PilarMagang</span>
                        <span style="font-size:11px;font-weight:500;color:#7dd3fc;">AI Career Assistant</span>
                    </div>
                </div>
            '))
            ->brandLogoHeight('2.5rem')
           ->renderHook(
                \Filament\View\PanelsRenderHook::STYLES_AFTER,
                fn (): string => request()->routeIs('filament.*.auth.login')
                    ? <<<'HTML'
                    <style>
                        /* Latar halaman login */
                        .fi-simple-layout {
                            min-height: 100vh !important;
                            background: radial-gradient(circle at top right, #e0e7ff 0%, #f8fafc 45%, #e0f2fe 100%) !important;
                            padding: 1.5rem !important;
                        }
                        html.dark .fi-simple-layout {
                            background: radial-gradient(circle at top right, #1e1b4b 0%, #0f172a 55%, #082f49 100%) !important;
                        }

                        /* Kartu utama login */
                        .fi-simple-layout .fi-simple-main {
                            max-width: 26rem !important;
                            width: 100% !important;
                            padding: 2.25rem 2rem !important;
                            border-radius: 1.25rem !important;
                            background: rgba(255, 255, 255, 0.96) !important;
                            backdrop-filter: blur(12px) !important;
                            border: 1px solid rgba(226, 232, 240, 0.9) !important;
                            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.08), 0 4px 12px -2px rgba(15, 23, 42, 0.04) !important;
                        }
                        html.dark .fi-simple-layout .fi-simple-main {
                            background: rgba(15, 23, 42, 0.92) !important;
                            border-color: rgba(51, 65, 85, 0.7) !important;
                            box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.45) !important;
                        }

                        /* Header & susunan logo */
                        .fi-simple-layout .fi-simple-header {
                            display: flex !important;
                            flex-direction: column !important;
                            align-items: center !important;
                            gap: 0.75rem !important;
                            margin-bottom: 1.5rem !important;
                        }
                        .fi-simple-layout .fi-logo {
                            display: flex !important;
                            align-items: center !important;
                            justify-content: center !important;
                            height: auto !important;
                            margin: 0 !important;
                        }
                        .fi-simple-layout .fi-logo > div,
                        .fi-simple-layout .fi-logo > a {
                            display: inline-flex !important;
                            align-items: center !important;
                            gap: 0.85rem !important;
                            text-align: left !important;
                            text-decoration: none !important;
                        }

                        /* Kotak ikon PM */
                        .fi-simple-layout .fi-logo > div > :first-child,
                        .fi-simple-layout .fi-logo > a > :first-child {
                            display: inline-flex !important;
                            align-items: center !important;
                            justify-content: center !important;
                            width: 2.75rem !important;
                            height: 2.75rem !important;
                            border-radius: 0.8rem !important;
                            background: linear-gradient(135deg, #4f46e5 0%, #0284c7 100%) !important;
                            color: #ffffff !important;
                            font-weight: 800 !important;
                            font-size: 1rem !important;
                            letter-spacing: 0.02em !important;
                            box-shadow: 0 10px 20px -5px rgba(79, 70, 229, 0.4) !important;
                            flex-shrink: 0 !important;
                        }
                        .fi-simple-layout .fi-logo > div > :first-child *,
                        .fi-simple-layout .fi-logo > a > :first-child * {
                            color: #ffffff !important;
                        }

                        /* Teks PilarMagang & subjudul */
                        .fi-simple-layout .fi-logo > div > :nth-child(2),
                        .fi-simple-layout .fi-logo > a > :nth-child(2) {
                            display: flex !important;
                            flex-direction: column !important;
                            justify-content: center !important;
                        }
                        .fi-simple-layout .fi-logo > div > :nth-child(2) > :first-child,
                        .fi-simple-layout .fi-logo > a > :nth-child(2) > :first-child {
                            color: #0f172a !important;
                            font-size: 1.3rem !important;
                            font-weight: 800 !important;
                            line-height: 1.15 !important;
                            letter-spacing: -0.025em !important;
                        }
                        .fi-simple-layout .fi-logo > div > :nth-child(2) > :nth-child(2),
                        .fi-simple-layout .fi-logo > a > :nth-child(2) > :nth-child(2) {
                            color: #4f46e5 !important;
                            font-size: 0.75rem !important;
                            font-weight: 600 !important;
                            line-height: 1.25 !important;
                            margin-top: 2px !important;
                        }
                        html.dark .fi-simple-layout .fi-logo > div > :nth-child(2) > :first-child,
                        html.dark .fi-simple-layout .fi-logo > a > :nth-child(2) > :first-child {
                            color: #f8fafc !important;
                        }
                        html.dark .fi-simple-layout .fi-logo > div > :nth-child(2) > :nth-child(2),
                        html.dark .fi-simple-layout .fi-logo > a > :nth-child(2) > :nth-child(2) {
                            color: #818cf8 !important;
                        }

                        /* Judul "Sign in" di bawah logo */
                        .fi-simple-layout .fi-simple-header-heading {
                            font-size: 1.125rem !important;
                            font-weight: 700 !important;
                            color: #334155 !important;
                            padding-top: 0.85rem !important;
                            border-top: 1px solid #f1f5f9 !important;
                            width: 100% !important;
                            text-align: center !important;
                        }
                        html.dark .fi-simple-layout .fi-simple-header-heading {
                            color: #cbd5e1 !important;
                            border-top-color: #1e293b !important;
                        }

                        /* Input & tombol login */
                        .fi-simple-layout .fi-input-wrp {
                            border-radius: 0.75rem !important;
                        }
                        .fi-simple-layout .fi-form-actions .fi-btn {
                            width: 100% !important;
                            border-radius: 0.75rem !important;
                            padding-top: 0.65rem !important;
                            padding-bottom: 0.65rem !important;
                            font-weight: 600 !important;
                            box-shadow: 0 8px 18px -4px rgba(79, 70, 229, 0.35) !important;
                        }
                    </style>
                    HTML
                    : ''
            )
            ->font('Plus Jakarta Sans')
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(MaxWidth::Full)
            ->spa()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                CareerStatsOverview::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new HtmlString(<<<'HTML'
                    <style>
                        .fi-body {
                            background: linear-gradient(135deg, #eef2ff 0%, #f1f5f9 52%, #e0f2fe 100%) !important;
                            min-height: 100vh;
                        }
                        .dark .fi-body {
                            background: linear-gradient(135deg, #090d16 0%, #0f172a 100%) !important;
                        }
                        .fi-sidebar {
                            background: linear-gradient(180deg, #0f172a 0%, #1e1b4b 100%) !important;
                            border-right: 1px solid rgba(99, 102, 241, 0.25) !important;
                            box-shadow: 4px 0 24px rgba(15, 23, 42, 0.12);
                        }
                        .fi-sidebar-header {
                            background: rgba(15, 23, 42, 0.55) !important;
                            border-bottom: 1px solid rgba(148, 163, 184, 0.14) !important;
                        }
                        .fi-sidebar-item-label {
                            color: #cbd5e1 !important;
                            font-weight: 500 !important;
                        }
                        .fi-sidebar-item-icon {
                            color: #94a3b8 !important;
                        }
                        .fi-sidebar-item-button:hover {
                            background: rgba(99, 102, 241, 0.18) !important;
                        }
                        .fi-sidebar-item-active .fi-sidebar-item-button {
                            background: linear-gradient(135deg, #4f46e5 0%, #0ea5e9 100%) !important;
                            box-shadow: 0 4px 14px rgba(79, 70, 229, 0.45) !important;
                        }
                        .fi-sidebar-item-active .fi-sidebar-item-label,
                        .fi-sidebar-item-active .fi-sidebar-item-icon {
                            color: #ffffff !important;
                            font-weight: 600 !important;
                        }
                        .fi-sidebar-close-collapse-btn,
                        .fi-sidebar-open-collapse-btn {
                            color: #cbd5e1 !important;
                        }
                        .fi-topbar nav {
                            background: rgba(255, 255, 255, 0.85) !important;
                            backdrop-filter: blur(12px);
                            border-bottom: 2px solid rgba(99, 102, 241, 0.15) !important;
                        }
                        .dark .fi-topbar nav {
                            background: rgba(15, 23, 42, 0.85) !important;
                        }
                        .fi-breadcrumbs-item-label {
                            font-weight: 600 !important;
                            color: #4f46e5 !important;
                        }
                        .fi-header-heading {
                            letter-spacing: -0.02em !important;
                            color: #0f172a !important;
                        }
                        .dark .fi-header-heading {
                            color: #f8fafc !important;
                        }

                        /* Kartu statistik Dashboard */
                        .fi-wi-stats-overview-stat {
                            background: #ffffff !important;
                            border-radius: 1rem !important;
                            border: 1px solid #dbeafe !important;
                            border-top: 4px solid #4f46e5 !important;
                            box-shadow: 0 8px 22px -6px rgba(30, 41, 59, 0.08) !important;
                            transition: transform 0.2s ease, box-shadow 0.2s ease;
                        }
                        .fi-wi-stats-overview-stat:nth-child(2) {
                            border-top-color: #10b981 !important;
                        }
                        .fi-wi-stats-overview-stat:nth-child(3) {
                            border-top-color: #f43f5e !important;
                        }
                        .fi-wi-stats-overview-stat:nth-child(4) {
                            border-top-color: #0ea5e9 !important;
                        }
                        .fi-wi-stats-overview-stat:hover {
                            transform: translateY(-2px);
                            box-shadow: 0 12px 26px -6px rgba(79, 70, 229, 0.16) !important;
                        }
                        .dark .fi-wi-stats-overview-stat {
                            background: #1e293b !important;
                            border-color: #334155 !important;
                        }

                        /* Form section & tabel */
                        .fi-section, .fi-ta-ctn {
                            background: #ffffff !important;
                            border-radius: 1rem !important;
                            border: 1px solid #cbd5e1 !important;
                            border-top: 4px solid #6366f1 !important;
                            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.06) !important;
                            overflow: hidden;
                        }
                        .fi-form > div > div:nth-child(2) .fi-section {
                            border-top-color: #0ea5e9 !important;
                        }
                        .fi-form > div > div:nth-child(3) .fi-section,
                        .pm-ai-section {
                            border-top-color: #10b981 !important;
                        }
                        .dark .fi-section, .dark .fi-ta-ctn {
                            background: #1e293b !important;
                            border-color: #334155 !important;
                        }
                        .fi-section-header {
                            background: linear-gradient(90deg, #f8fafc 0%, #eef2ff 100%) !important;
                            border-bottom: 1px solid #e2e8f0 !important;
                            padding-top: 0.9rem !important;
                            padding-bottom: 0.9rem !important;
                        }
                        .dark .fi-section-header {
                            background: rgba(15, 23, 42, 0.6) !important;
                            border-bottom: 1px solid #334155 !important;
                        }
                        .fi-fo-field-wrp-label label {
                            font-weight: 600 !important;
                            color: #1e293b !important;
                        }
                        .dark .fi-fo-field-wrp-label label {
                            color: #e2e8f0 !important;
                        }
                        .fi-input-wrp {
                            border-radius: 0.65rem !important;
                            transition: box-shadow 0.15s ease;
                        }
                        .fi-input-wrp:focus-within {
                            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.18) !important;
                        }
                        .filepond--panel-root {
                            background-color: #f8fafc !important;
                            border: 1.5px dashed #93c5fd !important;
                            border-radius: 0.75rem !important;
                        }
                        .dark .filepond--panel-root {
                            background-color: #0f172a !important;
                            border-color: #334155 !important;
                        }
                        .fi-ta-header-cell {
                            background: linear-gradient(90deg, #eef2ff 0%, #f8fafc 100%) !important;
                            color: #1e1b4b !important;
                            font-weight: 700 !important;
                            text-transform: uppercase;
                            font-size: 0.72rem !important;
                            letter-spacing: 0.04em;
                        }
                        .dark .fi-ta-header-cell {
                            background: rgba(30, 41, 59, 0.9) !important;
                            color: #e2e8f0 !important;
                        }
                        .fi-ta-row:hover {
                            background-color: rgba(99, 102, 241, 0.05) !important;
                        }
                        .fi-btn {
                            border-radius: 0.65rem !important;
                            font-weight: 600 !important;
                        }
                        .fi-btn-color-primary {
                            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%) !important;
                            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25) !important;
                        }
                        .pm-json-scroll::-webkit-scrollbar {
                            width: 7px;
                            height: 7px;
                        }
                        .pm-json-scroll::-webkit-scrollbar-thumb {
                            background: #334155;
                            border-radius: 999px;
                        }
                    </style>
                HTML)
            )
            ->renderHook(
                PanelsRenderHook::CONTENT_START,
                function (): HtmlString {
                    if (!request()->routeIs('filament.admin.pages.dashboard')) {
                        return new HtmlString('');
                    }

                    $listUrl = class_exists(CareerValidationResource::class)
                        ? CareerValidationResource::getUrl('index')
                        : '/admin/career-validations';
                    $createUrl = class_exists(CareerValidationResource::class)
                        ? CareerValidationResource::getUrl('create')
                        : '/admin/career-validations/create';

                    return new HtmlString("
                        <div style=\"margin-top:1.5rem;padding:1.65rem 2rem;border-radius:1.15rem;background:linear-gradient(135deg,#1e1b4b 0%,#312e81 48%,#0284c7 100%);color:#ffffff;box-shadow:0 14px 30px -8px rgba(30,27,75,0.35);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:1.25rem;position:relative;overflow:hidden;\">
                            <div style=\"max-width:640px;position:relative;z-index:1;\">
                                <span style=\"display:inline-block;padding:0.25rem 0.7rem;border-radius:999px;background:rgba(255,255,255,0.16);color:#bae6fd;font-size:0.72rem;font-weight:700;letter-spacing:0.06em;margin-bottom:0.6rem;\">
                                    GEMINI AI CAREER ASSISTANT
                                </span>
                                <h2 style=\"font-size:1.45rem;font-weight:800;letter-spacing:-0.02em;margin:0 0 0.4rem 0;color:#ffffff;\">
                                    Selamat Datang di Panel PilarMagang
                                </h2>
                                <p style=\"font-size:0.9rem;color:#e0e7ff;margin:0;line-height:1.5;\">
                                    Evaluasi kecocokan CV mahasiswa terhadap lowongan magang serta deteksi keaslian email & pesan rekrutmen HRD secara otomatis.
                                </p>
                            </div>
                            <div style=\"display:flex;flex-wrap:wrap;gap:0.75rem;position:relative;z-index:1;\">
                                <a href=\"{$createUrl}\" style=\"padding:0.65rem 1.2rem;border-radius:0.7rem;background:#ffffff;color:#1e1b4b;font-weight:700;font-size:0.85rem;text-decoration:none;box-shadow:0 4px 12px rgba(0,0,0,0.15);\">
                                    + Input Review / Cek Email
                                </a>
                                <a href=\"{$listUrl}\" style=\"padding:0.65rem 1.2rem;border-radius:0.7rem;background:rgba(255,255,255,0.16);color:#ffffff;border:1px solid rgba(255,255,255,0.3);font-weight:600;font-size:0.85rem;text-decoration:none;\">
                                    Lihat Data Validasi &rarr;
                                </a>
                            </div>
                        </div>
                    ");
                }
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn () => new HtmlString(<<<'HTML'
                    <script>
                        (function () {
                            let observer = null;

                            function escapeHtml(str) {
                                return String(str)
                                    .replace(/&/g, '&amp;')
                                    .replace(/</g, '&lt;')
                                    .replace(/>/g, '&gt;');
                            }

                            function formatColoredJson(raw) {
                                let pretty = raw.trim();
                                try {
                                    pretty = JSON.stringify(JSON.parse(pretty), null, 2);
                                } catch (e) {}

                                const escaped = escapeHtml(pretty);
                                return escaped.replace(
                                    /("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g,
                                    function (match) {
                                        let style = 'color:#c084fc;font-weight:600;';
                                        if (/^"/.test(match)) {
                                            if (/:$/.test(match)) {
                                                style = 'color:#38bdf8;font-weight:600;';
                                            } else if (/tidak_terbaca/i.test(match) || match === '""') {
                                                style = 'color:#fda4af;background:rgba(244,63,94,0.2);padding:1px 6px;border-radius:4px;font-weight:600;';
                                            } else {
                                                style = 'color:#34d399;';
                                            }
                                        } else if (/true|false/.test(match)) {
                                            style = 'color:#f472b6;font-weight:600;';
                                        } else if (/null/.test(match)) {
                                            style = 'color:#fbbf24;font-style:italic;';
                                        }
                                        return '<span style="' + style + '">' + match + '</span>';
                                    }
                                );
                            }

                            function buildAnalysisHtml(rawText) {
                                const text = rawText.trim();
                                if (!text) {
                                    return '<div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;color:#64748b;font-size:13px;">Belum ada hasil analisis AI. Simpan data terlebih dahulu lalu jalankan <strong>Proses AI</strong>.</div>';
                                }

                                let html = '<div style="display:flex;flex-direction:column;gap:14px;">';

                                const skorMatch = text.match(/Skor\s*Kecocokan\s*ATS\s*:\s*(\d+)\s*%/i);
                                if (skorMatch) {
                                    const score = Math.max(0, Math.min(100, parseInt(skorMatch[1], 10)));
                                    let theme = {
                                        bg: '#fff1f2',
                                        border: '#fecdd3',
                                        accent: '#e11d48',
                                        track: '#ffe4e6',
                                        badgeBg: '#f43f5e',
                                        label: 'Perlu Banyak Perbaikan'
                                    };
                                    if (score >= 75) {
                                        theme = {
                                            bg: '#ecfdf5',
                                            border: '#a7f3d0',
                                            accent: '#059669',
                                            track: '#d1fae5',
                                            badgeBg: '#10b981',
                                            label: 'Sangat Direkomendasikan'
                                        };
                                    } else if (score >= 50) {
                                        theme = {
                                            bg: '#fffbeb',
                                            border: '#fde68a',
                                            accent: '#d97706',
                                            track: '#fef3c7',
                                            badgeBg: '#f59e0b',
                                            label: 'Cukup Sesuai'
                                        };
                                    }

                                    html +=
                                        '<div style="padding:16px 18px;border-radius:12px;background:' + theme.bg + ';border:1px solid ' + theme.border + ';">' +
                                            '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">' +
                                                '<div>' +
                                                    '<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;color:' + theme.accent + ';text-transform:uppercase;">Skor Kecocokan ATS</div>' +
                                                    '<div style="font-size:30px;font-weight:800;line-height:1.15;color:#0f172a;margin-top:2px;">' + score + '%</div>' +
                                                '</div>' +
                                                '<span style="padding:5px 12px;border-radius:999px;background:' + theme.badgeBg + ';color:#ffffff;font-size:12px;font-weight:700;">' +
                                                    theme.label +
                                                '</span>' +
                                            '</div>' +
                                            '<div style="width:100%;height:9px;border-radius:999px;background:' + theme.track + ';overflow:hidden;">' +
                                                '<div style="width:' + score + '%;height:100%;border-radius:999px;background:' + theme.badgeBg + ';transition:width 0.4s ease;"></div>' +
                                            '</div>' +
                                        '</div>';
                                }

                                const katMatch = text.match(/Kategori\s*:\s*([A-Z_]+)/i);
                                if (katMatch) {
                                    const kat = katMatch[1].toUpperCase();
                                    let katStyle = { bg: '#fff1f2', border: '#fecdd3', badge: '#f43f5e', title: 'Terindikasi Penipuan (SCAM)' };
                                    if (kat === 'ASLI') {
                                        katStyle = { bg: '#ecfdf5', border: '#a7f3d0', badge: '#10b981', title: 'Pesan HRD Terverifikasi ASLI' };
                                    } else if (kat === 'PENOLAKAN') {
                                        katStyle = { bg: '#fffbeb', border: '#fde68a', badge: '#f59e0b', title: 'Email Penolakan Lamaran' };
                                    }

                                    html +=
                                        '<div style="padding:14px 16px;border-radius:12px;background:' + katStyle.bg + ';border:1px solid ' + katStyle.border + ';display:flex;align-items:center;justify-content:space-between;gap:12px;">' +
                                            '<div style="font-size:14px;font-weight:700;color:#0f172a;">' + katStyle.title + '</div>' +
                                            '<span style="padding:4px 12px;border-radius:999px;background:' + katStyle.badge + ';color:#ffffff;font-size:12px;font-weight:700;">' + kat + '</span>' +
                                        '</div>';
                                }

                                const ringkasanMatch = text.match(/(?:Ringkasan|Alasan)\s*:\s*([\s\S]*?)(?=\n\s*Saran\s*Perbaikan\s*:|$)/i);
                                if (ringkasanMatch && ringkasanMatch[1].trim()) {
                                    const labelTitle = /^Alasan/i.test(ringkasanMatch[0]) ? 'Alasan Klasifikasi' : 'Ringkasan Evaluasi AI';
                                    html +=
                                        '<div style="padding:14px 16px;border-radius:10px;background:#eef2ff;border:1px solid #c7d2fe;border-left:4px solid #4f46e5;">' +
                                            '<div style="font-size:11px;font-weight:700;letter-spacing:0.05em;color:#4338ca;text-transform:uppercase;margin-bottom:4px;">' + labelTitle + '</div>' +
                                            '<div style="font-size:13.5px;line-height:1.6;color:#1e293b;">' + escapeHtml(ringkasanMatch[1].trim()) + '</div>' +
                                        '</div>';
                                }

                                const saranMatch = text.match(/Saran\s*Perbaikan\s*:\s*([\s\S]*)$/i);
                                if (saranMatch && saranMatch[1].trim()) {
                                    const items = saranMatch[1]
                                        .split(/\n+/)
                                        .map(function (line) { return line.replace(/^\s*[-*•\d.)]+\s*/, '').trim(); })
                                        .filter(Boolean);

                                    if (items.length > 0) {
                                        html += '<div>';
                                        html += '<div style="font-size:11.5px;font-weight:700;letter-spacing:0.05em;color:#334155;text-transform:uppercase;margin-bottom:8px;">Saran Perbaikan Konkret</div>';
                                        html += '<div style="display:flex;flex-direction:column;gap:8px;">';
                                        items.forEach(function (item, idx) {
                                            html +=
                                                '<div style="display:flex;align-items:flex-start;gap:11px;padding:12px 14px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;">' +
                                                    '<span style="flex-shrink:0;width:24px;height:24px;border-radius:999px;background:linear-gradient(135deg,#4f46e5,#0ea5e9);color:#ffffff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;margin-top:1px;">' +
                                                        (idx + 1) +
                                                    '</span>' +
                                                    '<div style="font-size:13.5px;line-height:1.55;color:#1e293b;">' + escapeHtml(item) + '</div>' +
                                                '</div>';
                                        });
                                        html += '</div></div>';
                                    }
                                }

                                if (!skorMatch && !katMatch && !ringkasanMatch && !saranMatch) {
                                    html +=
                                        '<div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;font-size:13.5px;line-height:1.6;color:#1e293b;white-space:pre-line;">' +
                                            escapeHtml(text) +
                                        '</div>';
                                }

                                html += '</div>';
                                return html;
                            }

                            function styleEthicsNotice() {
                                const mainRoot = document.querySelector('.fi-main');
                                if (!mainRoot || mainRoot.querySelector('.pm-ethics-card')) {
                                    return;
                                }

                                const walker = document.createTreeWalker(
                                    mainRoot,
                                    NodeFilter.SHOW_TEXT,
                                    {
                                        acceptNode: function (node) {
                                            const parent = node.parentElement;
                                            if (!parent) return NodeFilter.FILTER_REJECT;
                                            if (parent.closest('script, style, noscript, textarea, input, .pm-ethics-card')) {
                                                return NodeFilter.FILTER_REJECT;
                                            }
                                            return NodeFilter.FILTER_ACCEPT;
                                        }
                                    }
                                );

                                let node = null;
                                let titleNode = null;
                                let bodyNode = null;

                                while ((node = walker.nextNode())) {
                                    const val = node.nodeValue || '';
                                    if (!titleNode && val.indexOf('Catatan Etika & Privasi') !== -1) {
                                        titleNode = node;
                                    }
                                    if (!bodyNode && (val.indexOf('Hasil skor CV') !== -1 || val.indexOf('rekomendasi awal berbantuan AI') !== -1)) {
                                        bodyNode = node;
                                    }
                                    if (titleNode && bodyNode) break;
                                }

                                if (!titleNode) return;

                                let titleEl = titleNode.parentElement;
                                if (!titleEl || titleEl.closest('script, style, .pm-ethics-card')) return;

                                if (
                                    titleEl.parentElement &&
                                    ['STRONG', 'B', 'SPAN'].indexOf(titleEl.tagName) !== -1 &&
                                    (titleEl.parentElement.textContent || '').trim().indexOf('Catatan Etika & Privasi') === 0
                                ) {
                                    titleEl = titleEl.parentElement;
                                }

                                let bodyEl = bodyNode ? bodyNode.parentElement : null;
                                if (
                                    bodyEl &&
                                    bodyEl.parentElement &&
                                    ['STRONG', 'B', 'SPAN'].indexOf(bodyEl.tagName) !== -1 &&
                                    bodyEl.parentElement !== titleEl
                                ) {
                                    bodyEl = bodyEl.parentElement;
                                }

                                const titleText = 'Catatan Etika & Privasi (Human-in-the-Loop)';
                                let bodyText = 'Hasil skor CV dan deteksi email adalah rekomendasi awal berbantuan AI. Gunakan data sintetis/anonim untuk uji coba dan tetap verifikasi langsung ke pihak perusahaan/HRD resmi.';

                                if (bodyNode && (bodyNode.nodeValue || '').trim()) {
                                    const extracted = (bodyNode.nodeValue || '')
                                        .replace(/^Catatan Etika & Privasi\s*\(Human-in-the-Loop\)\s*/i, '')
                                        .trim();
                                    if (extracted) {
                                        bodyText = extracted;
                                    }
                                }

                                if (bodyEl && bodyEl !== titleEl) {
                                    if (bodyEl.contains(titleEl)) {
                                        if (bodyNode) bodyNode.nodeValue = '';
                                    } else {
                                        bodyEl.style.display = 'none';
                                        bodyEl.setAttribute('wire:ignore', '');
                                    }
                                }

                                const headerLeft = titleEl.closest('.fi-header > div');
                                if (headerLeft) {
                                    headerLeft.style.flex = '1 1 0%';
                                    headerLeft.style.minWidth = '0';
                                }

                                titleEl.classList.add('pm-ethics-card');
                                titleEl.setAttribute('wire:ignore', '');
                                titleEl.style.cssText =
                                    'width:100% !important;max-width:100% !important;box-sizing:border-box !important;' +
                                    'margin-top:0.9rem !important;margin-bottom:0.25rem !important;padding:1rem 1.25rem !important;' +
                                    'border-radius:0.95rem !important;background:linear-gradient(90deg,#fffbeb 0%,#eef2ff 100%) !important;' +
                                    'border:1px solid #fde68a !important;border-left:4px solid #f59e0b !important;' +
                                    'box-shadow:0 8px 20px -6px rgba(245,158,11,0.16) !important;display:block !important;';

                                titleEl.innerHTML =
                                    '<div style="display:flex;align-items:flex-start;gap:12px;">' +
                                        '<span style="width:30px;height:30px;border-radius:8px;background:#fef3c7;border:1px solid #fde68a;color:#d97706;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:1px;">' +
                                            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' +
                                                '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>' +
                                            '</svg>' +
                                        '</span>' +
                                        '<div style="flex:1;min-width:0;">' +
                                            '<div style="font-size:13.5px;font-weight:700;color:#92400e;margin-bottom:4px;">' + escapeHtml(titleText) + '</div>' +
                                            '<div style="font-size:13px;line-height:1.6;color:#334155;">' + escapeHtml(bodyText) + '</div>' +
                                        '</div>' +
                                    '</div>';
                            }

                            function enhancePanels() {
                                if (observer) observer.disconnect();

                                try {
                                    styleEthicsNotice();

                                    const headings = document.querySelectorAll('.fi-section-header-heading');
                                    headings.forEach(function (heading) {
                                        if (!heading.textContent || heading.textContent.indexOf('Hasil Ekstraksi & Analisis AI') === -1) {
                                            return;
                                        }

                                        const section = heading.closest('.fi-section');
                                        if (!section) return;

                                        section.classList.add('pm-ai-section');

                                        const fieldWrappers = section.querySelectorAll('.fi-fo-field-wrp');
                                        fieldWrappers.forEach(function (wrp) {
                                            const labelEl = wrp.querySelector('label');
                                            const textarea = wrp.querySelector('textarea');
                                            if (!labelEl || !textarea) return;

                                            const labelText = labelEl.textContent || '';
                                            const currentVal = textarea.value || '';

                                            if (wrp.dataset.pmRendered === currentVal) {
                                                return;
                                            }
                                            wrp.dataset.pmRendered = currentVal;

                                            const inputWrp = wrp.querySelector('.fi-input-wrp');
                                            if (inputWrp) {
                                                inputWrp.style.display = 'none';
                                            }

                                            let previewBox = wrp.querySelector('.pm-custom-ai-box');
                                            if (!previewBox) {
                                                previewBox = document.createElement('div');
                                                previewBox.className = 'pm-custom-ai-box';
                                                previewBox.setAttribute('wire:ignore', '');
                                                previewBox.style.marginTop = '6px';
                                                wrp.appendChild(previewBox);
                                            }

                                            if (labelText.indexOf('JSON') !== -1) {
                                                if (!currentVal.trim()) {
                                                    previewBox.innerHTML = '<div style="padding:14px 16px;border-radius:10px;background:#f8fafc;border:1px dashed #cbd5e1;color:#64748b;font-size:13px;">Data JSON belum tersedia.</div>';
                                                    return;
                                                }

                                                const coloredCode = formatColoredJson(currentVal);
                                                previewBox.innerHTML =
                                                    '<div style="border-radius:12px;overflow:hidden;border:1px solid #1e293b;background:#0f172a;box-shadow:0 4px 14px rgba(15,23,42,0.12);">' +
                                                        '<div style="display:flex;align-items:center;justify-content:space-between;padding:8px 14px;background:#1e293b;border-bottom:1px solid #334155;">' +
                                                            '<div style="display:flex;align-items:center;gap:6px;">' +
                                                                '<span style="width:10px;height:10px;border-radius:999px;background:#f43f5e;display:inline-block;"></span>' +
                                                                '<span style="width:10px;height:10px;border-radius:999px;background:#f59e0b;display:inline-block;"></span>' +
                                                                '<span style="width:10px;height:10px;border-radius:999px;background:#10b981;display:inline-block;"></span>' +
                                                                '<span style="margin-left:8px;font-size:11.5px;font-weight:600;color:#94a3b8;font-family:monospace;">extracted_cv.json</span>' +
                                                            '</div>' +
                                                            '<button type="button" class="pm-copy-json-btn" style="padding:3px 10px;border-radius:6px;background:rgba(99,102,241,0.2);border:1px solid rgba(99,102,241,0.45);color:#c7d2fe;font-size:11px;font-weight:600;cursor:pointer;">' +
                                                                'Salin JSON' +
                                                            '</button>' +
                                                        '</div>' +
                                                        '<pre class="pm-json-scroll" style="margin:0;padding:14px 16px;max-height:320px;overflow:auto;font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-size:12.5px;line-height:1.6;color:#e2e8f0;">' +
                                                            coloredCode +
                                                        '</pre>' +
                                                    '</div>';

                                                const copyBtn = previewBox.querySelector('.pm-copy-json-btn');
                                                if (copyBtn) {
                                                    copyBtn.addEventListener('click', function () {
                                                        navigator.clipboard.writeText(currentVal).then(function () {
                                                            copyBtn.textContent = 'Tersalin!';
                                                            copyBtn.style.background = 'rgba(16,185,129,0.25)';
                                                            copyBtn.style.color = '#6ee7b7';
                                                            setTimeout(function () {
                                                                copyBtn.textContent = 'Salin JSON';
                                                                copyBtn.style.background = 'rgba(99,102,241,0.2)';
                                                                copyBtn.style.color = '#c7d2fe';
                                                            }, 1600);
                                                        });
                                                    });
                                                }
                                            } else {
                                                previewBox.innerHTML = buildAnalysisHtml(currentVal);
                                            }
                                        });
                                    });
                                } finally {
                                    if (observer && document.body) {
                                        observer.observe(document.body, { childList: true, subtree: true });
                                    }
                                }
                            }

                            document.addEventListener('DOMContentLoaded', enhancePanels);
                            document.addEventListener('livewire:navigated', enhancePanels);
                            observer = new MutationObserver(enhancePanels);
                            if (document.body) {
                                observer.observe(document.body, { childList: true, subtree: true });
                            }
                        })();
                    </script>
                HTML)
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}