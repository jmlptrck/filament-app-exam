<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Category details')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Category name')->required()->maxLength(100)->placeholder('Robotics'),
                TextInput::make('code')->label('Category code')->required()->maxLength(20)
                    ->unique(ignoreRecord: true)->alphaDash()->placeholder('ROB'),
                Select::make('storage_location')->required()->searchable()
                    ->options(function (Get $get): array {
                        $locations = Category::query()->distinct()->orderBy('storage_location')->pluck('storage_location');

                        return $locations->push($get('storage_location'))->filter()->mapWithKeys(fn ($name) => [$name => $name])->all();
                    })->createOptionForm([
                        TextInput::make('location')->required()->maxLength(120)->placeholder('Engineering Lab 2'),
                    ])->createOptionUsing(fn (array $data): string => $data['location'])
                    ->createOptionModalHeading('New storage location')->rules(['string', 'max:120'])
                    ->placeholder('Choose a room or add one with +'),
                Toggle::make('is_active')->label('Active')->default(true)
                    ->helperText('Inactive categories are hidden for new equipment.'),
                Textarea::make('description')->rows(3)->maxLength(1000)->columnSpanFull()
                    ->placeholder('Which items belong in this category?'),
            ]),
        ]);
    }
}
