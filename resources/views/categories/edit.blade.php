<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                Edit kategori
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Perbarui nama kategori milikmu
            </p>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-3xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <form method="POST" action="{{ route('categories.update', $category) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 gap-4 rounded-lg bg-gray-50 p-4 sm:grid-cols-2 dark:bg-gray-900/50">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Jenis kategori
                            </p>
                            <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ $category->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Status saat ini
                            </p>
                            <p class="mt-1 text-sm font-semibold {{ $category->is_active ? 'text-green-600 dark:text-green-400' : 'text-gray-600 dark:text-gray-300' }}">
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="name" value="Nama kategori" />
                        <x-text-input id="name" name="name" type="text" maxlength="100" class="mt-1 block w-full" :value="old('name', $category->name)" required autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        @if ($category->transactions_count > 0)
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Kategori ini digunakan oleh {{ $category->transactions_count }} transaksi. Mengubah nama tidak akan mengubah nominal atau jenis transaksi lama.
                            </p>
                        @endif
                    </div>

                    <div class="flex items-center gap-3">
                        <x-primary-button>Simpan</x-primary-button>
                        <a href="{{ route('categories.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-500 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800">
                            Batal
                        </a>
                    </div>
                </form>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <form method="POST" action="{{ route('categories.toggle', $category) }}">
                    @csrf
                    @method('PATCH')
                    <x-secondary-button type="submit">
                        {{ $category->is_active ? 'Nonaktifkan Kategori' : 'Aktifkan Kembali' }}
                    </x-secondary-button>
                </form>

                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>Hapus</x-danger-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
