<?php

namespace App\Filament\Widgets;

use App\Models\BorrowingTransaction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentBorrowings extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Recent Borrowing Transactions')
            ->query(BorrowingTransaction::query()->orderByDesc('borrow_date')->latest('id')->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('user.name')->label('Borrower'),
                TextColumn::make('equipment.name')->description(fn (BorrowingTransaction $record) => $record->equipment->code),
                TextColumn::make('borrow_date')->label('Borrowed')->date(),
                TextColumn::make('expected_return_date')->label('Due')->date(),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'Overdue' => 'danger', 'Returned' => 'success', default => 'info',
                }),
            ]);
    }
}
