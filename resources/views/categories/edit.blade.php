<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                Edit kategori
            </h2>
            <p class="mt-1 text-sm text-muted dark:text-haze">
                Perbarui nama kategori milikmu
            </p>
        </div>
    </x-slot>

    <div class="flex max-w-3xl flex-col gap-4">
        <x-card class="p-5 sm:p-6">
            <form method="POST" action="{{ route('categories.update', $category) }}" class="flex flex-col gap-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 rounded-md bg-canvas p-4 sm:grid-cols-2 dark:bg-elevated">
                    <div>
                        <p class="text-xs font-medium text-muted dark:text-haze">Jenis kategori</p>
                        <p class="mt-1 text-sm font-semibold text-ink dark:text-mist">
                            {{ $category->type === 'income' ? 'Pemasukan' : 'Pengeluaran' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted dark:text-haze">Status saat ini</p>
                        <p class="mt-1 text-sm font-semibold {{ $category->is_active ? 'text-income-text dark:text-income-bright' : 'text-slateblue dark:text-haze' }}">
                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-col gap-1">
                    <x-input-label for="name" value="Nama kategori" />
                    <x-text-input id="name" name="name" type="text" maxlength="100" :value="old('name', $category->name)" required autofocus />
                    <x-input-error :messages="$errors->get('name')" />
                    @if ($category->transactions_count > 0)
                        <p class="text-xs text-muted dark:text-haze">
                            Kategori ini digunakan oleh {{ $category->transactions_count }} transaksi. Mengubah nama tidak akan mengubah nominal atau jenis transaksi lama.
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-primary-button>Simpan</x-primary-button>
                    <x-button variant="secondary" :href="route('categories.index')">Batal</x-button>
                </div>
            </form>
        </x-card>

        <x-card class="flex flex-wrap items-center justify-between gap-4 p-5">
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
        </x-card>
    </div>
</x-app-layout>
