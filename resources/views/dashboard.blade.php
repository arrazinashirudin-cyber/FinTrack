
<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Dashboard FinTrack
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Ringkasan kondisi keuanganmu ({{ $currentPeriodLabel ?? now('Asia/Jakarta')->locale('id')->translatedFormat('F Y') }})
            </p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

            <!-- Ringkasan Keuangan -->
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">

                <!-- Pemasukan -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                Total Pemasukan
                            </p>

                            <h3 class="mt-3 text-2xl font-bold text-green-600 dark:text-green-400">
                                {{ \App\Support\Rupiah::format($income) }}
                            </h3>
                        </div>

                        <div class="rounded-xl bg-green-100 p-3 dark:bg-green-900/40">
                            <svg class="h-7 w-7 text-green-600 dark:text-green-400"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="M12 19V5m-7 7 7-7 7 7"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Pengeluaran -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                Total Pengeluaran
                            </p>

                            <h3 class="mt-3 text-2xl font-bold text-red-600 dark:text-red-400">
                                {{ \App\Support\Rupiah::format($expense) }}
                            </h3>
                        </div>

                        <div class="rounded-xl bg-red-100 p-3 dark:bg-red-900/40">
                            <svg class="h-7 w-7 text-red-600 dark:text-red-400"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="M12 5v14m7-7-7 7-7-7"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Saldo -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                                Saldo
                            </p>

                            <h3 class="mt-3 text-2xl font-bold text-blue-600 dark:text-blue-400">
                                {{ \App\Support\Rupiah::format($balance) }}
                            </h3>
                        </div>

                        <div class="rounded-xl bg-blue-100 p-3 dark:bg-blue-900/40">
                            <svg class="h-7 w-7 text-blue-600 dark:text-blue-400"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2" d="M12 8c-1.657 0-3 1.119-3 2.5S10.343 13 12 13s3 1.119 3 2.5S13.657 18 12 18m0-10V6m0 2v10m0 0v2m8-8a8 8 0 1 1-16 0 8 8 0 0 1 16 0Z"/>
                            </svg>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Transaksi Terbaru -->
            <div class="mt-8 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">

                <!-- Header Tabel -->
                <div class="flex items-center justify-between gap-4 border-b border-gray-200 p-6 dark:border-gray-700">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            Transaksi Terbaru
                        </h3>

                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Berikut 5 transaksi terakhir milikmu.
                        </p>
                    </div>

                    <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300">
                        Kelola transaksi
                    </a>
                </div>

                <!-- Tabel -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">

                        <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                            <tr>
                                <th class="px-6 py-4 font-semibold">
                                    Tanggal
                                </th>

                                <th class="px-6 py-4 font-semibold">
                                    Kategori
                                </th>

                                <th class="px-6 py-4 font-semibold">
                                    Keterangan
                                </th>

                                <th class="px-6 py-4 text-right font-semibold">
                                    Nominal
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

                            @forelse ($latestTransactions as $transaction)

                                <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-700/50">

                                    <!-- Tanggal -->
                                    <td class="whitespace-nowrap px-6 py-4 text-gray-700 dark:text-gray-300">
                                        {{ $transaction->transaction_date->format('d/m/Y') }}
                                    </td>

                                    <!-- Kategori -->
                                    <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-900 dark:text-white">
                                        {{ $transaction->category->name ?? 'Tanpa kategori' }}
                                    </td>

                                    <!-- Keterangan -->
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {{ $transaction->description ?: '-' }}
                                    </td>

                                    <!-- Nominal -->
                                    <td class="whitespace-nowrap px-6 py-4 text-right font-semibold">

                                        @if ($transaction->category && $transaction->category->type === 'income')
                                            <span class="text-green-600 dark:text-green-400">
                                                + {{ \App\Support\Rupiah::format($transaction->amount) }}
                                            </span>
                                        @else
                                            <span class="text-red-600 dark:text-red-400">
                                                - {{ \App\Support\Rupiah::format($transaction->amount) }}
                                            </span>
                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center">
                                        <p class="font-medium text-gray-600 dark:text-gray-300">
                                            Belum ada transaksi.
                                        </p>

                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                            Transaksi yang kamu buat akan muncul di sini.
                                        </p>

                                        <a href="{{ route('transactions.create') }}" class="mt-4 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                            Tambah transaksi
                                        </a>
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                    </table>
                </div>

                <!-- Footer -->
                <div class="border-t border-gray-200 px-6 py-4 dark:border-gray-700">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan maksimal 5 transaksi terbaru.
                    </p>
                </div>

            </div>

        </div>
    </div>
</x-app-layout>
