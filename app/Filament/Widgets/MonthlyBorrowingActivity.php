<?php

namespace App\Filament\Widgets;

use App\Models\BorrowingTransaction;
use Filament\Widgets\ChartWidget;

class MonthlyBorrowingActivity extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Monthly Borrowing Activity';

    protected ?string $maxHeight = '245px';

    protected ?array $options = ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];

    protected function getData(): array
    {
        $start = today()->startOfMonth()->subMonths(5);
        $months = collect(range(0, 5))->map(fn (int $offset) => $start->copy()->addMonths($offset));
        $counts = BorrowingTransaction::where('borrow_date', '>=', $start->toDateString())
            ->selectRaw("strftime('%Y-%m', borrow_date) as month, count(*) as total")
            ->groupBy('month')->pluck('total', 'month');

        return [
            'labels' => $months->map(fn ($month) => $month->format('M Y'))->all(),
            'datasets' => [[
                'label' => 'Checkouts',
                'data' => $months->map(fn ($month) => $counts[$month->format('Y-m')] ?? 0)->all(),
                'backgroundColor' => '#059669',
                'borderRadius' => 5,
            ]],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
