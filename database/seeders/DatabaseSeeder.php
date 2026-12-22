<?php

namespace Database\Seeders;

use App\Models\BorrowingTransaction;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use App\Services\BorrowingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(BorrowingService $desk): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Sample accounts are for local development and testing only.');
        }

        DB::transaction(function () use ($desk): void {
            if (User::exists() || Category::exists() || Equipment::exists() || BorrowingTransaction::exists()) {
                throw new RuntimeException('EquipTrack demo data requires empty application tables. Existing data was preserved.');
            }

            User::create([
                'name' => 'Mara Villanueva', 'email' => 'admin@equiptrack.test',
                'password' => 'Campus!Desk85', 'contact_number' => '09170001000',
                'role' => 'Admin', 'is_active' => true,
            ]);

            $names = ['Nico Ramos', 'Bea Lim', 'Justin Cruz', 'Mae Santos', 'Carlo Tan',
                'Tala Reyes', 'Jose Rivera', 'Sofia Ong', 'Lian Garcia', 'Paolo Flores'];
            $borrowers = [];
            foreach ($names as $index => $name) {
                $borrowers[] = User::create([
                    'name' => $name, 'email' => Str::slug($name, '.').'@example.test',
                    'contact_number' => sprintf('091700010%02d', $index + 1),
                    'role' => 'Borrower', 'password' => Str::password(24),
                ]);
            }

            $catalog = [
                'COM' => ['Computers', 'IT Lab 1', 'Portable computers for lab and field work.', [
                    ['Design laptop', 'Lenovo', 'ThinkPad T14'], ['Lab laptop', 'Dell', 'Latitude 5440'],
                    ['Field tablet', 'Samsung', 'Galaxy Tab S9'], ['Coding laptop', 'Acer', 'Swift Go 14'],
                ]],
                'AUD' => ['Audio Equipment', 'Media Room', 'Recording and live sound kits.', [
                    ['Vocal microphone', 'Shure', 'SM58'], ['Portable recorder', 'Zoom', 'H5'],
                    ['PA speaker', 'JBL', 'EON710'], ['Audio interface', 'Focusrite', 'Scarlett Solo'],
                ]],
                'VIS' => ['Visual Equipment', 'AV Office', 'Photography and presentation equipment.', [
                    ['LCD projector', 'Epson', 'EB-X49'], ['Mirrorless camera', 'Canon', 'EOS R50'],
                    ['Document camera', 'IPEVO', 'V4K'], ['Video camera', 'Sony', 'ZV-1'],
                ]],
                'NET' => ['Networking Equipment', 'Network Lab', 'Training equipment for networking classes.', [
                    ['Wireless router', 'TP-Link', 'Archer AX55'], ['Managed switch', 'Cisco', 'CBS250'],
                    ['Access point', 'Ubiquiti', 'U6 Lite'], ['Cable tester', 'Klein', 'VDV526'],
                ]],
                'ACC' => ['Computer Accessories', 'Library Desk', 'Peripherals for student projects.', [
                    ['Drawing tablet', 'Wacom', 'Intuos S'], ['USB-C hub', 'Anker', '555'],
                    ['Webcam', 'Logitech', 'C920'], ['Presenter remote', 'Logitech', 'R400'],
                ]],
            ];

            $items = [];
            foreach ($catalog as $code => [$name, $location, $description, $models]) {
                $category = Category::create(compact('name', 'code', 'description') + ['storage_location' => $location]);
                foreach ($models as $i => [$name, $brand, $model]) {
                    $tag = sprintf('%s-%03d', $code, $i + 1);
                    $items[] = $category->equipment()->create(compact('name', 'brand', 'model') + [
                        'code' => $tag, 'serial_number' => 'CAMP-24-'.$tag,
                        'purchase_date' => today()->subYears(2)->addDays(count($items))->toDateString(),
                        'condition' => ['Good', 'Excellent', 'Good', 'Fair'][$i],
                        'availability' => $tag === 'ACC-004' ? 'Under Maintenance' : 'Available',
                        'description' => $name.' with protective case and inventory label.',
                    ]);
                }
            }

            $purposes = ['UI design workshop', 'Thesis demonstration', 'Field survey', 'Programming contest',
                'Choir rehearsal', 'Oral history interview', 'Orientation program', 'Podcast recording',
                'Capstone defense', 'Student council photos', 'Science demonstration', 'Campus tour video',
                'Network simulation', 'VLAN workshop', 'Wireless survey'];
            foreach ([150, 124, 102, 88, 65, 48, 32, 21, 15, 11, 8, 4, 3, 2, 0] as $i => $days) {
                $start = today()->subDays($days);
                $loan = $desk->save([
                    'user_id' => $borrowers[$i % 10]->id, 'equipment_id' => $items[$i]->id,
                    'borrow_date' => $start->toDateString(),
                    'expected_return_date' => $start->copy()->addDays(7)->toDateString(),
                    'purpose' => $purposes[$i],
                ]);
                if ($i < 9) {
                    $desk->returnEquipment($loan, $start->copy()->addDays(5)->toDateString(), $i === 7 ? 'Damaged' : 'Good');
                }
            }
        });
    }
}
