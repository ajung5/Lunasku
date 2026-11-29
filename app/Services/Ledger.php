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
            $count = (int) $attributes['count'];
            if ($count < 1 || $count > 360) {
                throw new \InvalidArgumentException('Tenor tidak valid.');
            }
            if (array_key_exists('principal', $attributes) || array_key_exists('monthly_installment', $attributes)) {
                $principal = (int) ($attributes['principal'] ?? 0);
                $monthly = (int) ($attributes['monthly_installment'] ?? 0);
                if ($principal < 1 || $monthly < 1 || $monthly > intdiv(999999999999, $count)) {
                    throw new \InvalidArgumentException('Nominal pembiayaan tidak valid.');
                }
                $total = $monthly * $count;
                if ($total < $principal) {
                    throw new \InvalidArgumentException('Total cicilan kurang dari plafond.');
                }
                $attributes['total'] = $total;
            } else {
                // Legacy internal callers/fixtures; never accepted by the new HTTP form.
                $total = (int) $attributes['total'];
                if ($total < $count || $total > 999999999999) {
                    throw new \InvalidArgumentException('Total cicilan lama tidak valid.');
                }
                $attributes['monthly_installment'] = $total % $count === 0 ? intdiv($total, $count) : null;
            }
            $debt = new Debt($attributes);
            $debt->user_id = $owner->id;
            $debt->save();
            // Schedule uses the server-calculated total above.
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

            DebtLifecycle::record($debt, 'debt_created', null, DebtLifecycle::snapshot($debt, true));

            return $debt;
        });
    }
}
