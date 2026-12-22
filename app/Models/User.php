<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'email', 'password', 'contact_number', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['Borrower' => 'Borrower', 'Admin' => 'Admin'];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'Admin' && $this->is_active;
    }

    public function borrowingTransactions(): HasMany
    {
        return $this->hasMany(BorrowingTransaction::class);
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->is(auth()->user()) && (! $user->is_active || $user->role !== 'Admin')) {
                throw ValidationException::withMessages(['role' => 'Your own administrator account must stay active.']);
            }
        });
        static::deleting(function (User $user): void {
            if ($user->is(auth()->user())) {
                throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
