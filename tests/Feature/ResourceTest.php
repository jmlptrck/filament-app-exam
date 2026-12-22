<?php

namespace Tests\Feature;

use App\Filament\Resources\BorrowingTransactions\Pages\ManageBorrowingTransactions;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Equipment\Pages\ManageEquipment;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\BorrowingTransaction;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ResourceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function signIn(): User
    {
        $admin = User::factory()->create(['role' => 'Admin', 'is_active' => true]);
        $this->actingAs($admin);

        return $admin;
    }

    public function test_user_creation_password_changes_and_deletion(): void
    {
        $admin = $this->signIn();
        $data = ['name' => 'Rosa Alba', 'email' => 'rosa@example.test', 'password' => 'TestOnly789!', 'role' => 'Borrower', 'is_active' => true];
        Livewire::test(ManageUsers::class)->callAction('create', $data)->assertHasNoFormErrors()->assertNotified();
        $user = User::whereEmail($data['email'])->sole();
        $this->assertTrue(Hash::check($data['password'], $user->password));
        Livewire::test(ManageUsers::class)
            ->assertActionHidden(TestAction::make('delete')->table($admin))
            ->mountAction(TestAction::make('edit')->table($admin))
            ->assertFormFieldDisabled('role')->assertFormFieldDisabled('is_active')->assertDontSee($admin->password, false);
        Livewire::test(ManageUsers::class)
            ->callAction(TestAction::make('edit')->table($user), ['name' => 'Rosa Lim'])->assertHasNoFormErrors();
        $this->assertSame('Rosa Lim', $user->fresh()->name);
        $this->assertSame($user->password, $user->fresh()->password);
        Livewire::test(ManageUsers::class)
            ->callAction(TestAction::make('edit')->table($user), ['change_password' => true, 'password' => 'RenewedPass789'])
            ->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('RenewedPass789', $user->fresh()->password));
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('delete')->table($user))->assertNotified();
        $this->assertModelMissing($user);
    }

    public function test_invalid_email_duplicate_email_and_weak_password_fail(): void
    {
        $admin = $this->signIn();
        Livewire::test(ManageUsers::class)->callAction('create', ['email' => 'bad', 'password' => '123'])
            ->assertHasFormErrors(['name' => 'required', 'email' => 'email', 'password'])->assertNotified();
        Livewire::test(ManageUsers::class)->callAction('create', ['email' => strtoupper($admin->email)])
            ->assertHasFormErrors(['email' => 'unique']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_native_inputs_and_adding_a_new_storage_location(): void
    {
        $admin = $this->signIn();
        Livewire::test(ManageUsers::class)->mountAction(TestAction::make('edit')->table($admin))
            ->assertFormFieldExists('name', fn ($field) => $field instanceof TextInput)
            ->assertFormFieldExists('change_password', fn ($field) => $field instanceof Checkbox)
            ->assertFormFieldExists('role', fn ($field) => $field instanceof Radio)
            ->assertFormFieldExists('is_active', fn ($field) => $field instanceof Toggle);
        Livewire::test(ManageEquipment::class)->mountAction('create')
            ->assertFormFieldExists('category_id', fn ($field) => $field instanceof Select)
            ->assertFormFieldExists('purchase_date', fn ($field) => $field instanceof DatePicker)
            ->assertFormFieldExists('description', fn ($field) => $field instanceof Textarea);

        Livewire::test(ManageCategories::class)->mountAction('create')
            ->fillForm(['name' => 'Media', 'code' => 'MED'])
            ->callAction(TestAction::make('createOption')->schemaComponent('storage_location'), ['location' => 'Studio 8'])
            ->assertHasNoFormErrors()->assertSet('mountedActions.0.data.storage_location', 'Studio 8')
            ->callMountedAction()->assertHasNoFormErrors();
        $this->assertSame('Studio 8', Category::sole()->storage_location);
    }

    public function test_category_and_item_crud_counts_restrictions_and_unique_codes(): void
    {
        $this->signIn();
        $category = ['name' => 'Robotics', 'code' => 'ROB', 'storage_location' => 'Lab C', 'description' => 'Robots'];
        Livewire::test(ManageCategories::class)->callAction('create', $category)->assertHasNoFormErrors();
        $group = Category::sole();
        Livewire::test(ManageCategories::class)->callAction('create', $category)->assertHasFormErrors(['code' => 'unique']);
        Livewire::test(ManageCategories::class)->callAction(TestAction::make('edit')->table($group), ['name' => 'Robots'])->assertHasNoFormErrors();
        $this->assertSame('Robots', $group->fresh()->name);
        $data = Equipment::factory()->raw(['category_id' => $group->id]);
        Livewire::test(ManageEquipment::class)->callAction('create', $data)->assertHasNoFormErrors()->assertSee('Robots');
        $item = $group->equipment()->sole();
        Livewire::test(ManageCategories::class)->assertTableColumnStateSet('equipment_count', 1, $group)
            ->assertActionHidden(TestAction::make('delete')->table($group));
        Livewire::test(ManageEquipment::class)->callAction('create', $data)->assertHasFormErrors(['code' => 'unique', 'serial_number' => 'unique']);
        Livewire::test(ManageEquipment::class)->callAction(TestAction::make('edit')->table($item), ['availability' => 'Under Maintenance'])->assertHasNoFormErrors();
        $this->assertSame('Under Maintenance', $item->fresh()->availability);
        Livewire::test(ManageEquipment::class)->callAction(TestAction::make('delete')->table($item))->assertNotified();
        $this->assertModelMissing($item);
        Livewire::test(ManageCategories::class)->callAction(TestAction::make('delete')->table($group))->assertNotified();
        $this->assertModelMissing($group);
    }

    public function test_resources_display_required_columns_view_actions_and_relationship_choices(): void
    {
        $this->seed();
        $admin = User::where('role', 'Admin')->sole();
        $this->actingAs($admin);
        foreach ([
            [ManageUsers::class, $admin, 6],
            [ManageCategories::class, Category::first(), 6],
            [ManageEquipment::class, Equipment::first(), 8],
            [ManageBorrowingTransactions::class, BorrowingTransaction::latest('id')->first(), 8],
        ] as [$page, $record, $expected]) {
            $component = Livewire::test($page);
            $this->assertCount($expected, $component->instance()->getTable()->getVisibleColumns());
            $action = TestAction::make('view')->table($record);
            $component->mountAction($action)->assertActionMounted($action)->assertDontSee($admin->password, false);
        }

        Livewire::test(ManageBorrowingTransactions::class)->mountAction('create')
            ->assertFormFieldExists('equipment_id', fn (Select $select) => count($select->getOptions()) === 12
                && ! isset($select->getOptions()[10]) && ! isset($select->getOptions()[8]))
            ->assertFormFieldExists('user_id', fn (Select $select) => count($select->getOptions()) === 10
                && ! isset($select->getOptions()[$admin->id]));
        Livewire::test(ManageEquipment::class)->mountAction('create')
            ->assertFormFieldExists('category_id', fn (Select $select) => count($select->getOptions()) === 5);
    }

    public function test_search_sort_filters_and_pagination(): void
    {
        $this->seed();
        $this->actingAs(User::where('role', 'Admin')->sole());
        Livewire::test(ManageEquipment::class)->sortTable('code', 'desc')
            ->assertCanSeeTableRecords(Equipment::orderByDesc('code')->limit(10)->get(), inOrder: true)
            ->call('gotoPage', 2)->assertCanSeeTableRecords(Equipment::orderBy('code')->limit(10)->get())
            ->filterTable('category', Category::whereCode('AUD')->sole()->id)
            ->filterTable('availability', 'Under Maintenance')->filterTable('condition', 'Damaged')
            ->assertCountTableRecords(1)->assertSee('AUD-004');
        Livewire::test(ManageCategories::class)->searchTable('Networking')->assertCountTableRecords(1)->assertSee('Network Lab');
        Livewire::test(ManageBorrowingTransactions::class)->filterTable('status', 'Overdue')->assertCountTableRecords(2)
            ->searchTable('Nico')->assertCountTableRecords(1)->assertSee('Document camera');
        Livewire::test(ManageUsers::class)->filterTable('role', 'Admin')->assertCountTableRecords(1)->assertSee('Mara Villanueva');
    }

    public function test_canceling_a_delete_confirmation_preserves_the_record(): void
    {
        $this->signIn();
        $category = Category::factory()->create();
        $delete = TestAction::make('delete')->table($category);
        Livewire::test(ManageCategories::class)->mountAction($delete)
            ->assertActionMounted($delete)->unmountAction()->assertActionNotMounted($delete);
        $this->assertModelExists($category);
    }
}
