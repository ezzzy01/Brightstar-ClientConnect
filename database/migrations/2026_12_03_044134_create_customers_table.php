<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->index();         // index: list is sorted and searched by name
            $table->string('email')->nullable()->unique(); // unique also creates an index; NULLs are allowed many times
            $table->string('id_number', 20)->nullable()->unique(); // MyKad or passport number
            $table->string('phone', 20)->index();          // staff often look a customer up by phone
            $table->text('address')->nullable();
            $table->text('notes')->nullable();

            // Which staff member added the customer. If that user is deleted,
            // keep the customer and just clear this field.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();                          // created_at, updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
