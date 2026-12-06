<div wire:poll.5s>
    @if ($stats['visible'])
        @php
            $total = (int) $stats['total'];
            $isBusy = $total > 0;
            $tooltip = $isBusy
                ? "{$total} offene(r) Auftrag/Aufträge in der Queue (Datalog: {$stats['datalog']} · Hintergrund: {$stats['async']}) — klicken für Details"
                : '0 offene Aufträge — Go-Daemon rivocpd ist synchron';
        @endphp
        <a
            href="/admin/sys-datalogs"
            title="{{ $tooltip }}"
            style="display:inline-flex;align-items:center;gap:6px;text-decoration:none;margin-right:4px;"
        >
            @if ($isBusy)
                <span style="display:inline-flex;align-items:center;gap:5px;padding:3px 9px 3px 7px;border-radius:9999px;background:rgba(239,68,68,0.14);border:1px solid rgba(239,68,68,0.35);color:#dc2626;font-size:12px;font-weight:700;line-height:1;">
                    <i class="fa-solid fa-arrows-rotate fa-spin" style="font-size:11px;"></i>
                    <span style="display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 5px;border-radius:9999px;background:#ef4444;color:#ffffff;font-size:11px;font-weight:700;">
                        {{ $total }}
                    </span>
                </span>
            @else
                <span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:9999px;background:rgba(16,185,129,0.12);border:1px solid rgba(16,185,129,0.28);color:#059669;font-size:12px;font-weight:700;line-height:1;">
                    0
                </span>
            @endif
        </a>
    @endif
</div>
