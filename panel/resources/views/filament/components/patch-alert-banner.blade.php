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

        $isCritical = $sev === 'critical';
        $isHigh = $sev === 'high';

        $label = match ($sev) {
            'critical' => \App\Support\RivoLang::label('Kritisches Sicherheits-Update', 'Critical Security Patch'),
            'high' => \App\Support\RivoLang::label('Wichtiges Update', 'Important Patch'),
            default => \App\Support\RivoLang::label('Empfohlener Patch', 'Recommended Patch'),
        };

        $theme = match ($sev) {
            'critical' => [
                'bg' => 'linear-gradient(90deg, #b91c1c 0%, #dc2626 100%)',
                'border' => '#ef4444',
                'accent' => '#fecaca',
                'text' => '#ffffff',
                'subtext' => 'rgba(255,255,255,0.90)',
                'iconBg' => 'rgba(255,255,255,0.20)',
                'iconColor' => '#ffffff',
                'pillBg' => 'rgba(0,0,0,0.22)',
                'pillText' => '#ffffff',
                'btnBg' => '#ffffff',
                'btnText' => '#b91c1c',
                'shadow' => '0 6px 20px -4px rgba(220,38,38,0.40)',
            ],
            'high' => [
                'bg' => 'rgba(245, 158, 11, 0.11)',
                'border' => 'rgba(245, 158, 11, 0.45)',
                'accent' => '#d97706',
                'text' => 'inherit',
                'subtext' => 'inherit',
                'iconBg' => 'rgba(245, 158, 11, 0.18)',
                'iconColor' => '#d97706',
                'pillBg' => '#d97706',
                'pillText' => '#ffffff',
                'btnBg' => '#d97706',
                'btnText' => '#ffffff',
                'shadow' => '0 2px 10px -2px rgba(217,119,6,0.14)',
            ],
            default => [
                'bg' => 'rgba(14, 165, 233, 0.10)',
                'border' => 'rgba(14, 165, 233, 0.40)',
                'accent' => '#0284c7',
                'text' => 'inherit',
                'subtext' => 'inherit',
                'iconBg' => 'rgba(14, 165, 233, 0.16)',
                'iconColor' => '#0284c7',
                'pillBg' => '#0284c7',
                'pillText' => '#ffffff',
                'btnBg' => '#0284c7',
                'btnText' => '#ffffff',
                'shadow' => '0 2px 10px -2px rgba(2,132,199,0.12)',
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
        style="margin: 1.25rem 0 1.5rem 0;"
    >
        <div
            style="
                padding: 1rem 1.35rem;
                border-radius: 0.75rem;
                background: {{ $theme['bg'] }};
                border: 1px solid {{ $theme['border'] }};
                border-left: 4px solid {{ $theme['accent'] }};
                box-shadow: {{ $theme['shadow'] }};
                color: {{ $theme['text'] }};
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                gap: 1.5rem;
            "
        >
        <div style="display: flex; align-items: center; gap: 0.85rem; flex: 1; min-width: 0;">
            <div style="position: relative; flex-shrink: 0; width: 2.25rem; height: 2.25rem; border-radius: 0.6rem; background: {{ $theme['iconBg'] }}; color: {{ $theme['iconColor'] }}; display: flex; align-items: center; justify-content: center;">
                @if ($isCritical)
                    <span style="position: absolute; inset: -3px; border-radius: 0.7rem; background: rgba(255,255,255,0.35); animation: ping 1.6s cubic-bezier(0,0,0.2,1) infinite;"></span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 1.25rem; height: 1.25rem; position: relative;">
                        <path fill-rule="evenodd" d="M12 1.5a5.25 5.25 0 0 0-5.25 5.25v3a3 3 0 0 0-3 3v6.75a3 3 0 0 0 3 3h10.5a3 3 0 0 0 3-3v-6.75a3 3 0 0 0-3-3v-3c0-2.9-2.35-5.25-5.25-5.25Zm3.75 8.25v-3a3.75 3.75 0 1 0-7.5 0v3h7.5Z" clip-rule="evenodd" />
                    </svg>
                @elseif ($isHigh)
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 1.25rem; height: 1.25rem;">
                        <path fill-rule="evenodd" d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003ZM12 8.25a.75.75 0 0 1 .75.75v3.75a.75.75 0 0 1-1.5 0V9a.75.75 0 0 1 .75-.75Zm0 8.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" clip-rule="evenodd" />
                    </svg>
                @else
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" style="width: 1.25rem; height: 1.25rem;">
                        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm8.706-1.442c1.146-.573 2.437.463 2.126 1.706l-.709 2.836.042-.02a.75.75 0 0 1 .67 1.34l-.04.022c-1.147.573-2.438-.463-2.127-1.706l.71-2.836-.042.02a.75.75 0 1 1-.671-1.34l.041-.022ZM12 9a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" clip-rule="evenodd" />
                    </svg>
                @endif
            </div>

            <div style="min-width: 0; flex: 1;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.45rem; line-height: 1.3;">
                    <span style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; padding: 0.12rem 0.5rem; border-radius: 9999px; background: {{ $theme['pillBg'] }}; color: {{ $theme['pillText'] }};">
                        {{ $label }}
                    </span>
                    <span style="font-size: 0.875rem; font-weight: 700;">
                        {{ $top['title'] }}
                    </span>
                    <span style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.75rem; opacity: 0.75;">
                        ({{ $top['id'] }})
                    </span>
                    @if ($count > 1)
                        <span style="font-size: 0.75rem; font-weight: 600; opacity: 0.8;">
                            · +{{ $count - 1 }} {{ \App\Support\RivoLang::label('weitere', 'more') }}
                        </span>
                    @endif
                </div>
                @if (! empty($top['description']))
                    <div style="font-size: 0.8125rem; color: {{ $theme['subtext'] }}; opacity: {{ $isCritical ? '0.92' : '0.78' }}; margin-top: 0.18rem; line-height: 1.35; overflow: hidden; text-overflow: ellipsis;">
                        {{ $top['description'] }}
                    </div>
                @endif
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0;">
            <a
                href="{{ $updatesUrl }}"
                style="
                    display: inline-flex;
                    align-items: center;
                    gap: 0.35rem;
                    white-space: nowrap;
                    padding: 0.6rem 1.15rem;
                    border-radius: 0.5rem;
                    background: {{ $theme['btnBg'] }};
                    color: {{ $theme['btnText'] }};
                    font-size: 0.875rem;
                    font-weight: 600;
                    text-decoration: none;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.14);
                "
            >
                {{ \App\Support\RivoLang::label('Jetzt installieren', 'Install Now') }}
                <span aria-hidden="true">→</span>
            </a>
            @if ($dismissible)
                <button
                    type="button"
                    x-on:click="dismiss()"
                    title="{{ \App\Support\RivoLang::label('24h ausblenden', 'Dismiss for 24h') }}"
                    style="
                        background: transparent;
                        color: inherit;
                        opacity: 0.65;
                        border: 1px solid currentColor;
                        border-radius: 0.45rem;
                        width: 1.85rem;
                        height: 1.85rem;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                        font-size: 0.75rem;
                        font-weight: 700;
                        cursor: pointer;
                    "
                >
                    ✕
                </button>
            @endif
        </div>
        </div>
    </div>
@endif
