# How EquipTrack works

Imagine a student bringing a laptop to the campus desk. A staff member needs to know which specific laptop it is, who borrowed it, when it is due, and whether it is safe to lend again. EquipTrack connects those questions through four records.

## Laravel, Filament and Livewire

**Laravel** is the PHP framework. It receives web requests, runs validation, maintains login sessions and communicates with SQLite. The entry route in `routes/web.php` sends visitors to `/admin`.

**Filament** is the administrative interface built on Laravel. It provides the login page, dashboard, sidebar, forms, tables, actions and notifications. **Livewire** sends changes from the browser to PHP and updates the relevant parts of a page. For example, when an administrator filters the equipment table, the browser can update the results without reloading the whole page.

A **resource** describes how to manage a type of record. Start with `app/Filament/Resources/Equipment/EquipmentResource.php`. It selects the model and sidebar group and connects three parts.

- `Pages/ManageEquipment.php` opens the list and supplies the Create button.
- `Schemas/EquipmentForm.php` defines fields, labels, choices and validation.
- `Tables/EquipmentTable.php` defines the columns, filters, row actions and sorting.

The other three resource directories follow the same organization. All four use Filament's simple resource pattern. The view, create and edit forms open in dialogs, so each resource needs only one list route.

## Models, migrations and relationships

A **model** is a PHP class representing data in a table. One `Equipment` object represents one physical asset. Two identical laptop models need separate equipment codes and serial numbers.

A **migration** is a versioned change to the database structure. Laravel runs outstanding migrations with `php artisan migrate`. The users migration adds contact number, role and active status to Laravel's users table. The inventory migration creates the other three business tables, foreign keys and the open-loan index. A **seeder** creates example records. See `database/seeders/DatabaseSeeder.php`.

**Eloquent** is Laravel's object-relational mapper. A foreign key stores the ID of another row. A relationship tells Eloquent how to retrieve that row. The following diagram focuses on the business data. Each table also has creation and update timestamps. Authentication support columns and framework tables are omitted.

```mermaid
erDiagram
    CATEGORIES ||--o{ EQUIPMENT : classifies
    USERS ||--o{ BORROWING_TRANSACTIONS : borrows
    EQUIPMENT ||--o{ BORROWING_TRANSACTIONS : appears_in

    USERS {
        int id PK
        string name
        string email UK
        string password
        string contact_number
        string role
        boolean is_active
    }
    CATEGORIES {
        int id PK
        string name
        string code UK
        string storage_location
        text description
        boolean is_active
    }
    EQUIPMENT {
        int id PK
        string name
        string code UK
        int category_id FK
        string brand
        string model
        string serial_number UK
        date purchase_date
        string condition
        string availability
        text description
    }
    BORROWING_TRANSACTIONS {
        int id PK
        string transaction_number UK
        int user_id FK
        int equipment_id FK
        date borrow_date
        date expected_return_date
        date actual_return_date
        text purpose
        string return_condition
    }
```

Read `||--o{` as “one on the left can have zero or many on the right.” A loan has exactly one user and one item. A missing actual return date means the loan is open. The display field `status` is calculated from dates, so there is no stored status column to become stale.

| Model in `app/Models` | Relationship | Meaning |
| --- | --- | --- |
| Category | `equipment()` uses `hasMany` | List all physical items in this category. |
| Equipment | `category()` uses `belongsTo` | Find the item's category. |
| Equipment | `borrowingTransactions()` uses `hasMany` | Find the item's loan history. |
| User | `borrowingTransactions()` uses `hasMany` | Find the person's transactions. |
| BorrowingTransaction | `user()` and `equipment()` use `belongsTo` | Find who borrowed which item. |

For example, `$loan->equipment->category->name` follows two links. Filament's `relationship('equipment', 'name')` dropdown displays the name and saves the selected ID. The table column `user.name` displays the borrower's name. The category table counts related items with `counts('equipment')`. Restrictive foreign keys prevent deletion of the parent of an existing record.

## CRUD and form components

| Operation | Example |
| --- | --- |
| Create | Register a laptop. Filament validates the submitted fields and Eloquent inserts the row. |
| Read | Search for its code and use the eye icon to see its details. |
| Update | Change the storage category, or correct an open loan. Saving writes the changes. |
| Delete | Confirm the trash action on an unused item. Items with loan history keep their records. |

`required()` rejects missing values. `unique(ignoreRecord: true)` lets a record keep its own code when edited while rejecting a duplicate on another row. Database uniqueness also protects against conflicting submissions. Form errors appear on the page and successful actions send notifications.

| Filament input | What the user does |
| --- | --- |
| TextInput | Enter one line, such as a name, email, inventory code or masked password. |
| Select | Search for a related borrower or item, or select an existing storage room. The plus button can add a new room to the form. |
| Textarea | Enter several lines describing an item or the purpose of a loan. |
| DatePicker | Select the purchase, checkout, due or actual return date. |
| Toggle | Switch an account or category on or off. |
| Radio | Choose exactly one role or equipment condition. |
| Checkbox | Opt into changing a user's password during editing. This control itself is never saved to the database. |

## Authentication

`app/Providers/Filament/AdminPanelProvider.php` registers the admin panel with login, cookie and session middleware, request-forgery protection and authentication. `bootstrap/providers.php` loads that provider. Guest requests are sent to the login page. Filament checks email and password through Laravel and calls `User::canAccessPanel()`. This method requires both the Admin role and an active account. A borrower with a valid password still cannot use this panel.

