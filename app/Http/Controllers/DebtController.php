<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Models\Installment;
use App\Models\Payment;
use App\Services\Ledger;
use App\Services\DebtLifecycle as Lifecycle;
use App\Services\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebtController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'status' => 'nullable|in:aktif,lunas',
        ]);
        $query = Debt::where('user_id', $request->user()->id)->whereNull('archived_at')
            ->withCount('installments')
            ->withCount(['installments as remaining_count' => fn($q) => $q->doesntHave('payment')])
            ->withCount(['installments as paid_count' => fn($q) => $q->has('payment')])
            ->withExists(['installments as active' => fn($q) => $q->doesntHave('payment')])
            ->withSum(['installments as balance' => fn($q) => $q->doesntHave('payment')], 'amount');
        $needle = trim($filters['q'] ?? '');
        if ($needle !== '') {
            $query->where(
                fn($q) => $q
                    ->where('name', 'like', "%$needle%")
                    ->orWhere('creditor', 'like', "%$needle%")
                    ->orWhere(
                        'id',
                        str_starts_with(strtoupper($needle), 'HTG-') ? substr($needle, 4) : $needle,
                    ),
            );
        }
        if ($status = $filters['status'] ?? null) {
            $outstanding = fn($q) => $q->doesntHave('payment');
            $status === 'aktif'
                ? $query->whereHas('installments', $outstanding)
                : $query->whereDoesntHave('installments', $outstanding);
        }

        $query = TableSort::apply(
            $query,
            [
                'name' => 'name',
                'channel' => 'channel',
                'balance' => 'balance',
                'paid_count' => 'paid_count',
                'status' => 'active',
                'created' => 'id',
            ],
            'created',
            'desc',
        );

        return view('debts.index', [
            'debts' => $query->paginate(\App\Services\References::pageSize())->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('debts.create', [
            'categories' => \App\Services\References::visible('categories')->orderBy('name')->get(),
            'types' => \App\Services\References::visible('debt_types')->orderBy('name')->get(),
            'creditors' => \App\Services\References::visible('creditors')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Ledger $ledger)
    {
        foreach (['principal', 'monthly_installment'] as $field) {
            $raw = $request->input($field);
            if (is_string($raw) && preg_match('/^(?:[0-9]+|[1-9][0-9]{0,2}(?:\.[0-9]{3})+)$/D', $raw)) {
                $request->merge([$field => str_replace('.', '', $raw)]);
            }
        }
        $values = $request->validate([
            'name' => 'required|string|max:100',
            'creditor_id' => 'required|integer|exists:creditors,id',
            'channel' => 'required|in:Online,Offline',
            'category_id' => 'required|integer|exists:categories,id',
            'debt_type_id' => 'required|integer|exists:debt_types,id',
            'count' => 'required|integer|min:1|max:360',
            'principal' => 'required|integer|min:1|max:999999999999',
            'monthly_installment' => 'required|integer|min:1|max:999999999999',
            'first_due' =>
                'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:9900-12-31',
        ]);
        foreach (
            [
                'category_id' => 'categories',
                'debt_type_id' => 'debt_types',
                'creditor_id' => 'creditors',
            ]
            as $field => $table
        ) {
            if (
                !\App\Services\References::visible($table)->where('id', $values[$field])->exists()
            ) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $field => 'Pilihan referensi tidak tersedia untuk akun Anda.',
                ]);
            }
        }
        $total = (int) $values['monthly_installment'] * (int) $values['count'];
        if ($total > 999999999999 || $total < (int) $values['principal']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'monthly_installment' => 'Total cicilan harus minimal sebesar plafond dan maksimal Rp999.999.999.999.',
            ]);
        }
        $values['creditor'] = \App\Services\References::visible('creditors')
            ->where('id', $values['creditor_id'])
            ->value('name');
        $debt = $ledger->create($request->user(), $values);

        return to_route('debts.show', $debt)->with(
            'status',
            'Hutang dan jadwal cicilan tersimpan.',
        );
    }

    public function show(Request $request, string $debt)
    {
        $record = Debt::where('user_id', $request->user()->id)->findOrFail($debt);
        $open = $record->installments()->doesntHave('payment')->orderBy('number');
        $history = Payment::whereHas('installment', fn($q) => $q->where('debt_id', $record->id))
            ->with('installment')
            ->orderByDesc('paid_on')
            ->orderByDesc('id');
        $paidTab = $request->query('tab') === 'riwayat';
        $latest = (clone $history)->first();
        $rows = $paidTab
            ? TableSort::apply($history, $this->paymentColumns(), 'paid_on', 'desc')
            : TableSort::apply(
                $open,
                ['number' => 'number', 'due_on' => 'due_on', 'amount' => 'amount'],
                'number',
            );

        return view('debts.show', [
            'debt' => $record,
            'balance' => (clone $open)->sum('amount'),
            'category' => DB::table('categories')->where('id', $record->category_id)->value('name'),
            'type' => DB::table('debt_types')->where('id', $record->debt_type_id)->value('name'),
            'paidCount' => (clone $history)->count(),
            'totalCount' => $record->installments()->count(),
            'latest' => $latest,
            'nextDue' => (clone $open)->reorder()->orderBy('due_on')->orderBy('number')->first(),
            'paidTab' => $paidTab,
            'rows' => $rows->paginate(\App\Services\References::pageSize())->withQueryString(),
        ]);
    }

    public function pay(Request $request, string $debt, string $installment)
    {
        $values = $request->validate([
            'paid_on' =>
                'required|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:today',
        ]);
        $created = DB::transaction(function () use ($request, $debt, $installment, $values) {
            $record = Lifecycle::locked($request->user(), $debt);
            Lifecycle::active($record);
            $item = $record->installments()->lockForUpdate()->findOrFail($installment);
            $payment = $item->payment()->firstOrCreate([], $values);
            if ($payment->wasRecentlyCreated) {
                Lifecycle::record($record, 'payment_created', null, Lifecycle::paymentState($item, $payment));
            }
            return $payment->wasRecentlyCreated;
        }, 3);

        return to_route('debts.show', $debt)->with(
            'status',
            $created ? 'Pembayaran tercatat.' : 'Cicilan ini sudah lunas.',
        );
    }

    public function schedule(Request $request)
    {
        $rows = Installment::whereHas('debt', fn($q) => $q->where('user_id', $request->user()->id))
            ->doesntHave('payment')
            ->with('debt');
        $rows = TableSort::apply(
            $rows,
            [
                'debt' => Debt::select('name')->whereColumn('debts.id', 'installments.debt_id'),
                'number' => 'number',
                'due_on' => 'due_on',
                'amount' => 'amount',
            ],
            'due_on',
        )
            ->paginate(\App\Services\References::pageSize())
            ->withQueryString();

        return view('debts.activity', ['rows' => $rows, 'paid' => false]);
    }

    public function history(Request $request)
    {
        $rows = Payment::whereHas(
            'installment.debt',
            fn($q) => $q->where('user_id', $request->user()->id),
        )->with('installment.debt');
        $columns = $this->paymentColumns() + [
            'debt' => DB::table('installments')
                ->join('debts', 'debts.id', '=', 'installments.debt_id')
                ->select('debts.name')
                ->whereColumn('installments.id', 'payments.installment_id'),
        ];
        $rows = TableSort::apply($rows, $columns, 'paid_on', 'desc')
            ->paginate(\App\Services\References::pageSize())
            ->withQueryString();

        return view('debts.activity', ['rows' => $rows, 'paid' => true]);
    }

    private function paymentColumns(): array
    {
        $columns = ['paid_on' => 'paid_on'];
        foreach (['number', 'due_on', 'amount'] as $column) {
            $columns[$column] = Installment::select($column)->whereColumn(
                'installments.id',
                'payments.installment_id',
            );
        }

        return $columns;
    }
}
