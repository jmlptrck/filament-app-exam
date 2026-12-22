<?php

namespace App\Filament\Resources\Equipment\Tables;

use App\Models\Equipment;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EquipmentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withExists('borrowingTransactions'))
            ->columns([
                TextColumn::make('id')->label('ID')->sortable()->toggleable(true, true),
                TextColumn::make('name')->label('Equipment')->searchable()->sortable()->weight('medium'),
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('category.name')->searchable()->sortable(),
                TextColumn::make('availability')->badge()->sortable()->color(fn (string $state) => match ($state) {
                    'Available' => 'success', 'Borrowed' => 'info', default => 'warning',
                }),
                TextColumn::make('condition')->badge()->sortable()->color(fn (string $state) => match ($state) {
                    'Damaged' => 'danger', 'Fair' => 'warning', 'Excellent' => 'success', default => 'gray',
                }),
                TextColumn::make('brand')->searchable()->sortable()->toggleable(),
                TextColumn::make('model')->searchable()->sortable()->toggleable(),
                TextColumn::make('serial_number')->searchable()->sortable()->toggleable(),
                TextColumn::make('purchase_date')->date()->sortable()->toggleable(true, true),
                TextColumn::make('created_at')->date()->sortable()->toggleable(true, true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(true, true),
            ])
            ->filters([
                SelectFilter::make('category')->relationship('category', 'name')->searchable()->preload(),
                SelectFilter::make('condition')->options(Equipment::CONDITIONS),
                SelectFilter::make('availability')->options(Equipment::AVAILABILITY),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('View'),
                EditAction::make()->iconButton()->tooltip('Edit'),
                DeleteAction::make()->iconButton()->tooltip('Delete')->visible(fn (Equipment $record) => ! $record->borrowing_transactions_exists),
            ], position: RecordActionsPosition::BeforeColumns);
    }
}
