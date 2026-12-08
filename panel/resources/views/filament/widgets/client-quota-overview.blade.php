<x-filament-widgets::widget>
    <x-filament::section heading="Deine Ressourcen &amp; Limits">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;">
            @foreach ($this->getQuotaItems() as $item)
                <div style="border:1px solid rgba(148,163,184,0.22);border-radius:10px;padding:12px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:12.5px;margin-bottom:6px;">
                        <span style="font-weight:600;">{{ $item['label'] }}</span>
                        <span style="font-family:ui-monospace,monospace;font-size:12px;">
                            {{ $item['used'] }} / {{ $item['limit'] < 0 ? '∞' : $item['limit'] }}
                        </span>
                    </div>
                    <div style="height:6px;width:100%;border-radius:999px;background:rgba(148,163,184,0.22);overflow:hidden;">
                        <div style="height:100%;width:{{ $item['limit'] < 0 ? 15 : $item['pct'] }}%;background:{{ $item['color'] }};border-radius:999px;"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
