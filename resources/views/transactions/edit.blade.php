<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Edit transaksi
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Perbarui data transaksi milikmu
            </p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                @include('transactions.form', [
                    'action' => route('transactions.update', $transaction),
                    'httpMethod' => 'PUT',
                    'submitLabel' => 'Simpan',
                    'categories' => $categories,
                    'transaction' => $transaction,
                    'selectedType' => $selectedType,
                ])
            </div>

            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}" onsubmit="return confirm('Yakin ingin menghapus transaksi ini?');">
                @csrf
                @method('DELETE')
                <x-danger-button>Hapus</x-danger-button>
            </form>
        </div>
    </div>
</x-app-layout>
