<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    Kategori
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Kelola kategori pemasukan dan pengeluaran milikmu
                </p>
            </div>

            <a href="{{ route('categories.create') }}" class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700 dark:bg-gray-200 dark:text-gray-800 dark:hover:bg-white">
                Tambah
            </a>
        </div>
    </x-slot>

    @php
        $sections = [
            [
                'title' => 'Kategori Pemasukan',
                'subtitle' => 'Kategori untuk mencatat sumber pemasukanmu',
                'type' => 'income',
                'badgeClass' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
                'categories' => $incomeCategories,
                'emptyLabel' => 'Belum ada kategori pemasukan.',
            ],
            [
                'title' => 'Kategori Pengeluaran',
                'subtitle' => 'Kategori untuk mengelompokkan pengeluaranmu',
                'type' => 'expense',
                'badgeClass' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                'categories' => $expenseCategories,
                'emptyLabel' => 'Belum ada kategori pengeluaran.',
            ],
        ];
    @endphp

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-300">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300">
                    {{ session('error') }}
                </div>
            @endif

            @foreach ($sections as $section)
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 p-6 dark:border-gray-700">
                        <div>
                            <div class="flex items-center gap-3">
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                                    {{ $section['title'] }}
                                </h3>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $section['badgeClass'] }}">
                                    {{ $section['categories']->count() }} kategori
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ $section['subtitle'] }}
                            </p>
                        </div>

                        <a href="{{ route('categories.create', ['type' => $section['type']]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300">
                            + Tambah {{ $section['type'] === 'income' ? 'pemasukan' : 'pengeluaran' }}
                        </a>
                    </div>

                    {{-- Tampilan Mobile --}}
                    <div class="divide-y divide-gray-200 sm:hidden dark:divide-gray-700">
                        @forelse ($section['categories'] as $category)
                            <div class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-medium text-gray-900 dark:text-white">
                                            {{ $category->name }}
                                        </p>
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $category->transactions_count > 0 ? $category->transactions_count . ' transaksi' : 'Belum digunakan transaksi' }}
                                        </p>
                                    </div>

                                    @if ($category->is_active)
                                        <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/40 dark:text-green-300">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                            Nonaktif
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-4 pt-1">
                                    <a href="{{ route('categories.edit', $category) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                        Edit
                                    </a>

                                    <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400">
                                            {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-500 dark:text-red-400">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="px-4 py-10 text-center">
                                <p class="font-medium text-gray-600 dark:text-gray-300">
                                    {{ $section['emptyLabel'] }}
                                </p>
                                <a href="{{ route('categories.create', ['type' => $section['type']]) }}" class="mt-3 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                    Tambah kategori
                                </a>
                            </div>
                        @endforelse
                    </div>

                    {{-- Tampilan Desktop / Laptop --}}
                    <div class="hidden overflow-x-auto sm:block">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                <tr>
                                    <th class="px-6 py-4 font-semibold">Nama Kategori</th>
                                    <th class="px-6 py-4 font-semibold">Status</th>
                                    <th class="px-6 py-4 font-semibold">Penggunaan</th>
                                    <th class="px-6 py-4 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse ($section['categories'] as $category)
                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="whitespace-nowrap px-6 py-4 font-medium text-gray-900 dark:text-white">
                                            {{ $category->name }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            @if ($category->is_active)
                                                <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/40 dark:text-green-300">
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300">
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4 text-gray-600 dark:text-gray-300">
                                            {{ $category->transactions_count > 0 ? $category->transactions_count . ' transaksi' : 'Belum digunakan' }}
                                        </td>
                                        <td class="whitespace-nowrap px-6 py-4">
                                            <div class="flex items-center justify-end gap-4">
                                                <a href="{{ route('categories.edit', $category) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                    Edit
                                                </a>

                                                <form method="POST" action="{{ route('categories.toggle', $category) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="text-sm font-medium text-amber-600 hover:text-amber-500 dark:text-amber-400">
                                                        {{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('Yakin ingin menghapus kategori ini?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-500 dark:text-red-400">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-12 text-center">
                                            <p class="font-medium text-gray-600 dark:text-gray-300">
                                                {{ $section['emptyLabel'] }}
                                            </p>
                                            <a href="{{ route('categories.create', ['type' => $section['type']]) }}" class="mt-4 inline-flex text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400">
                                                Tambah kategori
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
