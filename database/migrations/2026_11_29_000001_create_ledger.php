<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 12)->default('user')->index();
            $t->timestamp('temporary_until')->nullable();
            $t->unsignedInteger('auth_version')->default(1);
        });
        foreach (['categories', 'debt_types'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('name', 60)->unique();
            });
        }
        Schema::create('debts', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->foreignId('debt_type_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->string('creditor', 120);
            $t->string('channel', 8);
            $t->unsignedBigInteger('total');
            $t->timestamps();
            $t->index(['user_id', 'name']);
        });
        Schema::create('installments', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('debt_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('number');
            $t->date('due_on')->index();
            $t->unsignedBigInteger('amount');
            $t->unique(['debt_id', 'number']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->foreignUlid('installment_id')->unique()->constrained()->restrictOnDelete();
            $t->date('paid_on')->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['payments', 'installments', 'debts', 'debt_types', 'categories'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['role']);
            $t->dropColumn(['role', 'temporary_until', 'auth_version']);
        });
    }
};
