<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withExists('borrowingTransactions'))
            ->columns([
                TextColumn::make('id')->label('ID')->sortable()->toggleable(true, true),
                TextColumn::make('name')->label('Full name')->searchable()->sortable()->weight('medium'),
                TextColumn::make('email')->searchable()->sortable(),
                TextColumn::make('contact_number')->searchable()->placeholder('—')->toggleable(),
                TextColumn::make('role')->badge()->color(fn (string $state) => $state === 'Admin' ? 'primary' : 'gray')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean()->sortable(),
                TextColumn::make('created_at')->label('Joined')->date()->sortable()->toggleable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(true, true),
            ])
            ->filters([
                SelectFilter::make('role')->options(User::ROLES),
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('View'),
                EditAction::make()->iconButton()->tooltip('Edit'),
                DeleteAction::make()->iconButton()->tooltip('Delete')->visible(fn (User $record) => ! $record->is(auth()->user()) && ! $record->borrowing_transactions_exists),
            ], position: RecordActionsPosition::BeforeColumns);
    }
}
