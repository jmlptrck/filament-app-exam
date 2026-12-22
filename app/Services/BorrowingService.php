<?php

namespace App\Services;

use App\Models\BorrowingTransaction;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BorrowingService
{
    /** @param array<string, mixed> $data */
    public function save(array $data, ?BorrowingTransaction $record = null): BorrowingTransaction
    {
        return DB::transaction(function () use ($data, $record): BorrowingTransaction {
            $loan = $record ? $record->fresh() : new BorrowingTransaction;
            if (! $loan || $loan->actual_return_date) {
                throw ValidationException::withMessages(['transaction' => 'Only open loans can be changed.']);
            }

            $values = Validator::make($data, [
                'user_id' => ['required', 'integer'],
                'equipment_id' => ['required', 'integer'],
                'borrow_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'expected_return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:borrow_date'],
                'purpose' => ['required', 'string', 'max:1000'],
            ])->validate();

            $oldItemId = $loan->equipment_id;
            $loan->fill($values);

            if ($loan->isDirty('user_id') && ! User::whereKey($loan->user_id)->where('role', 'Borrower')->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['user_id' => 'Choose an active borrower.']);
            }

            $item = Equipment::find($loan->equipment_id);
            if (! $item || ($loan->isDirty('equipment_id') && $item->availability !== 'Available')) {
                throw ValidationException::withMessages(['equipment_id' => 'This item is no longer available. Choose another item.']);
            }

            $date = $loan->borrow_date->toDateString();
            $conflict = $item->borrowingTransactions()
                ->when($loan->exists, fn ($query) => $query->whereKeyNot($loan->id))
                ->where(fn ($query) => $query->whereNull('actual_return_date')->orWhere('actual_return_date', '>', $date))
                ->exists();

            if ($conflict || $item->purchase_date->gt($loan->borrow_date)) {
                throw ValidationException::withMessages(['borrow_date' => 'Choose a date on or after purchase and the last return.']);
            }

            $loan->save();
            if ($oldItemId && $oldItemId !== $item->id) {
                Equipment::findOrFail($oldItemId)->update(['availability' => 'Available']);
            }
            $item->update(['availability' => 'Borrowed']);

            return $loan;
        });
    }

    public function returnEquipment(BorrowingTransaction $record, string $date, string $condition): void
    {
        DB::transaction(function () use ($record, $date, $condition): void {
            $loan = $record->fresh();
            if (! $loan || $loan->actual_return_date) {
                throw ValidationException::withMessages(['transaction' => 'This loan is no longer open.']);
            }

            Validator::make(['actual_return_date' => $date, 'return_condition' => $condition], [
                'actual_return_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$loan->borrow_date->toDateString(), 'before_or_equal:today'],
                'return_condition' => ['required', Rule::in(Equipment::CONDITIONS)],
            ])->validate();

            $loan->actual_return_date = $date;
            $loan->return_condition = $condition;
            $loan->save();

            $loan->equipment->update([
                'condition' => $condition,
                'availability' => $condition === 'Damaged' ? 'Under Maintenance' : 'Available',
            ]);
        });
    }

    public function delete(BorrowingTransaction $record): bool
    {
        return DB::transaction(function () use ($record): bool {
            $loan = $record->fresh();
            if (! $loan || ! $loan->delete()) {
                return false;
            }

            // Removing old history must never release a newer checkout or undo a repair decision.
            if (! $loan->actual_return_date) {
                $loan->equipment->update(['availability' => 'Available']);
            }

            return true;
        });
    }
}
