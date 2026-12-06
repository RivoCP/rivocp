<div class="space-y-4">
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:12px 16px;border-radius:10px;border:1px solid rgba(148,163,184,0.22);background:rgba(148,163,184,0.06);">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            @if ($isCloudflare)
                <span class="rivo-fa-badge rivo-tone-amber">
                    <i class="fa-solid fa-cloud"></i> Cloudflare Two-Way Sync
                </span>
                @if ($lastSyncedAt)
                    <span style="font-size:12px;color:#64748b;">
                        Letzter Sync: {{ $lastSyncedAt }}
                    </span>
                @endif
            @elseif ($zone)
                <span class="rivo-fa-badge rivo-tone-slate">
                    <i class="fa-solid fa-server"></i> Lokaler DNS-Server (BIND9)
                </span>
            @else
                <span class="rivo-fa-badge rivo-tone-slate">
                    <i class="fa-solid fa-circle-info"></i> Noch keine DNS-Zone verknüpft
                </span>
            @endif
        </div>
        @if ($zone)
            <span style="font-size:12px;color:#64748b;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;">
                Zone: {{ rtrim((string) $zone->origin, '.') }}
            </span>
        @endif
    </div>

    {{ $this->table }}
</div>
