<x-filament-panels::page.simple>
    {{-- Load Google Font Plus Jakarta Sans / Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        .fi-simple-layout,
        .fi-simple-layout * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
        }

        /* Reset wrapper bawaan Filament jadi full screen */
        .fi-simple-layout {
            background: #ffffff !important;
            min-height: 100vh !important;
            padding: 0 !important;
            margin: 0 !important;
            display: block !important;
        }
        .fi-simple-main-ctn {
            max-width: none !important;
            width: 100% !important;
            min-height: 100vh !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .fi-simple-main {
            max-width: none !important;
            width: 100% !important;
            min-height: 100vh !important;
            background: transparent !important;
            box-shadow: none !important;
            padding: 0 !important;
            border: none !important;
            margin: 0 !important;
            --tw-ring-shadow: 0 0 #0000 !important;
        }
        .fi-simple-header {
            display: none !important;
        }

        /* Layout Full Desktop 2 Kolom */
        .hmi-full-page {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
            width: 100%;
            background: #ffffff;
        }

        /* Panel Kiri: Mesh Gradient Hijau HMI */
        .hmi-left-wrap {
            padding: 16px;
            display: flex;
        }
        .hmi-gradient-panel {
            position: relative;
            width: 100%;
            border-radius: 28px;
            padding: 2.75rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            color: #ffffff;
            background-color: #064e3b;
            background-image:
                radial-gradient(at 15% 15%, #6ee7b7 0px, transparent 55%),
                radial-gradient(at 85% 20%, #34d399 0px, transparent 50%),
                radial-gradient(at 80% 85%, #a7f3d0 0px, transparent 55%),
                radial-gradient(at 20% 80%, #065f46 0px, transparent 55%),
                radial-gradient(at 50% 50%, #059669 0px, transparent 60%);
        }
        .hmi-logo-badge {
            width: 48px;
            height: 48px;
            border-radius: 9999px;
            background: #ffffff;
            padding: 3px;
            object-fit: contain;
            box-shadow: 0 4px 14px rgba(6, 78, 59, 0.18);
        }
        .hmi-gradient-text {
            max-width: 460px;
        }
        .hmi-gradient-text span {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.92);
            margin-bottom: 10px;
        }
        .hmi-gradient-text h2 {
            font-size: 36px;
            font-weight: 700;
            line-height: 1.25;
            margin: 0;
            color: #ffffff;
            letter-spacing: -0.025em;
        }

        /* Panel Kanan: Form Rata Tengah Minimalis (seperti referensi) */
        .hmi-form-panel {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem 4rem;
            min-height: 100vh;
            box-sizing: border-box;
        }
        .hmi-form-inner {
            width: 100%;
            max-width: 420px;
        }
        .hmi-form-header {
            text-align: center;
            margin-bottom: 2.75rem;
        }
        .hmi-brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 700;
            color: #064e3b;
        }
        .hmi-brand-pill img {
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            object-fit: contain;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            padding: 1px;
        }
        .hmi-form-header h1 {
            font-size: 34px;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 8px 0;
            letter-spacing: -0.03em;
        }
        .hmi-form-header p {
            font-size: 13.5px;
            color: #94a3b8;
            margin: 0;
        }

        /* Style Input GARIS BAWAH (Underline) seperti referensi */
        .hmi-form-inner .fi-fo-field-wrp-label span,
        .hmi-form-inner label {
            font-size: 12.5px !important;
            font-weight: 500 !important;
            color: #64748b !important;
        }
        .hmi-form-inner .fi-input-wrp {
            border-radius: 0 !important;
            background-color: transparent !important;
            border: none !important;
            border-bottom: 1.5px solid #cbd5e1 !important;
            box-shadow: none !important;
            padding-inline: 0 !important;
            min-height: 44px !important;
            transition: border-color 0.2s ease !important;
        }
        .hmi-form-inner .fi-input-wrp input {
            padding-inline: 0 !important;
            font-size: 15px !important;
            font-weight: 500 !important;
            color: #0f172a !important;
            background: transparent !important;
        }
        .hmi-form-inner .fi-input-wrp:focus-within {
            border-bottom: 2px solid #064e3b !important;
            box-shadow: none !important;
        }

        /* Tombol Login KAPSUL PENUH (Pill-shaped) */
        .hmi-form-inner .fi-btn {
            border-radius: 9999px !important;
            background-color: #064e3b !important;
            color: #ffffff !important;
            padding-block: 0.9rem !important;
            font-weight: 600 !important;
            font-size: 15px !important;
            margin-top: 0.75rem !important;
            box-shadow: 0 10px 24px -6px rgba(6, 78, 59, 0.35) !important;
            transition: background-color 0.15s ease, transform 0.15s ease !important;
        }
        .hmi-form-inner .fi-btn span {
            color: #ffffff !important;
        }
        .hmi-form-inner .fi-btn:hover {
            background-color: #047857 !important;
            transform: translateY(-1px);
        }

        /* Tombol sekunder (Kembali ke Beranda) berbentuk kapsul outline seperti tombol Google di referensi */
        .hmi-back-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            margin-top: 12px;
            padding: 0.8rem 1.25rem;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }
        .hmi-back-btn:hover {
            background: #ecfdf5;
            border-color: #a7f3d0;
            color: #064e3b;
        }

        .hmi-left-wrap { padding: 0; }
.hmi-gradient-panel { border-radius: 0; padding-right: 150px; }
.hmi-wave {
    position: absolute;
    top: 0;
    right: -1px;
    width: 160px;
    height: 100%;
    pointer-events: none;
    filter: drop-shadow(-6px 0 10px rgba(0, 0, 0, 0.2));
}

        /* Responsif untuk layar HP */
        @media (max-width: 900px) {
            .hmi-full-page {
                grid-template-columns: 1fr;
            }
            .hmi-left-wrap {
                display: none;
            }
            .hmi-form-panel {
                padding: 2rem 1.5rem;
            }
        }

        .hmi-gradient-panel::after {
    content: "";
    position: absolute;
    top: 0;
    right: -1px;
    width: 160px;
    height: 100%;
    pointer-events: none;
    background: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' preserveAspectRatio='none'><path d='M50 0 C5 15 5 32 50 50 C95 68 95 85 50 100 H100 V0 Z' fill='white'/></svg>") no-repeat;
    background-size: 100% 100%;
}

.hmi-gradient-text {
    margin-bottom: 50px;
}
    </style>

    <div class="hmi-full-page">
        {{-- Kolom Kiri: Panel Mesh Gradient Hijau HMI --}}
        <div class="hmi-left-wrap">
            <div class="hmi-gradient-panel">
                <img src="{{ asset('images/logo-hmi.jpeg') }}"
                     alt="Logo HMI Cabang Lamongan"
                     class="hmi-logo-badge">

                <div class="hmi-gradient-text">
                    <span>Panel Admin HMI Cabang Lamongan</span>
                    <h2>Kelola program kerja, berita, dan data kaderisasi dalam satu tempat</h2>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Form Login Minimalis --}}
        <div class="hmi-form-panel">
            <div class="hmi-form-inner">
                <div class="hmi-form-header">
                    <div class="hmi-brand-pill">
                    </div>
                    <h1>Selamat Datang!</h1>
                    <p>Silakan masukkan email dan kata sandi Anda</p>
                </div>

                {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

                {{ $this->content }}

                {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}

                <a href="{{ url('/') }}" class="hmi-back-btn">
                    ← Kembali ke Beranda Website
                </a>
            </div>
        </div>
    </div>
</x-filament-panels::page.simple>