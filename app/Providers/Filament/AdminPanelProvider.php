<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureUserIsActive;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Filament\Pages\Auth\Login;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('HMI Cabang Lamongan')
            ->font('Plus Jakarta Sans')
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->login(Login::class)
            ->colors([
                'primary' => Color::hex('#047857'), // Hijau utama HMI
                'gray' => Color::Slate,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => new HtmlString(<<<'HTML'
                <style>
                    html {
                        scroll-behavior: smooth;
                    }

                    /* Sidebar Hijau Tua (hmi-dark) */
                    .fi-sidebar,
                    .fi-sidebar-header {
                        background-color: #064e3b !important;
                        border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
                        transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                                    transform 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
                    }

                    /* Teks Brand di Sidebar */
                    .fi-sidebar-header .fi-logo,
                    .fi-sidebar-header a,
                    .fi-sidebar-header span {
                        color: #ffffff !important;
                    }

                    /* Tombol Collapse Sidebar */
                    .fi-sidebar-collapse-btn,
                    .fi-sidebar-open-collapse-sidebar-btn,
                    .fi-sidebar-close-collapse-sidebar-btn {
                        color: rgba(255, 255, 255, 0.75) !important;
                        transition: all 0.2s ease !important;
                    }
                    .fi-sidebar-collapse-btn:hover,
                    .fi-sidebar-open-collapse-sidebar-btn:hover,
                    .fi-sidebar-close-collapse-sidebar-btn:hover {
                        color: #ffffff !important;
                        background-color: rgba(255, 255, 255, 0.12) !important;
                    }

                    /* Scrollbar Sidebar Halus & Tipis */
                    .fi-sidebar-nav {
                        scroll-behavior: smooth;
                        scrollbar-width: thin;
                        scrollbar-color: rgba(255, 255, 255, 0.25) transparent;
                    }
                    .fi-sidebar-nav::-webkit-scrollbar {
                        width: 5px;
                    }
                    .fi-sidebar-nav::-webkit-scrollbar-thumb {
                        background-color: rgba(255, 255, 255, 0.25);
                        border-radius: 9999px;
                    }
                    .fi-sidebar-nav::-webkit-scrollbar-thumb:hover {
                        background-color: rgba(255, 255, 255, 0.45);
                    }

                    /* Judul Grup Menu */
                    .fi-sidebar-group-label,
                    .fi-sidebar-group-button,
                    .fi-sidebar-group-button span {
                        color: #6ee7b7 !important;
                        font-weight: 700 !important;
                        letter-spacing: 0.03em !important;
                    }
                    .fi-sidebar-group-collapse-button {
                        color: #a7f3d0 !important;
                    }

                    /* Item Menu Biasa */
                    .fi-sidebar-item-btn,
                    .fi-sidebar-item-button {
                        border-radius: 0.75rem !important;
                        background-color: transparent !important;
                        transition: transform 0.18s ease,
                                    background-color 0.2s ease,
                                    color 0.2s ease,
                                    box-shadow 0.2s ease !important;
                    }
                    .fi-sidebar-item-label {
                        color: rgba(255, 255, 255, 0.90) !important;
                        font-weight: 500 !important;
                        transition: color 0.2s ease !important;
                    }
                    .fi-sidebar-item-icon {
                        color: rgba(167, 243, 208, 0.85) !important;
                        transition: transform 0.2s ease, color 0.2s ease !important;
                    }

                    /* Saat Hover Menu: Latar hijau lembut transparan (BUKAN putih) */
                    .fi-sidebar-item-btn:hover,
                    .fi-sidebar-item-button:hover,
                    .fi-sidebar-item:not(.fi-active) > a:hover {
                        background-color: rgba(255, 255, 255, 0.15) !important;
                        transform: translateX(4px) !important;
                    }
                    .fi-sidebar-item-btn:hover .fi-sidebar-item-label,
                    .fi-sidebar-item-button:hover .fi-sidebar-item-label,
                    .fi-sidebar-item-btn:hover .fi-sidebar-item-icon,
                    .fi-sidebar-item-button:hover .fi-sidebar-item-icon {
                        color: #ffffff !important;
                    }
                    .fi-sidebar-item-btn:hover .fi-sidebar-item-icon,
                    .fi-sidebar-item-button:hover .fi-sidebar-item-icon {
                        transform: scale(1.08) !important;
                    }

                    /* Saat Diklik */
                    .fi-sidebar-item-btn:active,
                    .fi-sidebar-item-button:active {
                        transform: translateX(2px) scale(0.97) !important;
                    }

                    /* Menu yang Sedang Aktif: Kapsul Putih + Teks & Ikon Hijau Tua */
                    .fi-sidebar-item.fi-active > a,
                    .fi-sidebar-item-active > a,
                    .fi-sidebar-item.fi-active .fi-sidebar-item-btn,
                    .fi-sidebar-item-active .fi-sidebar-item-button {
                        background-color: #ffffff !important;
                        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.16) !important;
                        transform: translateX(2px) !important;
                    }
                    .fi-sidebar-item.fi-active .fi-sidebar-item-label,
                    .fi-sidebar-item-active .fi-sidebar-item-label,
                    .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
                    .fi-sidebar-item-active .fi-sidebar-item-icon {
                        color: #064e3b !important;
                        font-weight: 700 !important;
                    }
                </style>
                HTML)
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                EnsureUserIsActive::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}