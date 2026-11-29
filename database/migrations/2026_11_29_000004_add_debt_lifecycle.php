<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->softDeletes();
            $table->timestamp('archived_at')->nullable();
            $table->index(['user_id', 'deleted_at', 'archived_at']);
        });
        Schema::create('debt_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->ulid('debt_id'); // deliberately no FK: retain audit after permanent deletion
            $table->string('debt_name', 100);
            $table->string('action', 40);
            $table->text('reason')->nullable();
            $table->json('before_state')->nullable();
            $table->json('after_state')->nullable();
            $table->timestamp('created_at');
            $table->index(['user_id', 'id']);
            $table->index(['user_id', 'debt_id']);
        });
    }

    public function down(): void
    {
        // A destructive rollback would discard the audit history and resurrect deleted debts.
        throw new RuntimeException('Rollback lifecycle memerlukan pemulihan backup database.');
    }
};
