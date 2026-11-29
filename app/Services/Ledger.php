<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\Installment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Ledger
{
    public function create(User $owner, array $attributes): Debt
    {
        return DB::transaction(function () use ($owner, $attributes) {
            $debt = new Debt($attributes);
            $debt->user_id = $owner->id;
            $debt->save();
            $count = (int) $attributes['count'];
            $total = (int) $attributes['total'];
            $first = CarbonImmutable::parse($attributes['first_due']);
            $rows = [];
            for ($i = 0; $i < $count; $i++) {
                $rows[] = [
                    'id' => (string) Str::ulid(),
                    'debt_id' => $debt->id,
                    'number' => $i + 1,
                    'amount' => intdiv($total, $count) + ($i < $total % $count ? 1 : 0),
                    'due_on' => $first->addMonthsNoOverflow($i)->toDateString(),
                ];
            }
            foreach (array_chunk($rows, 100) as $batch) {
                Installment::insert($batch);
            }

            return $debt;
        });
    }
}
