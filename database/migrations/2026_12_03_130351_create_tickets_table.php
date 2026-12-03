<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description');
            $table->string('status', 20)->default('open');     // App\Enums\TicketStatus
            $table->string('priority', 10)->default('medium'); // App\Enums\TicketPriority

            // Two foreign keys to the same users table, so the column names say which is which.
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); // null = unassigned
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('resolved_at')->nullable(); // set when status becomes resolved/closed
            $table->timestamps();                         // created_at = "created date and time" in the brief

            // The ticket list is almost always filtered by status, then by who it's assigned to.
            $table->index(['status', 'priority']);
            $table->index(['assigned_to', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
