<?php

namespace App\Filament\Widgets;

use App\Models\BorrowingTransaction;
use App\Models\Equipment;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CampusStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $counts = Equipment::availabilityCounts();

        return [
            Stat::make('Total Equipment', $counts->sum())->icon('heroicon-o-cube'),
            Stat::make('Available Equipment', $counts['Available'] ?? 0)->icon('heroicon-o-check-circle')->color('success'),
            Stat::make('Borrowed Equipment', $counts['Borrowed'] ?? 0)->icon('heroicon-o-arrow-up-tray')->color('info'),
            Stat::make('Overdue Borrowings', BorrowingTransaction::withStatus('Overdue')->count())->icon('heroicon-o-clock')->color('danger'),
            Stat::make('Equipment Under Maintenance', $counts['Under Maintenance'] ?? 0)->icon('heroicon-o-wrench')->color('warning'),
            Stat::make('Total Borrowers', User::where('role', 'Borrower')->count())->icon('heroicon-o-users'),
        ];
    }
}
