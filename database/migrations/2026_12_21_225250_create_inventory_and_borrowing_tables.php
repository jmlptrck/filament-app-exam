<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->collation('NOCASE')->unique();
            $table->text('description')->nullable();
            $table->string('storage_location');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->collation('NOCASE')->unique();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('brand');
            $table->string('model');
            $table->string('serial_number')->collation('NOCASE')->unique();
            $table->date('purchase_date');
            $table->enum('condition', ['Excellent', 'Good', 'Fair', 'Damaged']);
            $table->enum('availability', ['Available', 'Borrowed', 'Under Maintenance'])->default('Available');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('borrowing_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $table->date('borrow_date')->index();
            $table->date('expected_return_date')->index();
            $table->date('actual_return_date')->nullable();
            $table->text('purpose');
            $table->enum('return_condition', ['Excellent', 'Good', 'Fair', 'Damaged'])->nullable();
            $table->timestamps();
        });

        // Closed loans remain in history, but only one open loan can exist per item.
        DB::statement('CREATE UNIQUE INDEX one_open_loan ON borrowing_transactions (equipment_id) WHERE actual_return_date IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('borrowing_transactions');
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('categories');
    }
};
