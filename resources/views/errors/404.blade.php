<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locales::direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="google" content="notranslate">
    <meta name="theme-color" content="#0b1522">
    <title>{{ __('ui.not_found.title') }} | {{ config('app.name', 'Technofog') }}</title>
    <link rel="icon" type="image/png" href="/images/technofog-logo2.png">
    <link rel="shortcut icon" type="image/png" href="/images/technofog-logo2.png">
    <style>
        :root {
            color-scheme: dark;
            --nf-bg: #0b1522;
            --nf-bg-2: #0f1d30;
            --nf-card: rgba(17, 29, 46, 0.82);
            --nf-text: #f1f5f9;
            --nf-muted: #94a3b8;
            --nf-border: rgba(148, 163, 184, 0.16);
            --nf-accent: #22b8f0;
            --nf-accent-2: #3b82f6;
            --nf-accent-hover: #4cc9f7;
            --nf-glow: rgba(34, 184, 240, 0.18);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            height: 100%;
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            height: 100vh;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(60rem 36rem at 12% -10%, var(--nf-glow), transparent 60%),
                radial-gradient(50rem 32rem at 100% 110%, rgba(59, 130, 246, 0.16), transparent 60%),
                linear-gradient(180deg, var(--nf-bg-2), var(--nf-bg));
            color: var(--nf-text);
            font-family: Figtree, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        body::before {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.05) 1px, transparent 1px);
            background-size: 44px 44px;
            -webkit-mask-image: radial-gradient(ellipse at center, #000 30%, transparent 75%);
                    mask-image: radial-gradient(ellipse at center, #000 30%, transparent 75%);
        }

        .nf-header,
        .nf-main,
        .nf-footer {
            position: relative;
            z-index: 1;
        }

        .nf-header {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            padding: max(clamp(10px, 2.5vh, 20px), env(safe-area-inset-top)) clamp(20px, 5vw, 56px) clamp(6px, 1.5vh, 16px);
        }

        .nf-logo {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }

        .nf-logo img {
            display: block;
            width: auto;
            height: clamp(28px, 5vh, 44px);
            max-width: 200px;
            object-fit: contain;
        }

        .nf-main {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(8px, 2vh, 24px) clamp(16px, 4vw, 48px);
        }

        .nf-card {
            width: 100%;
            max-width: 640px;
            max-height: 100%;
            overflow-y: auto;
            padding: clamp(18px, 4vh, 44px) clamp(20px, 5vw, 44px);
            border: 1px solid var(--nf-border);
            border-radius: 26px;
            background: var(--nf-card);
            -webkit-backdrop-filter: blur(14px);
                    backdrop-filter: blur(14px);
            box-shadow:
                0 30px 80px rgba(0, 0, 0, 0.45),
                inset 0 1px 0 rgba(255, 255, 255, 0.05);
            text-align: center;
            scrollbar-width: none;
        }

        .nf-card::-webkit-scrollbar {
            display: none;
        }

        .nf-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 14px;
            border: 1px solid rgba(34, 184, 240, 0.35);
            border-radius: 999px;
            background: rgba(34, 184, 240, 0.08);
            color: var(--nf-accent);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .nf-badge::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--nf-accent);
            box-shadow: 0 0 10px var(--nf-accent);
        }

        .nf-code {
            margin: clamp(6px, 2vh, 16px) 0 0;
            font-size: clamp(64px, 17vh, 140px);
            line-height: 1;
            font-weight: 900;
            letter-spacing: -0.06em;
            background: linear-gradient(135deg, var(--nf-accent) 0%, var(--nf-accent-2) 100%);
            -webkit-background-clip: text;
                    background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            filter: drop-shadow(0 8px 30px rgba(34, 184, 240, 0.25));
        }

        .nf-heading {
            margin: clamp(4px, 1.5vh, 14px) 0 clamp(6px, 1.2vh, 10px);
            font-size: clamp(20px, 4.2vh, 32px);
            line-height: 1.2;
            font-weight: 800;
        }

        .nf-message {
            margin: 0 auto;
            max-width: 480px;
            color: var(--nf-muted);
            font-size: clamp(13px, 2vh, 16px);
            line-height: 1.6;
        }

        .nf-hint {
            margin: clamp(4px, 1vh, 10px) auto 0;
            max-width: 480px;
            color: var(--nf-muted);
            font-size: clamp(12px, 1.7vh, 13px);
            line-height: 1.5;
            opacity: 0.85;
        }

        .nf-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: clamp(14px, 3.5vh, 30px);
        }

        .nf-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: clamp(40px, 5.5vh, 46px);
            padding: 0 22px;
            border: 1px solid transparent;
            border-radius: 12px;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.2s ease, border-color 0.2s ease, color 0.2s ease,
                        transform 0.2s ease, box-shadow 0.2s ease;
        }

        .nf-btn:hover {
            transform: translateY(-2px);
        }

        .nf-btn:focus-visible {
            outline: 2px solid var(--nf-accent);
            outline-offset: 3px;
        }

        .nf-btn-primary {
            background: linear-gradient(135deg, var(--nf-accent), var(--nf-accent-2));
            color: #04111f;
            box-shadow: 0 10px 28px rgba(34, 184, 240, 0.3);
        }

        .nf-btn-primary:hover {
            background: linear-gradient(135deg, var(--nf-accent-hover), #5b9bff);
            box-shadow: 0 14px 34px rgba(34, 184, 240, 0.42);
        }

        .nf-btn-secondary {
            border-color: var(--nf-border);
            background: rgba(148, 163, 184, 0.06);
            color: var(--nf-text);
        }

        .nf-btn-secondary:hover {
            border-color: var(--nf-accent);
            color: var(--nf-accent);
            background: rgba(34, 184, 240, 0.08);
        }

        .nf-btn svg {
            width: 16px;
            height: 16px;
            flex: 0 0 auto;
        }

        [dir="rtl"] .nf-btn-secondary svg {
            transform: scaleX(-1);
        }

        .nf-footer {
            flex: 0 0 auto;
            padding: clamp(6px, 1.5vh, 14px) clamp(20px, 5vw, 56px) max(clamp(8px, 2vh, 18px), env(safe-area-inset-bottom));
            text-align: center;
            color: var(--nf-muted);
            font-size: 12px;
            letter-spacing: 0.04em;
        }

        @media (max-width: 480px) {
            .nf-card {
                border-radius: 22px;
            }

            .nf-actions {
                flex-direction: column;
                gap: 10px;
            }

            .nf-btn {
                width: 100%;
            }
        }

        /* very short screens (phones in landscape) */
        @media (max-height: 480px) {
            .nf-badge,
            .nf-hint,
            .nf-footer {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .nf-btn {
                transition: none;
            }

            .nf-btn:hover {
                transform: none;
            }
        }
    </style>
</head>
<body>
    <header class="nf-header">
        <a href="{{ url('/') }}" class="nf-logo" aria-label="{{ config('app.name', 'Technofog') }}">
            <img src="/images/technofog.png" alt="{{ config('app.name', 'Technofog') }}">
        </a>
    </header>

    <main class="nf-main">
        <section class="nf-card">
            <span class="nf-badge">{{ __('ui.not_found.title') }}</span>

            <p class="nf-code">404</p>
            <h1 class="nf-heading">{{ __('ui.not_found.heading') }}</h1>
            <p class="nf-message">{{ __('ui.not_found.message') }}</p>
            <p class="nf-hint">{{ __('ui.not_found.hint') }}</p>

            <div class="nf-actions">
                <a href="{{ url('/') }}" class="nf-btn nf-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75" />
                    </svg>
                    {{ __('ui.not_found.home') }}
                </a>

                <button type="button" class="nf-btn nf-btn-secondary" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ url('/') }}'; }">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                    {{ __('ui.not_found.back') }}
                </button>
            </div>
        </section>
    </main>

    <footer class="nf-footer">
        &copy; {{ date('Y') }} {{ config('app.name', 'Technofog') }}
    </footer>
</body>
</html>