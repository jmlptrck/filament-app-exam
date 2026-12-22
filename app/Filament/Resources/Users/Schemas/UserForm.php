<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact details')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Full name')->required()->maxLength(120)->placeholder('Ari Ramos'),
                TextInput::make('contact_number')->tel()->maxLength(25)->placeholder('+63 917 000 1000'),
                TextInput::make('email')->email()->required()->unique(ignoreRecord: true)
                    ->maxLength(255)->placeholder('ari@campus.example')->columnSpanFull(),
            ]),
            Section::make('Account access')->columns(2)->columnSpanFull()->schema([
                Radio::make('role')->options(User::ROLES)->inline()->default('Borrower')->required()
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
                Toggle::make('is_active')->label('Active')->default(true)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
                Checkbox::make('change_password')->label('Change password')->live()
                    ->visibleOn('edit')->dehydrated(false)->columnSpanFull(),
                TextInput::make('password')->password()->autocomplete('new-password')
                    ->visible(fn (string $operation, Get $get) => $operation === 'create' || ($operation === 'edit' && $get('change_password')))
                    ->required()->rule(Password::min(10)->letters()->numbers())->maxLength(72)
                    ->helperText('Use at least 10 characters with a letter and a number.')
                    ->afterStateHydrated(fn (TextInput $component) => $component->state(null))
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
