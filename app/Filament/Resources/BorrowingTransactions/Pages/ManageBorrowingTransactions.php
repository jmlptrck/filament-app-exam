<?php

namespace App\Filament\Resources\BorrowingTransactions\Pages;

use App\Filament\Resources\BorrowingTransactions\BorrowingTransactionResource;
use App\Services\BorrowingService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBorrowingTransactions extends ManageRecords
{
    protected static string $resource = BorrowingTransactionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false)
                ->label('Borrow equipment')
                ->using(fn (array $data, BorrowingService $desk) => $desk->save($data)),
        ];
    }
}
