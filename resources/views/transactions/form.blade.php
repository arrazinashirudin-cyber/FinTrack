<div>
    <form method="POST" action="{{ $action }}" class="space-y-6">
        @csrf
        @if ($httpMethod)
            @method($httpMethod)
        @endif

        <div>
            <x-input-label for="transaction_type" value="Jenis transaksi" />
            <select id="transaction_type" name="type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600" required>
                <option value="income" @selected($selectedType === 'income')>Pemasukan</option>
                <option value="expense" @selected($selectedType === 'expense')>Pengeluaran</option>
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('type')" />
        </div>

        <div>
            <x-input-label for="category_id" value="Kategori" />
            <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600" required>
                @forelse ($categories as $category)
                    <option value="{{ $category->id }}" data-type="{{ $category->type }}" @selected((string) old('category_id', $transaction->category_id) === (string) $category->id)>
                        {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                    </option>
                @empty
                    <option value="" disabled>Belum ada kategori</option>
                @endforelse
            </select>
            <p id="no_category_notice" class="mt-2 hidden text-sm text-amber-600 dark:text-amber-400">
                Tidak ada kategori aktif untuk jenis transaksi ini.
                <a href="{{ route('categories.index') }}" class="font-medium underline hover:text-amber-500">Kelola kategori</a>
            </p>
            <x-input-error class="mt-2" :messages="$errors->get('category_id')" />
        </div>

        <div>
            <x-input-label for="amount" value="Nominal" />
            <x-text-input id="amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('amount', $transaction->amount)" required />
            <x-input-error class="mt-2" :messages="$errors->get('amount')" />
        </div>

        <div>
            <x-input-label for="transaction_date" value="Tanggal transaksi" />
            <x-text-input id="transaction_date" name="transaction_date" type="date" class="mt-1 block w-full" :value="old('transaction_date', optional($transaction->transaction_date)->format('Y-m-d'))" required />
            <x-input-error class="mt-2" :messages="$errors->get('transaction_date')" />
        </div>

        <div>
            <x-input-label for="description" value="Keterangan" />
            <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:focus:border-indigo-600 dark:focus:ring-indigo-600">{{ old('description', $transaction->description) }}</textarea>
            <x-input-error class="mt-2" :messages="$errors->get('description')" />
        </div>

        <div class="flex items-center gap-3">
            <x-primary-button>{{ $submitLabel }}</x-primary-button>
            <a href="{{ route('transactions.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-500 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800">
                Batal
            </a>
        </div>
    </form>
</div>

<script>
    (() => {
        const typeInput = document.getElementById('transaction_type');
        const categoryInput = document.getElementById('category_id');
        const noCategoryNotice = document.getElementById('no_category_notice');

        if (!typeInput || !categoryInput) {
            return;
        }

        const syncCategories = () => {
            const selectedType = typeInput.value;
            let selectionStillValid = false;
            let matchingCount = 0;

            Array.from(categoryInput.options).forEach((option) => {
                const matches = option.dataset.type === selectedType;
                option.hidden = !matches;
                option.disabled = !matches;

                if (matches) {
                    matchingCount++;
                }

                if (matches && option.value === categoryInput.value) {
                    selectionStillValid = true;
                }
            });

            if (noCategoryNotice) {
                noCategoryNotice.classList.toggle('hidden', matchingCount > 0);
            }

            if (selectionStillValid) {
                return;
            }

            const firstMatch = Array.from(categoryInput.options).find((option) => !option.disabled && option.value !== '');
            categoryInput.value = firstMatch ? firstMatch.value : '';
        };

        typeInput.addEventListener('change', syncCategories);
        syncCategories();
    })();
</script>
