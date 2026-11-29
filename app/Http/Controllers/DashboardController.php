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
                'categories' => DB::table('categories')->count(),
                'types' => DB::table('debt_types')->count(),
            ]);
        }
        abort_unless($request->user()->role === 'user', 403);
        $items = Installment::whereHas('debt', fn ($q) => $q->where('user_id', $request->user()->id));
        $open = (clone $items)->doesntHave('payment');
        $paid = (clone $items)->has('payment');
        $breakdown = (clone $open)->join('debts', 'debts.id', '=', 'installments.debt_id')
            ->join('categories', 'categories.id', '=', 'debts.category_id')
            ->groupBy('categories.id', 'categories.name')->selectRaw('categories.name, sum(installments.amount) as balance')
            ->orderByDesc('balance')->get();

        return view('dashboard', [
            'balance' => (clone $open)->sum('amount'), 'paid' => $paid->sum('amount'),
            'activeCount' => (clone $open)->distinct()->count('debt_id'),
            'monthly' => (clone $open)->whereBetween('due_on', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])->sum('amount'),
            'upcoming' => $open->with('debt')->orderBy('due_on')->orderBy('id')->limit(3)->get(),
            'breakdown' => $breakdown,
        ]);
    }
}
