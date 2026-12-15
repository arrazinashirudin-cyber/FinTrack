<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Support\Rupiah;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $userId = Auth::id();
        $now = now('Asia/Jakarta');
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();

        $summary = Transaction::query()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.user_id', $userId)
            ->where('categories.user_id', $userId)
            ->whereDate('transactions.transaction_date', '>=', $monthStart)
            ->whereDate('transactions.transaction_date', '<=', $monthEnd)
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'income' THEN transactions.amount ELSE 0 END), 0) AS total_income")
            ->selectRaw("COALESCE(SUM(CASE WHEN categories.type = 'expense' THEN transactions.amount ELSE 0 END), 0) AS total_expense")
            ->first();

        $incomeCents = Rupiah::toCents($summary?->total_income ?? 0);
        $expenseCents = Rupiah::toCents($summary?->total_expense ?? 0);
        $balanceCents = $incomeCents - $expenseCents;

        $income = Rupiah::fromCents($incomeCents);
        $expense = Rupiah::fromCents($expenseCents);
        $balance = Rupiah::fromCents($balanceCents);

        // Mengambil 5 transaksi terbaru
        $latestTransactions = Transaction::with('category')
            ->where('user_id', $userId)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $currentPeriodLabel = $now->copy()->locale('id')->translatedFormat('F Y');

        return view('dashboard', compact(
            'income',
            'expense',
            'balance',
            'latestTransactions',
            'currentPeriodLabel'
        ));
    }
}
