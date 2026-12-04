<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Services\DebtLifecycle as Lifecycle;
use App\Services\References;
use App\Services\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebtLifecycleController extends Controller
{
    private function owned(Request $request, string $id): Debt
    {
        return Debt::where('user_id', $request->user()->id)->findOrFail($id);
    }

    public function edit(Request $request, string $debt)
    {
        $record = $this->owned($request, $debt);
        abort_if($record->archived_at !== null, 403);
        return view('debts.edit', [
            'debt' => $record, 'paid' => Lifecycle::hasPayments($record),
            'count' => $record->installments()->count(),
            'firstDue' => $record->installments()->orderBy('number')->first()?->due_on->toDateString(),
            'categories' => References::visible('categories')->orderBy('name')->get(),
            'types' => References::visible('debt_types')->orderBy('name')->get(),
            'creditors' => References::visible('creditors')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, string $debt, Lifecycle $lifecycle)
    {
        $record = DB::transaction(function () use ($request, $debt, $lifecycle) {
            $record = Lifecycle::locked($request->user(), $debt);
            Lifecycle::active($record);
            $paid = Lifecycle::hasPayments($record);
            $rebuild = $request->input('schedule_mode') === 'rebuild';
            if ($paid && ($rebuild || $request->hasAny(['count', 'monthly_installment', 'first_due']))) {
                Lifecycle::reject('Jadwal dikunci karena sudah ada pembayaran.', 'schedule_mode');
            }
            foreach (['principal', 'monthly_installment'] as $field) {
                $raw = $request->input($field);
                if (is_string($raw) && preg_match('/^(?:[0-9]+|[1-9][0-9]{0,2}(?:\.[0-9]{3})+)$/D', $raw)) {
                    $request->merge([$field => str_replace('.', '', $raw)]);
                }
            }
            $values = $request->validate([
                'name' => 'required|string|max:100', 'creditor_id' => 'required|integer|exists:creditors,id',
                'channel' => 'required|in:Online,Offline', 'category_id' => 'required|integer|exists:categories,id',
                'debt_type_id' => 'required|integer|exists:debt_types,id',
                'principal' => ($record->principal === null && !$rebuild ? 'nullable' : 'required').'|integer|min:1|max:999999999999',
                'schedule_mode' => 'required|in:keep,rebuild', 'reason' => 'nullable|string|max:500',
            ] + ($rebuild ? [
                'monthly_installment' => 'required|integer|min:1|max:999999999999',
                'count' => 'required|integer|min:1|max:360',
                'first_due' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9900-12-31',
            ] : []));
            foreach (['category_id' => 'categories', 'debt_type_id' => 'debt_types', 'creditor_id' => 'creditors'] as $field => $table) {
                if (!References::visible($table)->where('id', $values[$field])->exists()) {
                    Lifecycle::reject('Pilihan referensi tidak tersedia untuk akun Anda.', $field);
                }
            }
            $principal = isset($values['principal']) ? (int) $values['principal'] : null;
            $total = $rebuild ? (int) $values['monthly_installment'] * (int) $values['count'] : (int) $record->total;
            if ($total > 999999999999 || ($principal !== null && $principal > $total)) {
                Lifecycle::reject('Total cicilan harus minimal sebesar plafond dan maksimal Rp999.999.999.999.', $rebuild ? 'monthly_installment' : 'principal');
            }
            if ($paid && $principal !== ($record->principal === null ? null : (int) $record->principal) && !filled($values['reason'] ?? null)) {
                Lifecycle::reject('Alasan wajib diisi untuk koreksi plafond setelah pembayaran.', 'reason');
            }
            $before = Lifecycle::snapshot($record, true);
            $scheduleChanged = $rebuild && ((int) $values['monthly_installment'] !== (int) $record->monthly_installment
                || (int) $values['count'] !== $before['tenor'] || $values['first_due'] !== $before['first_due']);
            $record->fill([
                'name' => $values['name'], 'creditor_id' => $values['creditor_id'],
                'creditor' => References::visible('creditors')->where('id', $values['creditor_id'])->value('name'),
                'channel' => $values['channel'], 'category_id' => $values['category_id'],
                'debt_type_id' => $values['debt_type_id'], 'principal' => $principal,
            ]);
            if ($scheduleChanged) {
                $record->total = $total;
                $record->monthly_installment = (int) $values['monthly_installment'];
                $lifecycle->rebuild($record, (int) $values['monthly_installment'], (int) $values['count'], $values['first_due']);
            }
            $record->save();
            $after = Lifecycle::snapshot($record, true);
            if ($before != $after) {
                Lifecycle::record($record, $scheduleChanged ? 'schedule_updated' : 'debt_updated', $before, $after, $values['reason'] ?? null);
            }
            return $record;
        }, 3);
        return to_route('debts.show', $record)->with('status', 'Perubahan hutang tersimpan.');
    }

    public function trash(Request $request)
    {
        return $this->collection($request, true);
    }

    public function archiveList(Request $request)
    {
        return $this->collection($request, false);
    }

    private function collection(Request $request, bool $trash)
    {
        $query = $trash ? Debt::onlyTrashed() : Debt::whereNotNull('archived_at');
        $query->where('user_id', $request->user()->id)->withCount('installments');
        $rows = TableSort::apply($query, ['name' => 'name', 'total' => 'total', 'date' => $trash ? 'deleted_at' : 'archived_at'], 'date', 'desc')
            ->paginate(References::pageSize())->withQueryString();
        return view('debts.lifecycle-list', ['rows' => $rows, 'trash' => $trash]);
    }

    public function deleteConfirm(Request $request, string $debt)
    {
        $record = $this->owned($request, $debt);
        abort_if($record->archived_at !== null || Lifecycle::hasPayments($record), 403);
        return view('debts.delete-confirm', ['debt' => $record, 'count' => $record->installments()->count()]);
    }

    public function purgeConfirm(Request $request, string $debt)
    {
        $record = Debt::onlyTrashed()->where('user_id', $request->user()->id)->findOrFail($debt);
        abort_if(Lifecycle::hasPayments($record), 403);
        return view('debts.purge-confirm', ['debt' => $record]);
    }

    public function destroy(Request $request, string $debt)
    {
        $values = $request->validate(['confirm' => 'accepted', 'reason' => 'nullable|string|max:500']);
        DB::transaction(function () use ($request, $debt, $values) {
            $record = Lifecycle::locked($request->user(), $debt);
            Lifecycle::active($record);
            if (Lifecycle::hasPayments($record)) Lifecycle::reject('Hutang dengan pembayaran tidak boleh dihapus.');
            $before = Lifecycle::snapshot($record);
            $record->delete();
            Lifecycle::record($record, 'debt_deleted', $before, Lifecycle::snapshot($record), $values['reason'] ?? null);
        }, 3);
        return to_route('debts.index')->with('status', 'Hutang dipindahkan ke tempat sampah.');
    }

    public function restore(Request $request, string $debt)
    {
        DB::transaction(function () use ($request, $debt) {
            $record = Lifecycle::locked($request->user(), $debt, true);
            $before = Lifecycle::snapshot($record);
            $record->restore();
            Lifecycle::record($record, 'debt_restored', $before, Lifecycle::snapshot($record));
        }, 3);
        return to_route('debts.show', $debt)->with('status', 'Hutang dipulihkan.');
    }

    public function forceDelete(Request $request, string $debt)
    {
        $values = $request->validate(['confirmation' => 'required|in:HAPUS', 'reason' => 'required|string|max:500']);
        DB::transaction(function () use ($request, $debt, $values) {
            $record = Lifecycle::locked($request->user(), $debt, true);
            if (Lifecycle::hasPayments($record)) Lifecycle::reject('Hutang dengan pembayaran tidak boleh dihapus permanen.');
            Lifecycle::record($record, 'debt_purged', Lifecycle::snapshot($record, true), null, $values['reason']);
            $record->installments()->delete();
            $record->forceDelete();
        }, 3);
        return to_route('debts.trash')->with('status', 'Hutang dihapus permanen. Riwayat audit tetap tersimpan.');
    }

    public function archive(Request $request, string $debt)
    {
        DB::transaction(function () use ($request, $debt) {
            $record = Lifecycle::locked($request->user(), $debt);
            Lifecycle::active($record);
            if (!$record->installments()->exists() || $record->installments()->doesntHave('payment')->exists()) {
                Lifecycle::reject('Hanya hutang yang sudah lunas dapat diarsipkan.');
            }
            $before = Lifecycle::snapshot($record);
            $record->archived_at = now();
            $record->save();
            Lifecycle::record($record, 'debt_archived', $before, Lifecycle::snapshot($record));
        }, 3);
        return to_route('debts.archive')->with('status', 'Hutang diarsipkan. Riwayat pembayaran tetap dihitung.');
    }

    public function unarchive(Request $request, string $debt)
    {
        DB::transaction(function () use ($request, $debt) {
            $record = Lifecycle::locked($request->user(), $debt);
            if ($record->archived_at === null) Lifecycle::reject('Hutang tidak berada di arsip.');
            $before = Lifecycle::snapshot($record);
            $record->archived_at = null;
            $record->save();
            Lifecycle::record($record, 'debt_unarchived', $before, Lifecycle::snapshot($record));
        }, 3);
        return to_route('debts.show', $debt)->with('status', 'Hutang dikeluarkan dari arsip.');
    }

    public function correctPayment(Request $request, string $debt, string $installment, string $payment)
    {
        try {
            $values = $request->validate(['paid_on' => 'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:today', 'reason' => 'required|string|max:500']);
            DB::transaction(function () use ($request, $debt, $installment, $payment, $values) {
                $record = Lifecycle::locked($request->user(), $debt);
                Lifecycle::active($record);
                $item = $record->installments()->lockForUpdate()->findOrFail($installment);
                $entry = $item->payment()->whereKey($payment)->lockForUpdate()->firstOrFail();
                $before = Lifecycle::paymentState($item, $entry);
                $entry->update(['paid_on' => $values['paid_on']]);
                $after = Lifecycle::paymentState($item, $entry);
                if ($before !== $after) Lifecycle::record($record, 'payment_corrected', $before, $after, $values['reason']);
            }, 3);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->rememberPaymentRetry($request, 'payment-correct-'.$payment);
            throw $exception;
        }
        return $this->paymentReturn($request, $debt, true)->with('status', 'Tanggal pembayaran dikoreksi.');
    }

    public function cancelPayment(Request $request, string $debt, string $installment, string $payment)
    {
        try {
            $values = $request->validate(['confirm' => 'accepted', 'reason' => 'required|string|max:500']);
            DB::transaction(function () use ($request, $debt, $installment, $payment, $values) {
                $record = Lifecycle::locked($request->user(), $debt);
                Lifecycle::active($record);
                $item = $record->installments()->lockForUpdate()->findOrFail($installment);
                $entry = $item->payment()->whereKey($payment)->lockForUpdate()->firstOrFail();
                Lifecycle::record($record, 'payment_cancelled', Lifecycle::paymentState($item, $entry), null, $values['reason']);
                $entry->delete();
            }, 3);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->rememberPaymentRetry($request, 'payment-cancel-'.$payment);
            throw $exception;
        }
        return $this->paymentReturn($request, $debt, false)->with('status', 'Pencatatan pembayaran dibatalkan. Cicilan kembali belum lunas.');
    }

    /** Flash the specific dialog and safe form fields on an HTML validation failure. */
    private function rememberPaymentRetry(Request $request, string $modal): void
    {
        if ($request->expectsJson() || !$request->hasSession()) {
            return;
        }

        $reason = $request->input('reason');
        $paidOn = $request->input('paid_on');
        $request->session()->flash('workspace.payment_retry', [
            'modal' => $modal,
            'reason' => is_string($reason) ? mb_substr($reason, 0, 500) : '',
            'paid_on' => is_string($paidOn) ? mb_substr($paidOn, 0, 32) : null,
            'confirm' => $request->boolean('confirm'),
        ]);
    }

    /** Return only to known internal routes; never trust a submitted URL. */
    private function paymentReturn(Request $request, string $debt, bool $corrected)
    {
        if ($request->input('return_to') !== 'history') {
            return $corrected ? to_route('debts.show', [$debt, 'tab' => 'riwayat']) : to_route('debts.show', $debt);
        }

        $query = [];
        foreach ([
            'sort' => ['debt', 'number', 'due_on', 'amount', 'paid_on'],
            'direction' => ['asc', 'desc'],
            'per_page' => ['10', '25', '50', '100'],
        ] as $key => $allowed) {
            $value = $request->input('history_'.$key);
            if (is_scalar($value) && in_array((string) $value, $allowed, true)) {
                $query[$key] = (string) $value;
            }
        }
        $page = $request->input('history_page');
        if (is_scalar($page) && filter_var($page, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) !== false) {
            $query['page'] = (int) $page;
        }
        return to_route('history', $query);
    }

    public function audit(Request $request)
    {
        $filters = $request->validate(['debt' => 'nullable|ulid']);
        $query = DB::table('debt_audits')->where('user_id', $request->user()->id);
        if (!empty($filters['debt'])) $query->where('debt_id', $filters['debt']);
        $rows = TableSort::apply($query, ['date' => 'created_at', 'name' => 'debt_name', 'action' => 'action', 'id' => 'id'], 'id', 'desc')->paginate(References::pageSize())->withQueryString();
        return view('debts.audit', compact('rows'));
    }
}
