<?php

namespace Tests\Feature;

use App\Filament\Resources\BorrowingTransactions\Pages\ManageBorrowingTransactions;
use App\Filament\Resources\Equipment\Pages\ManageEquipment;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\BorrowingTransaction;
use App\Models\Equipment;
use App\Models\User;
use App\Services\BorrowingService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BorrowingTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['Admin', true])]
    #[TestWith(['Borrower', false])]
    public function test_ineligible_users_cannot_borrow(string $role, bool $active): void
    {
        $data = BorrowingTransaction::factory()->raw([
            'user_id' => User::factory()->create(['role' => $role, 'is_active' => $active])->id,
        ]);
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Choose an active borrower.');
        app(BorrowingService::class)->save($data);
    }

    public function test_manual_inventory_edits_cannot_release_an_open_loan(): void
    {
        $loan = app(BorrowingService::class)->save(BorrowingTransaction::factory()->raw());
        $this->expectException(ValidationException::class);
        $loan->equipment->update(['availability' => 'Available']);
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin', 'is_active' => true]));
    }

    #[TestWith(['2026-11-30'])]
    #[TestWith(['2026-12-07'])]
    public function test_checkout_cannot_predate_purchase_or_overlap_a_returned_loan(string $date): void
    {
        $this->travelTo('2026-12-10 12:00:00');
        $desk = app(BorrowingService::class);
        $equipment = Equipment::factory()->create(['purchase_date' => '2026-12-01']);
        $data = BorrowingTransaction::factory()->raw(['equipment_id' => $equipment->id, 'borrow_date' => '2026-12-04']);
        if ($date === '2026-12-07') {
            $loan = $desk->save($data);
            $desk->returnEquipment($loan, '2026-12-08', 'Good');
        }
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Choose a date on or after purchase and the last return.');
        $desk->save(['borrow_date' => $date] + $data);
    }

    public function test_checkout_reassignment_and_cancellation_are_atomic(): void
    {
        $this->signIn();
        $data = BorrowingTransaction::factory()->raw();
        $item = Equipment::findOrFail($data['equipment_id']);
        $second = Equipment::factory()->create();
        Livewire::test(ManageBorrowingTransactions::class)
            ->callAction('create', $data)->assertHasNoFormErrors()->assertNotified();
        $loan = BorrowingTransaction::sole();
        $this->assertSame('Borrowed', $item->fresh()->availability);
        $this->assertSame('Borrowed', $loan->status);
        $this->assertStringStartsWith('ET-', $loan->transaction_number);
        Livewire::test(ManageBorrowingTransactions::class)->callAction(TestAction::make('edit')->table($loan),
            ['equipment_id' => $second->id, 'purpose' => 'Updated project'])->assertHasNoFormErrors()->assertNotified();
        $this->assertSame('Available', $item->fresh()->availability);
        $this->assertSame('Borrowed', $second->fresh()->availability);
        $this->assertSame($loan->transaction_number, $loan->fresh()->transaction_number);
        $this->assertSame('Updated project', $loan->fresh()->purpose);
        Livewire::test(ManageBorrowingTransactions::class)->callAction(TestAction::make('delete')->table($loan))->assertNotified();
        $this->assertModelMissing($loan);
        $this->assertSame('Available', $second->fresh()->availability);
    }

    #[TestWith(['Damaged', 'Under Maintenance'])]
    #[TestWith(['Fair', 'Available'])]
    public function test_return_action_records_condition_and_protects_history(string $condition, string $availability): void
    {
        $this->signIn();
        $loan = app(BorrowingService::class)->save(BorrowingTransaction::factory()->raw());
        Livewire::test(ManageBorrowingTransactions::class)
            ->callAction(TestAction::make('returnEquipment')->table($loan), [
                'actual_return_date' => today()->toDateString(), 'return_condition' => $condition,
            ])->assertHasNoFormErrors()->assertNotified()
            ->assertActionHidden(TestAction::make('returnEquipment')->table($loan))
            ->assertActionHidden(TestAction::make('edit')->table($loan));
        $this->assertSame('Returned', $loan->fresh()->status);
        $this->assertSame($condition, $loan->fresh()->return_condition);
        $this->assertSame($availability, $loan->equipment->availability);
        $this->assertSame($condition, $loan->equipment->condition);
        Livewire::test(ManageUsers::class)->assertActionHidden(TestAction::make('delete')->table($loan->user));
        Livewire::test(ManageEquipment::class)->assertActionHidden(TestAction::make('delete')->table($loan->equipment));
        $this->expectException(ValidationException::class);
        app(BorrowingService::class)->returnEquipment($loan, today()->toDateString(), 'Excellent');
    }

    public function test_deleting_old_history_does_not_release_a_later_loan(): void
    {
        $service = app(BorrowingService::class);
        $data = BorrowingTransaction::factory()->raw();
        $first = $service->save($data);
        $service->returnEquipment($first, today()->toDateString(), 'Good');
        $next = $service->save($data);
        $this->assertNotSame($first->transaction_number, $next->transaction_number);
        $service->delete($first);
        $this->assertSame('Borrowed', $next->equipment->availability);
        $this->assertModelExists($next);
    }

    public function test_overdue_begins_after_the_due_day_and_ends_on_return(): void
    {
        $this->travelTo('2026-12-31 23:59:50');
        $desk = app(BorrowingService::class);
        $loan = $desk->save(BorrowingTransaction::factory()->raw(['expected_return_date' => '2026-12-31']));
        $this->assertSame('Borrowed', $loan->status);
        $this->travel(11)->seconds();
        $this->assertSame('Overdue', $loan->status);
        $this->assertSame(1, BorrowingTransaction::withStatus('Overdue')->count());
        $desk->returnEquipment($loan, '2027-01-01', 'Good');
        $this->assertSame('Returned', $loan->fresh()->status);
        $this->assertSame(0, BorrowingTransaction::withStatus('Overdue')->count());
    }

    #[TestWith(['Borrowed'])]
    #[TestWith(['Under Maintenance'])]
    public function test_unavailable_equipment_cannot_be_borrowed_or_swapped_in(string $availability): void
    {
        $desk = app(BorrowingService::class);
        $existing = $desk->save(BorrowingTransaction::factory()->raw());
        $data = BorrowingTransaction::factory()->raw();
        $item = Equipment::findOrFail($data['equipment_id']);
        if ($availability === 'Borrowed') {
            $desk->save($data);
        } else {
            $item->update(['availability' => 'Under Maintenance']);
        }
        foreach ([null, $existing] as $record) {
            try {
                $desk->save($data, $record);
                $this->fail('Expected an unavailable equipment error');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('equipment_id', $exception->errors());
            }
        }
        $this->assertSame($availability, $item->fresh()->availability);
        $this->assertSame('Borrowed', $existing->equipment->availability);
        $this->assertSame($existing->equipment_id, $existing->fresh()->equipment_id);
    }

    public function test_bad_form_dates_are_rejected_without_side_effects(): void
    {
        $this->signIn();
        $data = BorrowingTransaction::factory()->raw();
        $invalid = ['borrow_date' => today()->addDay()->toDateString(), 'expected_return_date' => today()->toDateString()];
        Livewire::test(ManageBorrowingTransactions::class)->callAction('create', $invalid + $data)
            ->assertHasFormErrors(['borrow_date', 'expected_return_date']);
        $this->assertDatabaseCount('borrowing_transactions', 0);
        $loan = app(BorrowingService::class)->save($data);
        foreach ([today()->subDay(), today()->addDay()] as $date) {
            Livewire::test(ManageBorrowingTransactions::class)->callAction(TestAction::make('returnEquipment')->table($loan),
                ['actual_return_date' => $date->toDateString(), 'return_condition' => 'Good'])
                ->assertHasFormErrors(['actual_return_date']);
        }
        $this->assertNull($loan->fresh()->actual_return_date);
        $this->assertSame('Borrowed', $loan->equipment->availability);
    }

    #[TestWith(['user'])]
    #[TestWith(['equipment'])]
    #[TestWith(['category'])]
    #[TestWith(['duplicate'])]
    public function test_database_rejects_orphans_and_duplicate_open_loans(string $operation): void
    {
        $loan = app(BorrowingService::class)->save(BorrowingTransaction::factory()->raw());
        $this->expectException(QueryException::class);
        match ($operation) {
            'user' => $loan->user->delete(),
            'category' => $loan->equipment->category->delete(),
            'equipment' => $loan->equipment->delete(),
            'duplicate' => DB::table('borrowing_transactions')->insert(['transaction_number' => 'DIFFERENT'] + $loan->only([
                'user_id', 'equipment_id', 'borrow_date', 'expected_return_date', 'purpose',
            ])),
        };
    }

    public function test_a_failed_item_update_rolls_back_checkout(): void
    {
        $data = BorrowingTransaction::factory()->raw();
        Equipment::updating(function (): void {
            throw ValidationException::withMessages(['availability' => 'Simulated failure']);
        });
        try {
            app(BorrowingService::class)->save($data);
            $this->fail('Expected an update failure');
        } catch (ValidationException $e) {
            $this->assertSame('Simulated failure', $e->getMessage());
        }
        $this->assertDatabaseCount('borrowing_transactions', 0);
        $this->assertSame('Available', Equipment::sole()->availability);
    }
}