Laravel's `hashed` cast handles password hashing. The model hides the password and remember token when serialized. No table includes them. A password must contain a letter and a number and be at least ten characters long. Edit forms leave the existing password alone until Change password is checked. The current administrator's role and active controls are disabled, the delete action is hidden and model events reject attempts to remove their own access.

The session cookie lets Laravel recover the authenticated session from SQLite between requests. Filament regenerates the session after login. Signing out ends access. An unsuccessful login displays a validation error and retains the email address.

## Following a loan from start to finish

The central file is `app/Services/BorrowingService.php`. A borrowing transaction is a business record. A database transaction is a way of committing several writes together. If one write fails, Laravel rolls back the others.

1. **Checkout.** The form lists active borrowers and available equipment. The service reads the current data again inside `DB::transaction()`. This matters if two people opened the form before either one saved it.
2. **Dates.** A checkout cannot be in the future, before purchase or before the previous return. The due date can be the same day or later. An item returned in the morning can be checked out again on that date.
3. **Save.** The model assigns a new ET-prefixed ULID. The service saves the loan and marks the item Borrowed. SQLite uses immediate transactions on PHP 8.5 and a partial unique index on `equipment_id` where `actual_return_date IS NULL`. The database rejects a second open loan for that item.
4. **Overdue.** If an item is due on May 6, its open loan is Borrowed through May 6 and Overdue on May 7. It still counts as borrowed equipment. `BorrowingTransaction::status()` handles the display and `withStatus()` handles equivalent queries.
5. **Correction.** Editing an open loan can move it to another available item. The previous item becomes Available in the same database transaction. Deleting an open loan also releases the item. Deleting a closed loan leaves current equipment status alone.
6. **Return.** The Return Equipment action records the actual date and condition. The date must be between checkout and today, inclusive. A damaged return goes to Under Maintenance. Other returns become Available. A closed loan shows Returned, cannot be returned twice and is closed to edits. Keep the history by using Return Equipment for normal returns.

When adding code later, route borrowing writes through `BorrowingService`. Direct SQL updates bypass the application's date and inventory rules.

## Dashboard

The dashboard discovers four native widgets under `app/Filament/Widgets`. `CampusStats` summarizes inventory, overdue loans and borrower accounts. `EquipmentAvailability` groups the inventory by availability. `MonthlyBorrowingActivity` uses SQLite to group checkouts by year and month and fills empty months with zero. `RecentBorrowings` orders by checkout date and then ID, showing five rows. No scheduler is needed to update overdue status.

## Where the academic requirements are met

| Requirement | Implementation | File Location | Verification Status |
| --- | --- | --- | --- |
| Filament 5 | Version 5.12.7, panel at `/admin` | `composer.lock` and `app/Providers/Filament/AdminPanelProvider.php` | Installed and loaded in Chrome |
| At least four resources | Users, Equipment Categories, Equipment, Borrowing Transactions | `app/Filament/Resources/*/*Resource.php` | All four routes and create dialogs opened |
| Users table resource | Existing Laravel users table with role, phone and active fields | `app/Filament/Resources/Users` and `app/Models/User.php` | User CRUD and access tests passed |
| At least four input types | Seven distinct native components | `app/Filament/Resources/*/Schemas` and the transaction return action | Component and form tests passed |
| At least five columns per resource | Six users, six category, eight equipment and eight loan columns visible by default | `app/Filament/Resources/*/Tables` | Visible column minimums tested |
| Relationships between resources | Three foreign keys with both directions represented in Eloquent | `app/Models` and `database/migrations` | Dropdowns, counts, related names and deletion restrictions tested |

## Technical reference and design choices

The reference workspace contained an outer `filament-app` with a student resource and a nested application with students and grades. Both lock Laravel 13.46.0, Filament 5.12.5 and Livewire 4.4.12, require PHP ^8.3 and use Composer packages such as Tinker, Pest and Boost. The outer environment selects MySQL and database sessions. The outer student form uses text fields even for a JSON course array. The nested version uses multiple selection, a student relationship dropdown, searchable relationship columns and a gender filter. Its grades foreign key cascades on physical student deletion.

Both providers enable registration and use the account and Filament information widgets. The outer app already uses emerald and the nested one uses pink. EquipTrack keeps the familiar resource, schema and table separation. It adds a custom inventory mark, slate and emerald styling, grouped navigation, record dialogs, restricted sign-in and query-driven widgets. Its SQLite schema, records, tests, environment and credentials were created independently. The borrowing history requires restricted foreign keys and explicit return handling.

## Practice questions for a demonstration

**Why is there no quantity field?** Each serial number represents a different physical unit. One laptop can be on loan while another of the same model is in the repair shop.

**Why use the users table for borrowers?** Identity and contact details are shared. The role and active flag decide who can sign in. This avoids duplicating a person's details on every loan.

**Why check availability twice?** A dropdown can become stale. The service checks again when saving, and the unique index enforces one open loan per item.

**What happens if the equipment update fails after saving a loan?** The enclosing database transaction rolls back the loan. `BorrowingTest` simulates this failure.

**Why can’t a category with items be deleted?** Each item needs a category. Reassign the items first or deactivate the category to stop selecting it for new items.

**How can I demonstrate the system safely?** Run `php artisan test --compact` to exercise isolated records. For a live walkthrough, check out an available item, find it in the Borrowed filter, return it as Damaged, then show its maintenance badge. This last walkthrough changes the demo database.
