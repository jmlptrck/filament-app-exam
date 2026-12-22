<?php

namespace App\Filament\Resources\BorrowingTransactions\Tables;

use App\Models\BorrowingTransaction;
use App\Models\Equipment;
use App\Services\BorrowingService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BorrowingTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('id')->label('ID')->sortable()->toggleable(true, true),
                TextColumn::make('transaction_number')->label('Reference')->searchable()->sortable()
                    ->formatStateUsing(fn (string $state) => substr($state, -8))->tooltip(fn (BorrowingTransaction $record) => $record->transaction_number),
                TextColumn::make('user.name')->label('Borrower')->searchable()->sortable(),
                TextColumn::make('equipment.name')->searchable()->sortable()->description(fn (BorrowingTransaction $record) => $record->equipment->code),
                TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'Overdue' => 'danger', 'Returned' => 'success', default => 'info',
                }),
                TextColumn::make('borrow_date')->label('Borrowed')->date()->sortable()->toggleable(),
                TextColumn::make('expected_return_date')->label('Due')->date()->sortable(),
                TextColumn::make('actual_return_date')->label('Returned')->date()->placeholder('—')->sortable()->toggleable(),
                TextColumn::make('return_condition')->placeholder('—')->toggleable(),
                TextColumn::make('purpose')->limit(40)->searchable()->toggleable(true, true),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(true, true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(true, true),
            ])
            ->filters([
                SelectFilter::make('status')->options(BorrowingTransaction::STATUSES)
                    ->query(fn (Builder $query, array $data) => $query->withStatus($data['value'] ?? '')),
                SelectFilter::make('user')->label('Borrower')->relationship('user', 'name',
                    fn (Builder $query) => $query->whereHas('borrowingTransactions'))->searchable()->preload(),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('View'),
                Action::make('returnEquipment')->label('Return Equipment')->icon('heroicon-o-arrow-uturn-left')
                    ->visible(fn (BorrowingTransaction $record) => ! $record->actual_return_date)
                    ->modalWidth('md')->modalSubmitActionLabel('Record return')
                    ->schema([
                        DatePicker::make('actual_return_date')->required()->default(today())->maxDate(today())
                            ->minDate(fn (BorrowingTransaction $record) => $record->borrow_date),
                        Radio::make('return_condition')->required()->options(Equipment::CONDITIONS)
                            ->helperText('Damaged items go directly to maintenance.'),
                    ])
                    ->action(function (BorrowingTransaction $record, array $data, BorrowingService $desk, Action $action): void {
                        $desk->returnEquipment($record, $data['actual_return_date'], $data['return_condition']);
                        $action->success();
                    })->successNotificationTitle('Equipment returned'),
                EditAction::make()->iconButton()->tooltip('Edit')->visible(fn (BorrowingTransaction $record) => ! $record->actual_return_date)
                    ->using(fn (BorrowingTransaction $record, array $data, BorrowingService $desk) => $desk->save($data, $record)),
                DeleteAction::make()->iconButton()->tooltip('Delete')->modalDescription('Delete this transaction permanently? An open loan will release its item. Use Return Equipment to preserve history.')
                    ->using(fn (BorrowingTransaction $record, BorrowingService $desk) => $desk->delete($record)),
            ], position: RecordActionsPosition::BeforeColumns);
    }
}
