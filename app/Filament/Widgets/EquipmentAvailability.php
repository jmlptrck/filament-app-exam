<?php

namespace App\Filament\Widgets;

use App\Models\Equipment;
use Filament\Widgets\ChartWidget;

class EquipmentAvailability extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Equipment Availability';

    protected ?string $maxHeight = '245px';

    protected function getData(): array
    {
        $counts = Equipment::availabilityCounts();
        $labels = array_values(Equipment::AVAILABILITY);

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Items',
                'data' => array_map(fn ($status) => $counts[$status] ?? 0, $labels),
                'backgroundColor' => ['#059669', '#0ea5e9', '#f59e0b'],
                'borderWidth' => 0,
            ]],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
