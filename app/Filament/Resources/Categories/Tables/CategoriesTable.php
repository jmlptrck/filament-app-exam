<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('ID')->sortable()->toggleable(true, true),
                TextColumn::make('name')->label('Category name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('code')->label('Code')->badge()->searchable()->sortable(),
                TextColumn::make('storage_location')->searchable()->sortable(),
                TextColumn::make('equipment_count')->label('Items')->counts('equipment')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean()->sortable(),
                TextColumn::make('description')->limit(36)->tooltip(fn (Category $record) => $record->description)->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->date()->sortable()->toggleable(true, true),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(true, true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
                SelectFilter::make('storage_location')->options(fn () => Category::pluck('storage_location', 'storage_location')),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('View'),
                EditAction::make()->iconButton()->tooltip('Edit'),
                DeleteAction::make()->iconButton()->tooltip('Delete')->visible(fn (Category $record) => $record->equipment_count === 0),
            ], position: RecordActionsPosition::BeforeColumns);
    }
}
