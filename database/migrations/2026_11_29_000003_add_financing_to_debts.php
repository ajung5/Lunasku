<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->unsignedBigInteger('principal')->nullable();
            $table->unsignedBigInteger('monthly_installment')->nullable();
        });

        // Never infer principal or change existing installment/payment rows.
        DB::table('debts')->select('id')->orderBy('id')->chunkById(200, function ($debts) {
            $uniform = DB::table('installments')
                ->whereIn('debt_id', $debts->pluck('id'))
                ->select('debt_id')
                ->selectRaw('MIN(amount) AS monthly_amount')
                ->groupBy('debt_id')
                ->havingRaw('MIN(amount) = MAX(amount)')
                ->get();
            foreach ($uniform as $row) {
                DB::table('debts')->where('id', $row->debt_id)
                    ->update(['monthly_installment' => $row->monthly_amount]);
            }
        });
    }

    public function down(): void
    {
        if (DB::table('debts')->whereNotNull('principal')->exists()) {
            throw new RuntimeException('Backup data pembiayaan sebelum rollback migration ini.');
        }
        Schema::table('debts', function (Blueprint $table) {
            $table->dropColumn(['principal', 'monthly_installment']);
        });
    }
};
