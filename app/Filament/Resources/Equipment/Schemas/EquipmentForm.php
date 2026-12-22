<?php

namespace App\Filament\Resources\Equipment\Schemas;

use App\Models\Equipment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class EquipmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Inventory tag')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Equipment name')->required()->maxLength(120)->placeholder('Lab laptop'),
                TextInput::make('code')->label('Equipment code')->required()->alphaDash()->maxLength(30)
                    ->unique(ignoreRecord: true)->placeholder('COM-021'),
                Select::make('category_id')->label('Category')->relationship('category', 'name',
                    fn (Builder $query, ?Equipment $record) => $query->where(fn (Builder $query) => $query
                        ->where('is_active', true)->when($record, fn (Builder $query) => $query->orWhereKey($record->category_id))))
                    ->required()->searchable()->preload(),
                TextInput::make('serial_number')->required()->unique(ignoreRecord: true)->maxLength(100)->placeholder('SN-10293'),
                TextInput::make('brand')->required()->maxLength(80)->placeholder('Lenovo'),
                TextInput::make('model')->required()->maxLength(100)->placeholder('ThinkPad T14'),
            ]),
            Section::make('Service history')->columnSpanFull()->columns(2)->schema([
                DatePicker::make('purchase_date')->required()->maxDate(today()),
                Select::make('availability')->options(fn (?Equipment $record) => $record?->availability === 'Borrowed'
                    ? Equipment::AVAILABILITY : array_diff_key(Equipment::AVAILABILITY, ['Borrowed' => true]))
                    ->disabled(fn (?Equipment $record) => $record?->availability === 'Borrowed')
                    ->default('Available')->required()->helperText('Use Borrowing Transactions for checkouts and returns.'),
                Radio::make('condition')->options(Equipment::CONDITIONS)->default('Good')->inline()->required()->columnSpanFull()
                    ->disabled(fn (?Equipment $record) => $record?->availability === 'Borrowed'),
                Textarea::make('description')->rows(2)->maxLength(1000)->columnSpanFull()->placeholder('Accessories or service notes'),
            ]),
        ]);
    }
}
