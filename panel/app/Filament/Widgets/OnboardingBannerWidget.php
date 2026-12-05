<?php

namespace App\Filament\Widgets;

use App\Services\OnboardingStatusService;
use Filament\Widgets\Widget;

class OnboardingBannerWidget extends Widget
{
    protected string $view = 'filament.widgets.onboarding-banner';

    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        if (! (bool) auth()->user()?->isAdmin()) {
            return false;
        }

        return ! app(OnboardingStatusService::class)->isCompleted();
    }

    public function getSummaryProperty(): array
    {
        return app(OnboardingStatusService::class)->summary();
    }

    public function dismiss(): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);

        app(OnboardingStatusService::class)->markCompleted(auth()->user()?->username);

        $this->redirect('/admin');
    }
}
