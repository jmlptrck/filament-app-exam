<?php

namespace Tests\Feature;

use App\Models\User;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['delete'])]
    #[TestWith(['demote'])]
    #[TestWith(['deactivate'])]
    public function test_administrator_cannot_remove_their_own_access(string $attempt): void
    {
        $admin = User::factory()->create(['role' => 'Admin', 'is_active' => true]);
        $this->actingAs($admin);
        try {
            match ($attempt) {
                'delete' => $admin->delete(),
                'demote' => $admin->update(['role' => 'Borrower']),
                'deactivate' => $admin->update(['is_active' => false]),
            };
            $this->fail('The administrator lost access');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('own', $exception->getMessage());
        }
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'Admin', 'is_active' => true]);
    }

    public function test_admin_can_log_in_visit_all_resources_and_log_out(): void
    {
        $admin = User::factory()->create(['role' => 'Admin', 'is_active' => true]);
        Livewire::test(Login::class)->fillForm(['email' => $admin->email, 'password' => 'password'])
            ->call('authenticate')->assertHasNoFormErrors()->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSeeInOrder(['Inventory Management', 'Equipment Categories', 'Transaction Management', 'Administration']);
        foreach (['categories', 'equipment', 'borrowing-transactions', 'users'] as $path) {
            $this->get('/admin/'.$path)->assertOk()->assertDontSee($admin->password, false);
        }
        $this->post('/admin/logout')->assertRedirect();
        $this->assertGuest();
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    #[TestWith(['Admin', true, 'wrong'])]
    #[TestWith(['Admin', false, 'password'])]
    #[TestWith(['Borrower', true, 'password'])]
    public function test_denied_sign_in_displays_a_field_error_and_keeps_email(string $role, bool $active, string $password): void
    {
        $user = User::factory()->create(['role' => $role, 'is_active' => $active]);
        Livewire::test(Login::class)->fillForm(['email' => $user->email, 'password' => $password])
            ->call('authenticate')->assertHasFormErrors(['email'])->assertSet('data.email', $user->email);
        $this->assertGuest();
    }

    #[TestWith(['Admin', false])]
    #[TestWith(['Borrower', true])]
    public function test_an_existing_session_cannot_bypass_access_checks(string $role, bool $active): void
    {
        $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => $active]))
            ->get('/admin/users')->assertForbidden();
    }
}
