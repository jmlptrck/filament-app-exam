<?php

namespace App\Filament\Resources\BorrowingTransactions;

use App\Filament\Resources\BorrowingTransactions\Pages\ManageBorrowingTransactions;
use App\Filament\Resources\BorrowingTransactions\Schemas\BorrowingTransactionForm;
use App\Filament\Resources\BorrowingTransactions\Tables\BorrowingTransactionsTable;
use App\Models\BorrowingTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BorrowingTransactionResource extends Resource
{
    protected static ?string $model = BorrowingTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Transaction Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'transaction_number';

    public static function form(Schema $schema): Schema
    {
        return BorrowingTransactionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BorrowingTransactionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBorrowingTransactions::route('/'),
        ];
    }
}
