<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-ink dark:text-mist">
                    Kategori
                </h2>
                <p class="mt-1 text-sm text-muted dark:text-haze">
                    Kelola kategori pemasukan dan pengeluaran milikmu
                </p>
            </div>

            <x-button :href="route('categories.create')">
                <x-icon name="plus" class="h-4 w-4" />
                Tambah
            </x-button>
        </div>
    </x-slot>

    @php
        $sections = [
            [
                'title' => 'Kategori Pemasukan',
                'subtitle' => 'Kategori untuk mencatat sumber pemasukanmu',
                'type' => 'income',
                'tone' => 'income',
                'categories' => $incomeCategories,
                'emptyLabel' => 'Belum ada kategori pemasukan.',
            ],
            [
                'title' => 'Kategori Pengeluaran',
                'subtitle' => 'Kategori untuk mengelompokkan pengeluaranmu',
                'type' => 'expense',
                'tone' => 'expense',
                'categories' => $expenseCategories,
                'emptyLabel' => 'Belum ada kategori pengeluaran.',
            ],
        ];
    @endphp

    <div class="flex flex-col gap-6">
        @foreach ($sections as $section)
            <x-card>
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-5 py-4 dark:border-line-dark">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h3 class="text-base font-semibold text-ink dark:text-mist">
                                {{ $section['title'] }}
                            </h3>
                            <x-badge :tone="$section['tone']">
                                {{ $section['categories']->count() }} kategori
                            </x-badge>
                        </div>
                        <p class="mt-1 text-sm text-muted dark:text-haze">
                            {{ $section['subtitle'] }}
                        </p>
                    </div>

                    <x-text-link :href="route('categories.create', ['type' => $section['type']])">
                        + Tambah {{ $section['type'] === 'income' ? 'pemasukan' : 'pengeluaran' }}
                    </x-text-link>
                </div>

                <div class="flex flex-col divide-y divide-line lg:hidden dark:divide-line-dark">
                    @forelse ($section['categories'] as $category)
                        <div class="flex flex-col gap-3 px-4 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-ink dark:text-mist">{{ $category->name }}</p>
                                    <p class="mt-1 text-xs text-muted dark:text-haze">
                                        {{ $category->transactions_count > 0 ? $category->transactions_count . ' transaksi' : 'Belum digunakan transaksi' }}
                                    </p>
                                </div>
                                <x-badge :tone="$category->is_active ? 'income' : 'neutral'">
                                    {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-badge>
                            </div>
                            <div class="flex flex-wrap items-center gap-4">
                                <a href="{{ route('categories.edit', $category) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-accent-soft">Edit</a>
                                <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-warning-text dark:text-warning-bright">
                                        {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-expense-bright">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <x-empty-state :title="$section['emptyLabel']" :href="route('categories.create', ['type' => $section['type']])" action="Tambah kategori" />
                    @endforelse
                </div>

                <div class="hidden lg:block">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-medium uppercase tracking-wide text-muted dark:text-haze">
                            <tr>
                                <th class="px-5 py-3 font-medium">Nama Kategori</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3 font-medium">Penggunaan</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line dark:divide-line-dark">
                            @forelse ($section['categories'] as $category)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4 font-medium text-ink dark:text-mist">{{ $category->name }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <x-badge :tone="$category->is_active ? 'income' : 'neutral'">
                                            {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-badge>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slateblue dark:text-haze">
                                        {{ $category->transactions_count > 0 ? $category->transactions_count . ' transaksi' : 'Belum digunakan' }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <a href="{{ route('categories.edit', $category) }}" class="inline-flex min-h-11 items-center text-sm font-medium text-accent-text dark:text-accent-soft">Edit</a>
                                            <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-warning-text dark:text-warning-bright">
                                                    {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-11 items-center text-sm font-medium text-expense-text dark:text-expense-bright">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <x-empty-state :title="$section['emptyLabel']" :href="route('categories.create', ['type' => $section['type']])" action="Tambah kategori" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endforeach
    </div>
</x-app-layout>
