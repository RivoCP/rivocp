@php
    $user = auth()->user();
    $banner = null;
    if ($user && method_exists($user, 'isAdmin') && $user->isAdmin()) {
        try {
            $banner = app(\App\Services\UpdateCatalogService::class)->pendingBannerSummary();
        } catch (\Throwable) {
            $banner = null;
        }
    }
@endphp

@if ($banner !== null)
    @php
        $sev = $banner['severity'];
        $top = $banner['top_patch'];
        $count = (int) $banner['count'];
        $dismissible = (bool) $banner['dismissible'];
        $fp = $banner['fingerprint'];
        $updatesUrl = \App\Filament\Pages\SystemUpdatesPage::getUrl();

        $palette = match ($sev) {
            'critical' => [
                'bg' => 'linear-gradient(135deg, #b91c1c 0%, #dc2626 55%, #991b1b 100%)',
                'border' => '#fca5a5',
                'shadow' => '0 10px 28px -6px rgba(220, 38, 38, 0.45)',
                'badgeBg' => 'rgba(255, 255, 255, 0.22)',
                'badgeText' => '#ffffff',
                'label' => \App\Support\RivoLang::label('KRITISCHES SICHERHEITS-UPDATE', 'CRITICAL SECURITY PATCH'),
                'btnBg' => '#ffffff',
                'btnText' => '#991b1b',
                'pulse' => true,
            ],
            'high' => [
                'bg' => 'linear-gradient(135deg, #b45309 0%, #d97706 55%, #92400e 100%)',
                'border' => '#fcd34d',
                'shadow' => '0 8px 24px -6px rgba(217, 119, 6, 0.38)',
                'badgeBg' => 'rgba(255, 255, 255, 0.20)',
                'badgeText' => '#ffffff',
                'label' => \App\Support\RivoLang::label('WICHTIGES UPDATE VERFÜGBAR', 'IMPORTANT PATCH AVAILABLE'),
                'btnBg' => '#ffffff',
                'btnText' => '#92400e',
                'pulse' => false,
            ],
            default => [
                'bg' => 'linear-gradient(135deg, #0369a1 0%, #0284c7 55%, #075985 100%)',
                'border' => '#7dd3fc',
                'shadow' => '0 8px 20px -6px rgba(2, 132, 199, 0.32)',
                'badgeBg' => 'rgba(255, 255, 255, 0.18)',
                'badgeText' => '#ffffff',
                'label' => \App\Support\RivoLang::label('EMPFOHLENER MICRO-PATCH', 'RECOMMENDED MICRO-PATCH'),
                'btnBg' => '#ffffff',
                'btnText' => '#075985',
                'pulse' => false,
            ],
        };
    @endphp

    <div
        role="alert"
        x-data="{
            dismissed: false,
            init() {
                @if ($dismissible)
                try {
                    const until = Number(localStorage.getItem('rivocp:patch_dismiss:{{ $fp }}') || 0);
                    if (until > Date.now()) this.dismissed = true;
                } catch (_) {}
                @endif
            },
            dismiss() {
                this.dismissed = true;
                try {
                    localStorage.setItem('rivocp:patch_dismiss:{{ $fp }}', String(Date.now() + 86400000));
                } catch (_) {}
            }
        }"
        x-show="!dismissed"
        style="
            margin-bottom: 1.1rem;
            padding: 0.9rem 1.15rem;
            border-radius: 0.75rem;
            background: {{ $palette['bg'] }};
            border: 1.5px solid {{ $palette['border'] }};
            box-shadow: {{ $palette['shadow'] }};
            color: #ffffff;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
        "
    >
        <div style="display: flex; align-items: flex-start; gap: 0.85rem; flex: 1; min-width: 260px;">
            <div style="position: relative; flex-shrink: 0; margin-top: 0.1rem;">
                @if ($palette['pulse'])
                    <span style="position: absolute; inset: -4px; border-radius: 9999px; background: rgba(255,255,255,0.45); animation: ping 1.6s cubic-bezier(0,0,0.2,1) infinite;"></span>
                @endif
                <span style="position: relative; display: inline-flex; align-items: center; justify-content: center; width: 2.1rem; height: 2.1rem; border-radius: 9999px; background: rgba(255,255,255,0.22); font-size: 1.1rem; font-weight: 800;">
                    {{ $sev === 'critical' ? '!' : ($sev === 'high' ? '⚠' : '★') }}
                </span>
            </div>

            <div style="min-width: 0;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem; margin-bottom: 0.2rem;">
                    <span style="font-size: 0.7rem; font-weight: 800; letter-spacing: 0.06em; padding: 0.15rem 0.5rem; border-radius: 9999px; background: {{ $palette['badgeBg'] }}; color: {{ $palette['badgeText'] }};">
                        {{ $palette['label'] }}
                    </span>
                    <span style="font-family: monospace; font-size: 0.78rem; font-weight: 700; opacity: 0.95;">
                        {{ $top['id'] }}
                    </span>
                    @if ($count > 1)
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.9;">
                            (+{{ $count - 1 }} {{ \App\Support\RivoLang::label('weitere Patches', 'more patches') }})
                        </span>
                    @endif
                </div>
                <div style="font-size: 0.95rem; font-weight: 700; line-height: 1.3;">
                    {{ $top['title'] }}
                </div>
                @if (! empty($top['description']))
                    <div style="font-size: 0.8125rem; opacity: 0.92; margin-top: 0.15rem; line-height: 1.35;">
                        {{ $top['description'] }}
                    </div>
                @endif
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.55rem; flex-shrink: 0;">
            <a
                href="{{ $updatesUrl }}"
                style="
                    display: inline-flex;
                    align-items: center;
                    gap: 0.4rem;
                    padding: 0.5rem 0.95rem;
                    border-radius: 0.5rem;
                    background: {{ $palette['btnBg'] }};
                    color: {{ $palette['btnText'] }};
                    font-size: 0.8125rem;
                    font-weight: 700;
                    text-decoration: none;
                    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
                "
            >
                {{ \App\Support\RivoLang::label('Jetzt installieren →', 'Install Now →') }}
            </a>
            @if ($dismissible)
                <button
                    type="button"
                    x-on:click="dismiss()"
                    title="{{ \App\Support\RivoLang::label('24h ausblenden', 'Dismiss for 24h') }}"
                    style="
                        background: rgba(255, 255, 255, 0.18);
                        color: #ffffff;
                        border: 1px solid rgba(255, 255, 255, 0.35);
                        border-radius: 0.45rem;
                        padding: 0.42rem 0.6rem;
                        font-size: 0.78rem;
                        font-weight: 700;
                        cursor: pointer;
                    "
                >
                    ✕
                </button>
            @endif
        </div>
    </div>
@endif
