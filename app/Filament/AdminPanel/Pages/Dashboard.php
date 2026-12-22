<?php

namespace App\Filament\AdminPanel\Pages;

use Filament\Pages\Page;

class Dashboard extends Page
{
    protected string $view = 'filament.admin-panel.pages.dashboard';
    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Widgets\StatsOverview::class,
        ];
    }
}
