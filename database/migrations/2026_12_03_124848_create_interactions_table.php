<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interactions', function (Blueprint $table) {
            $table->id();

            // Foreign key: interactions.customer_id -> customers.id.
            // MySQL refuses a customer_id that doesn't exist, and deleting a
            // customer deletes their interactions too (cascade).
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();

            // Who logged it. Keep the history if the staff account is removed.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('type', 20);           // call, email, meeting, whatsapp (App\Enums\InteractionType)
            $table->dateTime('occurred_at');      // when the call/meeting happened
            $table->text('notes');

            $table->date('follow_up_on')->nullable();         // "call back on ..."
            $table->timestamp('follow_up_done_at')->nullable(); // null = still pending

            $table->timestamps();

            // Composite index: "this customer's interactions, newest first" (the timeline)
            // uses both columns, in this order.
            $table->index(['customer_id', 'occurred_at']);
            // "Which follow-ups are due?" for the dashboard and the follow-ups filter.
            $table->index(['follow_up_done_at', 'follow_up_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interactions');
    }
};
