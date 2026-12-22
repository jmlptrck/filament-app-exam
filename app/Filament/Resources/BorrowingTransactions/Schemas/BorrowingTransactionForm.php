<?php

namespace App\Filament\Resources\BorrowingTransactions\Schemas;

use App\Models\BorrowingTransaction;
use App\Models\Equipment;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class BorrowingTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Checkout')->columnSpanFull()->columns(2)->schema([
                TextInput::make('transaction_number')->disabled()->hiddenOn('create')->columnSpanFull(),
                Select::make('user_id')->label('Borrower')->relationship('user', 'name',
                    fn (Builder $query, ?BorrowingTransaction $record) => $query->where(fn (Builder $query) => $query
                        ->where(fn (Builder $query) => $query->where('is_active', true)->where('role', 'Borrower'))
                        ->when($record, fn (Builder $query) => $query->orWhereKey($record->user_id))))
                    ->getOptionLabelFromRecordUsing(fn (User $record) => $record->name.' · '.$record->email)
                    ->searchable(['name', 'email'])->preload()->required()->placeholder('Find an active borrower'),
                Select::make('equipment_id')->label('Equipment')->relationship('equipment', 'name',
                    fn (Builder $query, ?BorrowingTransaction $record) => $query->where(fn (Builder $query) => $query
                        ->where('availability', 'Available')
                        ->when($record, fn (Builder $query) => $query->orWhereKey($record->equipment_id))))
                    ->getOptionLabelFromRecordUsing(fn (Equipment $record) => $record->name.' · '.$record->code)
                    ->required()->preload()->searchable(['name', 'code'])->placeholder('Find available equipment'),
                DatePicker::make('borrow_date')->default(today())->maxDate(today())->required(),
                DatePicker::make('expected_return_date')->default(today()->addWeek())->required()
                    ->afterOrEqual('borrow_date')->validationMessages(['after_or_equal' => 'The due date cannot precede checkout.']),
                Textarea::make('purpose')->rows(3)->required()->maxLength(1000)->columnSpanFull()
                    ->placeholder('Course, activity or project'),
            ]),
            Section::make('Return details')->columnSpanFull()->columns(2)
                ->visible(fn (?BorrowingTransaction $record) => (bool) $record?->actual_return_date)
                ->schema([
                    DatePicker::make('actual_return_date')->disabled(),
                    Radio::make('return_condition')->options(Equipment::CONDITIONS)->disabled(),
                ]),
        ]);
    }
}
