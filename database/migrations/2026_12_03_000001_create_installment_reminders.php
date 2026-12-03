<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('installment_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('installment_id')->constrained()->cascadeOnDelete();
            $table->date('due_on');
            $table->unsignedTinyInteger('days_before');
            $table->timestamp('claimed_at');
            $table->timestamp('sent_at')->nullable();
            $table->unique(['installment_id', 'due_on', 'days_before'], 'installment_reminder_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_reminders');
    }
};
