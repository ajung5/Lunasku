<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\Installment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DebtLifecycle
{
    public static function locked(User $owner, string $id, bool $trashed = false): Debt
    {
        $query = $trashed ? Debt::onlyTrashed() : Debt::query();
        return $query->where('user_id', $owner->id)->lockForUpdate()->findOrFail($id);
    }

    public static function reject(string $message, string $field = 'lifecycle'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    public static function active(Debt $debt): void
    {
        if ($debt->archived_at !== null) {
            self::reject('Keluarkan hutang dari arsip sebelum melakukan perubahan.');
        }
    }

    public static function hasPayments(Debt $debt): bool
    {
        return $debt->installments()->has('payment')->exists();
    }

    public static function snapshot(Debt $debt, bool $schedule = false): array
    {
        $state = $debt->only(['name', 'creditor', 'creditor_id', 'channel', 'category_id', 'debt_type_id', 'principal', 'monthly_installment', 'total', 'archived_at', 'deleted_at']);
        $state['tenor'] = $debt->installments()->count();
        $state['first_due'] = $debt->installments()->orderBy('number')->first()?->due_on->toDateString();
        if ($schedule) {
            $state['schedule'] = $debt->installments()->orderBy('number')->get()->map(fn ($row) => [
                'id' => $row->id, 'number' => $row->number, 'amount' => $row->amount,
                'due_on' => $row->due_on->toDateString(),
            ])->all();
        }
        return $state;
    }

    public static function record(Debt $debt, string $action, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        DB::table('debt_audits')->insert([
            'user_id' => $debt->user_id, 'debt_id' => $debt->id, 'debt_name' => $debt->name,
            'action' => $action, 'reason' => $reason,
            'before_state' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'after_state' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }

    public static function paymentState(Installment $item, $payment): array
    {
        return ['installment_id' => $item->id, 'number' => $item->number, 'amount' => $item->amount,
            'due_on' => $item->due_on->toDateString(), 'payment_id' => $payment->id,
            'paid_on' => $payment->paid_on->toDateString()];
    }

    public function rebuild(Debt $debt, int $monthly, int $count, string $firstDue): void
    {
        // Caller holds the debt lock and has validated values, including the principal.
        if (self::hasPayments($debt)) {
            self::reject('Jadwal tidak dapat diubah setelah ada pembayaran.', 'schedule_mode');
        }
        $debt->installments()->delete();
        $first = CarbonImmutable::parse($firstDue);
        $rows = [];
        for ($i = 0; $i < $count; $i++) {
            $rows[] = ['id' => (string) Str::ulid(), 'debt_id' => $debt->id,
                'number' => $i + 1, 'amount' => $monthly,
                'due_on' => $first->addMonthsNoOverflow($i)->toDateString()];
        }
        foreach (array_chunk($rows, 100) as $batch) {
            Installment::insert($batch);
        }
    }
}
