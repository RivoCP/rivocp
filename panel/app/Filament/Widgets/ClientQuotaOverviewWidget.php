<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\MailUser;
use App\Models\WebDomain;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use RivoCP\Database\Models\DatabaseInstance;

/**
 * Self-service resource quota overview shown exclusively to non-admin clients & resellers.
 */
class ClientQuotaOverviewWidget extends Widget
{
    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected string $view = 'filament.widgets.client-quota-overview';

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user !== null && (! method_exists($user, 'isAdmin') || ! $user->isAdmin());
    }

    /**
     * @return array<int, array{label: string, used: int, limit: int, pct: int, color: string}>
     */
    public function getQuotaItems(): array
    {
        $user = Auth::user();
        $client = ($user && Schema::hasTable('client'))
            ? Client::withoutGlobalScopes()->where('client_id', (int) ($user->client_id ?? 0))->first()
            : null;

        $webUsed = Schema::hasTable('web_domain') ? WebDomain::query()->where('type', 'vhost')->count() : 0;
        $mailUsed = Schema::hasTable('mail_user') ? MailUser::query()->count() : 0;
        $dbUsed = Schema::hasTable('rivo_database_instances') ? DatabaseInstance::query()->count() : 0;

        $build = static function (string $label, int $used, int $limit): array {
            if ($limit < 0) {
                return ['label' => $label, 'used' => $used, 'limit' => -1, 'pct' => 0, 'color' => '#10b981'];
            }
            $pct = $limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : ($used > 0 ? 100 : 0);
            $color = $pct >= 95 ? '#ef4444' : ($pct >= 80 ? '#f59e0b' : '#10b981');

            return ['label' => $label, 'used' => $used, 'limit' => $limit, 'pct' => $pct, 'color' => $color];
        };

        return [
            $build('Websites', $webUsed, (int) ($client?->limit_web_domain ?? -1)),
            $build('E-Mail-Postfächer', $mailUsed, (int) ($client?->limit_mailbox ?? -1)),
            $build('Datenbanken', $dbUsed, (int) ($client?->limit_database ?? -1)),
        ];
    }
}
