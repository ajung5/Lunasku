<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['categories', 'debt_types'] as $name) {
            Schema::table($name, function (Blueprint $t) use ($name) {
                $t->dropUnique($name . '_name_unique');
                $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
                $t->unique(['user_id', 'name']);
            });
        }
        Schema::create('creditors', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $t->unique(['user_id', 'name']);
        });
        Schema::table('debts', function (Blueprint $t) {
            $t->foreignId('creditor_id')->nullable()->constrained()->restrictOnDelete();
        });
        DB::table('debts')
            ->orderBy('id')
            ->chunk(100, function ($rows) {
                foreach ($rows as $row) {
                    $match = ['user_id' => $row->user_id, 'name' => $row->creditor];
                    $id = DB::table('creditors')->where($match)->value('id');
                    $id ??= DB::table('creditors')->insertGetId($match);
                    DB::table('debts')
                        ->where('id', $row->id)
                        ->update(['creditor_id' => $id]);
                }
            });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi referensi pribadi memerlukan pemulihan backup untuk rollback agar data pengguna tetap utuh.',
        );
    }
};
