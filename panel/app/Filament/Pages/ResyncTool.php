<?php

namespace App\Filament\Pages;

use App\Services\DatalogService;
use App\Support\RivoLang;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ResyncTool extends Page
{
    protected string $view = 'filament.pages.resync-tool';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?int $navigationSort = 5;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('monitor');
    }

    public static function getNavigationLabel(): string
    {
        return RivoLang::label('Neu synchronisieren', 'Resync Services');
    }

    public function getTitle(): string
    {
        return RivoLang::label('Dienste neu synchronisieren', 'Resync Services');
    }

    public bool $resyncWeb = false;

    public bool $resyncMail = false;

    public bool $resyncDns = false;

    public bool $resyncDb = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function runResync(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $datalog = app(DatalogService::class);
        $count = 0;

        $targets = [];
        if ($this->resyncWeb) {
            $targets[] = ['web_domain', 'domain_id'];
        }
        if ($this->resyncMail) {
            $targets[] = ['mail_domain', 'domain_id'];
            $targets[] = ['mail_user', 'mailuser_id'];
        }
        if ($this->resyncDns) {
            $targets[] = ['dns_soa', 'id'];
        }
        if ($this->resyncDb) {
            $targets[] = ['web_database', 'database_id'];
        }

        foreach ($targets as [$table, $pk]) {
            foreach (DB::table($table)->get() as $row) {
                $arr = (array) $row;
                $datalog->record($table, 'UPDATE', $pk, $arr[$pk], $arr, $arr);
                $count++;
            }
        }

        Notification::make()
            ->title("Queued {$count} records for resync")
            ->success()
            ->send();
    }
}
