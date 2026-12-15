<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                Tambah kategori
            </h2>
            <p class="mt-1 text-sm text-muted dark:text-haze">
                Tambahkan kategori pemasukan atau pengeluaran baru
            </p>
        </div>
    </x-slot>

    <x-card class="p-5 sm:p-6">
        <form method="POST" action="{{ route('categories.store') }}" class="flex flex-col gap-5">
            @csrf

            <div class="flex flex-col gap-1">
                <x-input-label for="category_type" value="Jenis kategori" />
                <x-select id="category_type" name="type" required>
                    <option value="income" @selected($selectedType === 'income')>Pemasukan</option>
                    <option value="expense" @selected($selectedType === 'expense')>Pengeluaran</option>
                </x-select>
                <x-input-error :messages="$errors->get('type')" />
            </div>

            <div class="flex flex-col gap-1">
                <x-input-label for="name" value="Nama kategori" />
                <x-text-input id="name" name="name" type="text" maxlength="100" :value="old('name', $category->name)" required autofocus />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <x-primary-button>Simpan</x-primary-button>
                <x-button variant="secondary" :href="route('categories.index')">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
