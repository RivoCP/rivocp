<?php

namespace App\Filament\Resources\Firewalls\Pages;

use App\Filament\Resources\Firewalls\FirewallResource;
use App\Models\Firewall;
use App\Support\RivoLang;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListFirewalls extends ListRecords
{
    protected static string $resource = FirewallResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync_live_ufw')
                ->label(RivoLang::label('Live-UFW einlesen', 'Sync Live UFW'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->isAdmin())
                ->action(function (): void {
                    abort_unless((bool) auth()->user()?->isAdmin(), 403);

                    [$tcpPorts, $udpPorts, $isActive] = $this->readLiveUfwPorts();
                    if ($tcpPorts === [] && $udpPorts === []) {
                        Notification::make()
                            ->title(RivoLang::label('Keine UFW-Regeln lesbar', 'No live UFW rules readable'))
                            ->body(RivoLang::label(
                                'UFW-Regeln konnten unter /etc/ufw/user.rules nicht gelesen werden.',
                                'Could not read UFW rules from /etc/ufw/user.rules.'
                            ))
                            ->warning()
                            ->send();

                        return;
                    }

                    $tcpStr = implode(',', $tcpPorts);
                    $udpStr = implode(',', $udpPorts);

                    $existing = Firewall::query()->where('server_id', 1)->first();
                    if ($existing) {
                        $existing->update([
                            'tcp_port' => $tcpStr,
                            'udp_port' => $udpStr,
                            'active' => $isActive ? 'y' : 'n',
                        ]);
                    } else {
                        Firewall::query()->create([
                            'sys_userid' => 1,
                            'sys_groupid' => 1,
                            'sys_perm_user' => 'riud',
                            'sys_perm_group' => 'riud',
                            'sys_perm_other' => '',
                            'server_id' => 1,
                            'tcp_port' => $tcpStr,
                            'udp_port' => $udpStr,
                            'active' => $isActive ? 'y' : 'n',
                        ]);
                    }

                    Notification::make()
                        ->title(RivoLang::label('Live-UFW-Regeln synchronisiert', 'Live UFW rules synced'))
                        ->body("TCP: {$tcpStr}" . ($udpStr !== '' ? " · UDP: {$udpStr}" : ''))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }

    /**
     * Parse live allowed TCP/UDP ports from /etc/ufw/user.rules (or ufw status).
     *
     * @return array{0: list<string>, 1: list<string>, 2: bool}
     */
    private function readLiveUfwPorts(): array
    {
        $tcp = [];
        $udp = [];
        $active = true;

        $files = ['/etc/ufw/user.rules', '/etc/ufw/user6.rules'];
        foreach ($files as $file) {
            if (! is_readable($file)) {
                continue;
            }
            $lines = @file($file, FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $line) {
                // Match: ### tuple ### allow tcp 80 0.0.0.0/0 any 0.0.0.0/0 in
                if (preg_match('/^###\s+tuple\s+###\s+allow\s+(tcp|udp|any)\s+([0-9,:]+)\s+/', $line, $m)) {
                    $proto = strtolower($m[1]);
                    $port = trim($m[2]);
                    if ($proto === 'tcp' || $proto === 'any') {
                        $tcp[$port] = true;
                    }
                    if ($proto === 'udp' || $proto === 'any') {
                        $udp[$port] = true;
                    }
                }
            }
        }

        if (is_readable('/etc/ufw/ufw.conf')) {
            $conf = (string) @file_get_contents('/etc/ufw/ufw.conf');
            $active = preg_match('/^\s*ENABLED\s*=\s*yes\b/mi', $conf) === 1;
        }

        $tcpList = array_keys($tcp);
        $udpList = array_keys($udp);
        natsort($tcpList);
        natsort($udpList);

        return [array_values($tcpList), array_values($udpList), $active];
    }
}
