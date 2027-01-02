@php
    $locale = 'en';
    try {
        $locale = strtolower((string) app()->getLocale());
    } catch (\Throwable) {
        $locale = 'en';
    }
    $isDe = str_starts_with($locale, 'de');
    $statusCode = (string) ($code ?? '500');
    $accent = $accent ?? '#10b981';
    $accentSoft = $accentSoft ?? 'rgba(16, 185, 129, 0.16)';
    $accentGlow = $accentGlow ?? 'rgba(16, 185, 129, 0.35)';
    $reqPath = '/';
    try {
        $reqPath = '/' . ltrim((string) request()->path(), '/');
    } catch (\Throwable) {
        $reqPath = '/';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $isDe ? 'de' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="/images/rivocp-logo.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>{{ $statusCode }} — {{ $title ?? 'Error' }} | RivoCP</title>
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('filament:theme:mode') || localStorage.getItem('theme') || 'system';
                const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (saved === 'system' && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (_) {}
        })();
    </script>
    <style>
        :root {
            --bg: #f8fafc;
            --bg-grid: rgba(15, 23, 42, 0.045);
            --card: rgba(255, 255, 255, 0.84);
            --card-border: rgba(15, 23, 42, 0.09);
            --fg: #09090b;
            --fg-muted: #52525b;
            --chip-bg: rgba(15, 23, 42, 0.05);
            --chip-border: rgba(15, 23, 42, 0.08);
            --btn-primary-bg: #18181b;
            --btn-primary-fg: #fafafa;
            --btn-secondary-bg: rgba(255, 255, 255, 0.9);
            --btn-secondary-fg: #18181b;
            --btn-secondary-border: rgba(15, 23, 42, 0.14);
            --shadow: 0 24px 64px -20px rgba(15, 23, 42, 0.18);
            --accent: {{ $accent }};
            --accent-soft: {{ $accentSoft }};
            --accent-glow: {{ $accentGlow }};
        }

        html.dark {
            --bg: #09090b;
            --bg-grid: rgba(255, 255, 255, 0.045);
            --card: rgba(17, 17, 20, 0.82);
            --card-border: rgba(255, 255, 255, 0.10);
            --fg: #fafafa;
            --fg-muted: #a1a1aa;
            --chip-bg: rgba(255, 255, 255, 0.06);
            --chip-border: rgba(255, 255, 255, 0.10);
            --btn-primary-bg: #fafafa;
            --btn-primary-fg: #09090b;
            --btn-secondary-bg: rgba(24, 24, 27, 0.9);
            --btn-secondary-fg: #fafafa;
            --btn-secondary-border: rgba(255, 255, 255, 0.14);
            --shadow: 0 30px 80px -20px rgba(0, 0, 0, 0.72);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--fg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            overflow: hidden;
            position: relative;
            -webkit-font-smoothing: antialiased;
        }

        .rivo-grid-bg {
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(to right, var(--bg-grid) 1px, transparent 1px),
                linear-gradient(to bottom, var(--bg-grid) 1px, transparent 1px);
            background-size: 40px 40px;
            mask-image: radial-gradient(circle at center, black 35%, transparent 82%);
            -webkit-mask-image: radial-gradient(circle at center, black 35%, transparent 82%);
            pointer-events: none;
        }

        .rivo-orb {
            position: fixed;
            border-radius: 9999px;
            filter: blur(72px);
            pointer-events: none;
            opacity: 0.55;
            animation: floatOrb 12s ease-in-out infinite alternate;
        }

        .rivo-orb-1 {
            width: 340px;
            height: 340px;
            background: var(--accent-glow);
            top: -80px;
            left: 12%;
        }

        .rivo-orb-2 {
            width: 300px;
            height: 300px;
            background: rgba(14, 165, 233, 0.24);
            bottom: -90px;
            right: 12%;
            animation-delay: -5s;
        }

        .rivo-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 540px;
            background: var(--card);
            border: 1px solid var(--card-border);
            border-radius: 1.25rem;
            padding: 2.25rem 2rem;
            text-align: center;
            box-shadow: var(--shadow);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            animation: cardEnter 480ms cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .rivo-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            background: var(--chip-bg);
            border: 1px solid var(--chip-border);
            font-size: 0.8125rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            margin-bottom: 1.5rem;
        }

        .rivo-emblem-wrap {
            position: relative;
            width: 86px;
            height: 86px;
            margin: 0 auto 1.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .rivo-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 2px solid var(--accent-soft);
            animation: pulseRing 2.6s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        .rivo-ring-2 {
            animation-delay: 1.3s;
        }

        .rivo-emblem {
            position: relative;
            width: 68px;
            height: 68px;
            border-radius: 1.125rem;
            background: var(--accent-soft);
            border: 1px solid var(--accent-glow);
            color: var(--accent);
            display: flex;
            align-items: center;
            justify-content: center;
            animation: iconFloat 3.6s ease-in-out infinite;
        }

        .rivo-code {
            font-size: clamp(3.5rem, 11vw, 5rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: -0.04em;
            background: linear-gradient(135deg, var(--fg) 15%, var(--accent) 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 0.6rem;
        }

        .rivo-title {
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 0.55rem;
        }

        .rivo-message {
            font-size: 0.9375rem;
            line-height: 1.6;
            color: var(--fg-muted);
            max-width: 44ch;
            margin: 0 auto 1.5rem;
        }

        .rivo-meta {
            display: inline-flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.4rem 0.75rem;
            border-radius: 0.625rem;
            background: var(--chip-bg);
            border: 1px solid var(--chip-border);
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.75rem;
            color: var(--fg-muted);
            margin-bottom: 1.75rem;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .rivo-dot {
            width: 7px;
            height: 7px;
            border-radius: 9999px;
            background: var(--accent);
            box-shadow: 0 0 10px var(--accent);
            animation: blinkDot 1.8s ease-in-out infinite;
        }

        .rivo-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
        }

        .rivo-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.65rem 1.1rem;
            border-radius: 0.625rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: transform 140ms ease, opacity 140ms ease, box-shadow 140ms ease;
            border: 1px solid transparent;
        }

        .rivo-btn:hover { transform: translateY(-1px); }
        .rivo-btn:active { transform: translateY(0); }

        .rivo-btn-primary {
            background: var(--btn-primary-bg);
            color: var(--btn-primary-fg);
            box-shadow: 0 6px 20px -6px rgba(0, 0, 0, 0.35);
        }

        .rivo-btn-secondary {
            background: var(--btn-secondary-bg);
            color: var(--btn-secondary-fg);
            border-color: var(--btn-secondary-border);
        }

        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(14px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes floatOrb {
            from { transform: translate(0, 0) scale(1); }
            to { transform: translate(26px, 18px) scale(1.08); }
        }

        @keyframes pulseRing {
            0% { transform: scale(0.84); opacity: 0.85; }
            100% { transform: scale(1.38); opacity: 0; }
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        @keyframes blinkDot {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.35; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body>
    <div class="rivo-grid-bg" aria-hidden="true"></div>
    <div class="rivo-orb rivo-orb-1" aria-hidden="true"></div>
    <div class="rivo-orb rivo-orb-2" aria-hidden="true"></div>

    <main class="rivo-card" role="main">
        <div class="rivo-brand">
            <svg width="18" height="18" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <rect width="32" height="32" rx="8" fill="#09090b"/>
                <path d="M9 23V9h8.2c3.2 0 5.3 1.8 5.3 4.6 0 2.1-1.2 3.7-3.2 4.3L23 23h-3.8l-3.2-4.6H12.4V23H9zm3.4-7.4h4.4c1.4 0 2.3-.7 2.3-1.9s-.9-1.9-2.3-1.9h-4.4v3.8z" fill="#10b981"/>
            </svg>
            <span>RivoCP</span>
        </div>

        <div class="rivo-emblem-wrap" aria-hidden="true">
            <span class="rivo-ring"></span>
            <span class="rivo-ring rivo-ring-2"></span>
            <div class="rivo-emblem">
                @yield('icon')
            </div>
        </div>

        <div class="rivo-code">{{ $statusCode }}</div>
        <h1 class="rivo-title">{{ $title ?? ($isDe ? 'Unerwarteter Fehler' : 'Unexpected Error') }}</h1>
        <p class="rivo-message">{{ $message ?? ($isDe ? 'Bei der Verarbeitung deiner Anfrage ist ein Fehler aufgetreten.' : 'Something went wrong while processing your request.') }}</p>

        <div class="rivo-meta">
            <span class="rivo-dot" aria-hidden="true"></span>
            <span>HTTP {{ $statusCode }}</span>
            <span>·</span>
            <span>{{ $reqPath }}</span>
            <span>·</span>
            <span>{{ gmdate('Y-m-d H:i:s') }} UTC</span>
        </div>

        <div class="rivo-actions">
            <a href="/admin" class="rivo-btn rivo-btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span>{{ $isDe ? 'Zum Dashboard' : 'Back to Dashboard' }}</span>
            </a>
            <button type="button" class="rivo-btn rivo-btn-secondary" onclick="window.location.reload()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                <span>{{ $isDe ? 'Neu laden' : 'Reload' }}</span>
            </button>
            <button type="button" class="rivo-btn rivo-btn-secondary" onclick="window.history.length > 1 ? window.history.back() : (window.location.href='/admin')">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>{{ $isDe ? 'Zurück' : 'Go Back' }}</span>
            </button>
        </div>
    </main>
</body>
</html>
