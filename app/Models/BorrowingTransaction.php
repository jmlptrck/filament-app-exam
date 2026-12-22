<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'equipment_id', 'borrow_date', 'expected_return_date', 'purpose'])]
class BorrowingTransaction extends Model
{
    use HasFactory;

    public const STATUSES = ['Borrowed' => 'Borrowed', 'Overdue' => 'Overdue', 'Returned' => 'Returned'];

    protected static function booted(): void
    {
        static::creating(function (BorrowingTransaction $loan): void {
            $loan->transaction_number = 'ET-'.Str::upper((string) Str::ulid());
        });
    }

    protected function casts(): array
    {
        return [
            'borrow_date' => 'date:Y-m-d',
            'expected_return_date' => 'date:Y-m-d',
            'actual_return_date' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /** Derived on read so a loan becomes overdue at local midnight without a scheduled job. */
    protected function status(): Attribute
    {
        return Attribute::get(fn (): string => $this->actual_return_date
            ? 'Returned'
            : ($this->expected_return_date->lt(today()) ? 'Overdue' : 'Borrowed'));
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'Returned' => $query->whereNotNull('actual_return_date'),
            'Overdue' => $query->whereNull('actual_return_date')->where('expected_return_date', '<', today()->toDateString()),
            'Borrowed' => $query->whereNull('actual_return_date')->where('expected_return_date', '>=', today()->toDateString()),
            default => $query,
        };
    }
}
