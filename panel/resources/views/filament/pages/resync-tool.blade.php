<x-filament-panels::page>
    <form wire:submit="runResync" class="space-y-4 max-w-xl">
        <p class="text-sm text-gray-600 dark:text-gray-400">
            Re-queue active records into <code>sys_datalog</code> so the server daemon regenerates configuration files for the selected services.
        </p>

        <div class="space-y-2">
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model="resyncWeb" class="rounded">
                <span>Websites (Apache2 / NGINX)</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model="resyncMail" class="rounded">
                <span>Mail Domains &amp; Mailboxes (Postfix / Dovecot / Rspamd)</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model="resyncDns" class="rounded">
                <span>DNS Zones (BIND9 / PowerDNS)</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" wire:model="resyncDb" class="rounded">
                <span>Databases (MariaDB / PostgreSQL)</span>
            </label>
        </div>

        <div>
            <x-filament::button type="submit">
                Start Resync
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
