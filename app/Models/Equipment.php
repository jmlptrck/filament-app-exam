<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'code', 'category_id', 'brand', 'model', 'serial_number', 'purchase_date', 'condition', 'availability', 'description'])]
class Equipment extends Model
{
    use HasFactory;

    public const CONDITIONS = ['Excellent' => 'Excellent', 'Good' => 'Good', 'Fair' => 'Fair', 'Damaged' => 'Damaged'];

    public const AVAILABILITY = ['Available' => 'Available', 'Borrowed' => 'Borrowed', 'Under Maintenance' => 'Under Maintenance'];

    protected function casts(): array
    {
        return ['purchase_date' => 'date:Y-m-d'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return Collection<string, int> */
    public static function availabilityCounts(): Collection
    {
        return static::selectRaw('availability, count(*) as total')
            ->groupBy('availability')->pluck('total', 'availability');
    }

    public function borrowingTransactions(): HasMany
    {
        return $this->hasMany(BorrowingTransaction::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Equipment $item): void {
            $onLoan = $item->exists && $item->borrowingTransactions()->whereNull('actual_return_date')->exists();
            if ($onLoan !== ($item->availability === 'Borrowed')) {
                throw ValidationException::withMessages(['availability' => 'Use Borrowing Transactions to check out or return this item.']);
            }
            if ($item->condition === 'Damaged' && $item->availability !== 'Under Maintenance') {
                throw ValidationException::withMessages(['condition' => 'Damaged equipment must be under maintenance.']);
            }
            if ($item->exists && $item->isDirty('purchase_date') && $item->borrowingTransactions()->where('borrow_date', '<', $item->purchase_date->toDateString())->exists()) {
                throw ValidationException::withMessages(['purchase_date' => 'Purchase must be on or before the first loan.']);
            }
        });
    }
}
