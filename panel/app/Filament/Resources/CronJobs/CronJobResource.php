<?php

namespace App\Filament\Resources\CronJobs;

use App\Support\RivoLang;

use App\Filament\Resources\CronJobs\Pages\CreateCronJob;
use App\Filament\Resources\CronJobs\Pages\EditCronJob;
use App\Filament\Resources\CronJobs\Pages\ListCronJobs;
use App\Filament\Resources\CronJobs\Schemas\CronJobForm;
use App\Filament\Resources\CronJobs\Tables\CronJobsTable;
use App\Models\CronJob;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class CronJobResource extends Resource
{
    protected static ?string $model = CronJob::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 12;

    public static function getNavigationGroup(): ?string
    {
        return RivoLang::group('sites');
    }

    public static function getModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Cronjob}', '{Cron Job}');
    }

    public static function getPluralModelLabel(): string
    {
        return \App\Support\RivoLang::label('{Cronjobs}', '{Cron Jobs}');
    }

    public static function getNavigationLabel(): string
    {
        return \App\Support\RivoLang::label('{Cronjobs}', '{Cron Jobs}');
    }


    public static function form(Schema $schema): Schema
    {
        return CronJobForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CronJobsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCronJobs::route('/'),
            'create' => CreateCronJob::route('/create'),
            'edit' => EditCronJob::route('/{record}/edit'),
        ];
    }
}
