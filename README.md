# EquipTrack – Campus Equipment Borrowing Management System

EquipTrack gives a campus equipment desk a register of physical items, a checkout and return log, and a dashboard for follow-up. Its objectives are to prevent conflicting loans, identify overdue items, route damage to maintenance, and retain the borrower and inventory history needed for accountability.

## Start this configured copy

From PowerShell, run these commands if the development server is stopped.

```powershell
Set-Location D:\Code\PHP\equiptrack
php artisan serve --host=127.0.0.1 --port=8015
```

Open [EquipTrack](http://127.0.0.1:8015/admin). The root URL also redirects to the panel. Keep the terminal open while using the server. Press Ctrl+C to stop it.

| Local development login | Value |
| --- | --- |
| Email | `admin@equiptrack.test` |
| Password | `Campus!Desk85` |

These credentials belong to the fictional demo. Before sharing the running instance, change the password under **Administration → Users → Edit → Change password**. Keep the application local. Only active administrators may sign in. Public registration is off.

## Requirements

- PHP 8.5 with SQLite, PDO SQLite, intl, mbstring, cURL, OpenSSL, DOM, XML, fileinfo and ZIP. Use `composer check-platform-reqs` for the complete installed dependency list.
- Composer 2 and a writable project directory. PHP must be able to write to `database`, `storage` and `bootstrap/cache`.
- The lock file selects Laravel 13.48.0, Filament 5.12.7 and Livewire 4.4.13. The panel uses Filament's published assets and local fonts. No Node build, MySQL server or queue worker is needed for the panel.
- Windows with Laravel Herd or a PHP CLI on PATH. Use a modern browser with cookies and JavaScript enabled.

## Installation in a new checkout

Run these commands from the fresh project directory. Skip this section for the configured copy above. Leave existing environment files and databases in place.

```powershell
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
if (-not (Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite
}
php artisan migrate
php artisan filament:assets
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8015
```

The example environment uses `DB_CONNECTION=sqlite` and leaves `DB_DATABASE` unset. Laravel resolves `database/database.sqlite` inside this project. Foreign keys are enabled. Sessions and cache use this database. The seeder runs only in local or testing environments and refuses to add data to populated application tables. Use `php artisan migrate` alone for later schema updates. Never regenerate a working key or reset a populated database as a routine setup step.

**Herd option.** Start Herd Desktop with PHP 8.5. If the parent directory is already parked, open [equiptrack.test](http://equiptrack.test/admin). Otherwise use Herd's site linking feature on the `equiptrack` folder. Use the site URL shown by Herd for `APP_URL`, run `php artisan config:clear` and stay on that hostname during the session. The web root must be `public`. Use HTTPS in the URL if the site is secured.

## Using the panel

| Area | What staff can do | Native inputs |
| --- | --- | --- |
| Equipment Categories | Classify items, reuse a room or add one with **+**, and see the item count. An inactive category is hidden for new items. | TextInput, Select, Textarea, Toggle |
| Equipment | Register one physical item per code and serial number. Filter by category, condition or availability. | TextInput, Select, DatePicker, Radio, Textarea |
| Borrowing Transactions | Check out an item, correct an open loan, filter by status or borrower, and record returns. | Select, DatePicker, Textarea, TextInput for the read-only reference, Radio on return |
| Users | Manage borrowers and administrators. A password change is optional on edit. | TextInput, Radio, Toggle, Checkbox |

Click a row or its eye icon to view details. The pencil edits and the trash icon asks for confirmation. A missing action indicates a protected record. Search, sortable headings, filters, pagination and the column menu are available on each resource. Scroll a wide table horizontally on a phone. Optional columns include IDs and timestamps.

1. Select **Borrowing Transactions → Borrow equipment**. Choose an active borrower and an available item by name and inventory code. Enter the dates and purpose.
2. The due date may equal the checkout date. At midnight after the due date, an open loan becomes overdue in Asia/Singapore. The list shows the final eight characters of the reference. Hover or open the record for the full number.
3. Click **Return Equipment**. Enter the actual date and condition. Damage triggers maintenance. After repair, edit the equipment and set both its condition and availability.
4. Returned loans are closed to edits. Use deletion only to correct an erroneous entry. Deleting an open loan releases its item. Removing a closed entry leaves current availability unchanged. Category deletion requires zero items. Users and equipment with loan history are protected. Administrators cannot delete, demote or deactivate themselves.

The dashboard counts every borrower account and physical item. Borrowed totals include overdue items. The charts show availability and six calendar months of borrowing. The recent table shows the latest five checkouts. The initial sample has one administrator, ten borrowers, five categories, twenty items and fifteen transactions. At seeding there are twelve available, six borrowed and two under maintenance. Nine loans are returned and two open loans are overdue. Overdue counts change with time.

## Relationships and code

`Category` has many `Equipment` records. Each item belongs to a category. Both `User` and `Equipment` have many `BorrowingTransaction` records, each of which belongs to one user and one item. Refer to [PROJECT_EXPLANATION.md](PROJECT_EXPLANATION.md) for the diagram and walkthrough. All checkout, edit, return and deletion code should use `app/Services/BorrowingService.php` so both sides change in one database transaction.

## Commands and verification

The project began with `composer create-project laravel/laravel equiptrack "13.*" --no-install --no-scripts`, `composer require "filament/filament:~5.0" --no-update`, `composer require laravel/boost --dev` and `php artisan filament:install --panels`. Artisan generated models, the inventory migration, simple resources with separate schemas and tables, widgets and PHPUnit test classes. Use the lock file to reproduce the installation.

```powershell
php -v
php --ri curl
composer check-platform-reqs
php artisan db:show
php artisan migrate:status
php artisan route:list --path=admin
php artisan config:clear
php artisan test --compact
```

`phpunit.xml` forces an isolated in-memory SQLite database. The suite covers access, CRUD, input types, table columns, filtering, relationships, constraints, date boundaries, transaction rollback and dashboard data. The manual Chrome check used a separate seeded SQLite file, opened each resource, checked login, charts and logout, and submitted a return.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| Login loops or session expires | Use a single hostname and scheme. Verify `APP_URL`, cookies, a stable `APP_KEY` and the sessions migration. Run `php artisan config:clear` and reload the login page. Keep CSRF protection enabled. |
| Missing styles, Livewire errors or missing assets | Run `php artisan filament:assets`. Check that the site serves `public` and inspect failed requests in the browser. |
| SQLite missing or locked | Check `php artisan db:show` and `php -m`. Confirm the directory is writable and close any editor holding a write transaction. |
| Duplicate sample data warning | The demonstration tables already contain records. Sign in with the existing account. Seeding is for an empty installation. |
| PHP startup or cURL warning | Compare `Get-Command php`, `php --ini`, `php -v` and `php --ri curl`. Select the intended Herd PHP version and check for duplicate extension entries or mismatched PHP files. |
| Other error | Inspect `storage/logs/laravel.log` and the browser Network and Console tabs. If port 8015 is busy, choose a free port and update `APP_URL` accordingly. |
#   f i l a m e n t - a p p - e x a m  
 