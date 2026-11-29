<?php

namespace App\Http\Controllers;

use App\Models\Installment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->user()->role === 'admin') {
            return view('admin.dashboard', [
                'users' => User::where('role', 'user')->count(),
                'categories' => DB::table('categories')->whereNull('user_id')->count(),
                'types' => DB::table('debt_types')->whereNull('user_id')->count(),
            ]);
        }
        abort_unless($request->user()->role === 'user', 403);
        $filters = $request->validate([
            'period' => 'sometimes|in:harian,bulanan,tahunan,custom',
            'date' => 'nullable|date_format:Y-m-d',
            'from' => 'required_if:period,custom|nullable|date_format:Y-m-d',
            'to' => 'required_if:period,custom|nullable|date_format:Y-m-d|after_or_equal:from',
        ]);
        $period = $filters['period'] ?? 'bulanan';
        $anchor = \Carbon\CarbonImmutable::parse($filters['date'] ?? today());
        [$from, $to] = match ($period) {
            'harian' => [$anchor, $anchor],
            'tahunan' => [$anchor->startOfYear(), $anchor->endOfYear()],
            'custom' => [
                \Carbon\CarbonImmutable::parse($filters['from']),
                \Carbon\CarbonImmutable::parse($filters['to']),
            ],
            default => [$anchor->startOfMonth(), $anchor->endOfMonth()],
        };
        // Keep archived debts in historical expenses; the Debt global scope excludes trash.
        $expenseByPlatform = Installment::whereHas(
            'debt',
            fn($q) => $q->where('user_id', $request->user()->id),
        )
            ->whereHas(
                'payment',
                fn($q) => $q
                    ->whereDate('paid_on', '>=', $from->toDateString())
                    ->whereDate('paid_on', '<=', $to->toDateString()),
            )
            ->join('debts', 'debts.id', '=', 'installments.debt_id')
            ->leftJoin('creditors', 'creditors.id', '=', 'debts.creditor_id')
            ->selectRaw('debts.creditor_id, COALESCE(creditors.name, debts.creditor) as platform, SUM(installments.amount) as amount, COUNT(*) as payment_count')
            ->groupBy('debts.creditor_id')
            ->groupByRaw('COALESCE(creditors.name, debts.creditor)')
            ->orderByDesc('amount')
            ->orderBy('platform')
            ->orderBy('debts.creditor_id')
            ->get();
        $expense = $expenseByPlatform->sum('amount');
        $items = Installment::whereHas(
            'debt',
            fn($q) => $q->where('user_id', $request->user()->id),
        );
        $open = (clone $items)->doesntHave('payment');
        $paid = (clone $items)->has('payment');
        $breakdown = (clone $open)
            ->join('debts', 'debts.id', '=', 'installments.debt_id')
            ->join('categories', 'categories.id', '=', 'debts.category_id')
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('categories.name, sum(installments.amount) as balance')
            ->orderByDesc('balance')
            ->get();

        return view('dashboard', [
            'expense' => $expense,
            'expenseByPlatform' => $expenseByPlatform,
            'period' => $period,
            'anchor' => $anchor,
            'from' => $from,
            'to' => $to,
            'balance' => (clone $open)->sum('amount'),
            'paid' => $paid->sum('amount'),
            'activeCount' => (clone $open)->distinct()->count('debt_id'),
            'monthly' => (clone $open)
                ->whereBetween('due_on', [
                    today()->startOfMonth()->toDateString(),
                    today()->endOfMonth()->toDateString(),
                ])
                ->sum('amount'),
            'upcoming' => $open->with('debt')->orderBy('due_on')->orderBy('id')->limit(3)->get(),
            'breakdown' => $breakdown,
        ]);
    }
}
