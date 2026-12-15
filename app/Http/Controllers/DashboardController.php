<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        // Menghitung total pemasukan
        $income = Transaction::where('user_id', $userId)
            ->whereHas('category', function ($query) {
                $query->where('type', 'income');
            })
            ->sum('amount');

        // Menghitung total pengeluaran
        $expense = Transaction::where('user_id', $userId)
            ->whereHas('category', function ($query) {
                $query->where('type', 'expense');
            })
            ->sum('amount');

        // Menghitung saldo
        $balance = $income - $expense;

        // Mengambil 5 transaksi terbaru
        $latestTransactions = Transaction::with('category')
            ->where('user_id', $userId)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('dashboard', compact(
            'income',
            'expense',
            'balance',
            'latestTransactions'
        ));
    }
}
