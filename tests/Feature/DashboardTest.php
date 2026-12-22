<?php

namespace Tests\Feature;

use App\Filament\Widgets\CampusStats;
use App\Filament\Widgets\EquipmentAvailability;
use App\Filament\Widgets\MonthlyBorrowingActivity;
use App\Filament\Widgets\RecentBorrowings;
use App\Models\BorrowingTransaction;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_demo_totals_recent_loans_and_both_charts_match_the_database(): void
    {
        $this->travelTo('2026-12-22 10:00:00');
        $this->seed();
        $this->assertDatabaseCount('users', 11);
        $this->assertDatabaseCount('categories', 5);
        $this->assertDatabaseCount('equipment', 20);
        $this->assertDatabaseCount('borrowing_transactions', 15);
        $this->actingAs(User::where('role', 'Admin')->sole());
        $this->assertSame(9, BorrowingTransaction::withStatus('Returned')->count());
        $this->assertSame(4, BorrowingTransaction::withStatus('Borrowed')->count());
        foreach (Equipment::all() as $item) {
            $this->assertSame($item->availability === 'Borrowed' ? 1 : 0, $item->borrowingTransactions()->whereNull('actual_return_date')->count());
        }

        Livewire::withoutLazyLoading();
        Livewire::test(CampusStats::class)->assertSeeInOrder(['Total Equipment', '20', 'Available Equipment', '12',
            'Borrowed Equipment', '6', 'Overdue Borrowings', '2', 'Equipment Under Maintenance', '2', 'Total Borrowers', '10']);
        Livewire::test(EquipmentAvailability::class)->assertSee('[12,6,2]', false);
        Livewire::test(MonthlyBorrowingActivity::class)->assertSee('[1,1,2,1,2,8]', false);
        Livewire::test(RecentBorrowings::class)
            ->assertCanNotSeeTableRecords(BorrowingTransaction::oldest('id')->limit(10)->get())
            ->assertCanSeeTableRecords(BorrowingTransaction::latest('id')->limit(5)->get(), inOrder: true);
    }
}
