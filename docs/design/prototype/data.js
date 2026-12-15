window.FinTrackData = (function () {
  const initialState = {
    authenticated: false,
    onboardingDone: false,
    currentRoute: 'splash',
    hideAmounts: false,
    theme: localStorage.getItem('fintrack-theme') || 'system',
    language: 'id',
    currency: 'IDR',
    timezone: 'Asia/Jakarta',
    dashboardPeriod: 'month',
    customRange: { start: '2026-12-01', end: '2026-12-31' },
    analyticsPeriod: 'month',
    calendarMonth: '2026-12',
    selectedCalendarDate: '2026-12-15',
    selectedAccountId: null,
    txFilters: {
      search: '',
      type: 'all',
      accountId: 'all',
      categoryId: 'all',
      startDate: '',
      endDate: '',
      minAmount: '',
      maxAmount: '',
      sort: 'newest',
    },
    user: {
      name: 'Nadia Kusuma',
      initials: 'NK',
      email: 'nadia.kusuma@fintrack.id',
      emailVerified: true,
    },
    accounts: [
      { id: 1, name: 'Bank BCA', type: 'bank', initialBalance: 8500000, notes: 'Rekening utama gaji & tagihan', isActive: true },
      { id: 2, name: 'Dompet Tunai', type: 'cash', initialBalance: 750000, notes: 'Uang tunai harian', isActive: true },
      { id: 3, name: 'GoPay', type: 'ewallet', initialBalance: 620000, notes: 'Transportasi & pesan makanan', isActive: true },
      { id: 4, name: 'Tabungan Mandiri', type: 'bank', initialBalance: 12000000, notes: 'Dana cadangan & tabungan', isActive: true },
    ],
    categories: [
      { id: 1, name: 'Gaji', type: 'income', isActive: true },
      { id: 2, name: 'Bonus', type: 'income', isActive: true },
      { id: 3, name: 'Freelance', type: 'income', isActive: true },
      { id: 4, name: 'Lainnya', type: 'income', isActive: true },
      { id: 5, name: 'Makanan', type: 'expense', isActive: true },
      { id: 6, name: 'Transportasi', type: 'expense', isActive: true },
      { id: 7, name: 'Tagihan', type: 'expense', isActive: true },
      { id: 8, name: 'Belanja', type: 'expense', isActive: true },
      { id: 9, name: 'Kesehatan', type: 'expense', isActive: true },
      { id: 10, name: 'Langganan Lama', type: 'expense', isActive: false },
    ],
    transactions: [
      { id: 101, title: 'Gaji Bulanan Desember', type: 'income', amount: 15000000, categoryId: 1, accountId: 1, date: '2026-12-01', notes: 'Gaji tetap bulan Desember', createdAt: '2026-12-01 09:00' },
      { id: 102, title: 'Desain UI Freelance', type: 'income', amount: 3500000, categoryId: 3, accountId: 1, date: '2026-12-08', notes: 'Proyek landing page klien', createdAt: '2026-12-08 16:40' },
      { id: 103, title: 'Sewa & Listrik Apartemen', type: 'expense', amount: 4500000, categoryId: 7, accountId: 1, date: '2026-12-02', notes: 'Pembayaran bulanan rutin', createdAt: '2026-12-02 10:15' },
      { id: 104, title: 'Belanja Kebutuhan Mingguan', type: 'expense', amount: 1240000.50, categoryId: 5, accountId: 1, date: '2026-12-05', notes: 'Supermarket & bahan segar', createdAt: '2026-12-05 18:22' },
      { id: 105, title: 'Top Up & KRL Commuter', type: 'expense', amount: 320000, categoryId: 6, accountId: 3, date: '2026-12-09', notes: 'Transportasi kerja minggu 2', createdAt: '2026-12-09 08:10' },
      { id: 106, title: 'Makan Siang Tim', type: 'expense', amount: 185500, categoryId: 5, accountId: 2, date: '2026-12-12', notes: 'Warteg & kopi sore', createdAt: '2026-12-12 13:05' },
      { id: 107, title: 'Internet Fiber Biznet', type: 'expense', amount: 425000, categoryId: 7, accountId: 1, date: '2026-12-14', notes: 'Tagihan internet rumah', createdAt: '2026-12-14 11:30' },
      { id: 108, title: 'Apotek & Vitamin', type: 'expense', amount: 265000, categoryId: 9, accountId: 3, date: '2026-12-15', notes: 'Vitamin harian & obat flu', createdAt: '2026-12-15 10:05' },
      { id: 109, title: 'Kopi & Sarapan', type: 'expense', amount: 65000, categoryId: 5, accountId: 2, date: '2026-12-15', notes: 'Sebelum berangkat kerja', createdAt: '2026-12-15 07:45' },
      { id: 110, title: 'Belanja Baju Kerja', type: 'expense', amount: 890000, categoryId: 8, accountId: 1, date: '2026-11-24', notes: 'Kemeja & sepatu', createdAt: '2026-11-24 19:15' },
      { id: 111, title: 'Gaji Bulanan November', type: 'income', amount: 15000000, categoryId: 1, accountId: 1, date: '2026-11-01', notes: 'Gaji bulan November', createdAt: '2026-11-01 09:00' },
    ],
    transfers: [
      { id: 201, fromAccountId: 1, toAccountId: 3, amount: 500000, date: '2026-12-03', notes: 'Isi saldo GoPay mingguan', createdAt: '2026-12-03 08:30' },
      { id: 202, fromAccountId: 1, toAccountId: 4, amount: 3000000, date: '2026-12-05', notes: 'Sisihkan tabungan Desember', createdAt: '2026-12-05 09:15' },
    ],
    budgets: [
      { id: 1, categoryId: 5, limit: 2000000, period: '2026-12' },
      { id: 2, categoryId: 6, limit: 400000, period: '2026-12' },
      { id: 3, categoryId: 7, limit: 4800000, period: '2026-12' },
      { id: 4, categoryId: 9, limit: 250000, period: '2026-12' },
    ],
    savingsGoals: [
      { id: 1, name: 'Dana Darurat (6x Pengeluaran)', targetAmount: 30000000, savedAmount: 18500000, targetDate: '2027-06-30' },
      { id: 2, name: 'Laptop Kerja Baru', targetAmount: 18000000, savedAmount: 11250000, targetDate: '2027-03-15' },
      { id: 3, name: 'Liburan Keluarga', targetAmount: 8000000, savedAmount: 8000000, targetDate: '2026-12-28' },
    ],
    recurring: [
      { id: 1, title: 'Gaji Bulanan', type: 'income', amount: 15000000, categoryId: 1, accountId: 1, frequency: 'monthly', startDate: '2026-01-01', nextDate: '2027-01-01', isActive: true },
      { id: 2, title: 'Internet Fiber Biznet', type: 'expense', amount: 425000, categoryId: 7, accountId: 1, frequency: 'monthly', startDate: '2026-02-14', nextDate: '2026-12-16', isActive: true },
      { id: 3, title: 'Langganan Cloud Storage', type: 'expense', amount: 149000, categoryId: 7, accountId: 3, frequency: 'monthly', startDate: '2026-03-20', nextDate: '2026-12-20', isActive: true },
    ],
    notifications: [
      { id: 1, type: 'danger', title: 'Anggaran Kesehatan Terlampaui', message: 'Pengeluaran kategori Kesehatan bulan ini (Rp 265.000) melebihi batas anggaran Rp 250.000.', time: '2 jam lalu', read: false, route: 'budgets' },
      { id: 2, type: 'warning', title: 'Anggaran Tagihan Mendekati Batas', message: 'Penggunaan anggaran Tagihan mencapai 103% atau mendekati batas periode Desember 2026.', time: '1 hari lalu', read: false, route: 'budgets' },
      { id: 3, type: 'info', title: 'Jadwal Transaksi Berulang', message: 'Internet Fiber Biznet (Rp 425.000) dijadwalkan besok pada 16 Des 2026.', time: '1 hari lalu', read: false, route: 'recurring' },
      { id: 4, type: 'success', title: 'Target Tabungan Tercapai', message: 'Target "Liburan Keluarga" telah mencapai 100% dari target Rp 8.000.000.', time: '3 hari lalu', read: true, route: 'savings' },
    ],
    sampleCsvText: [
      'tanggal,judul,nominal,tipe,kategori,catatan',
      '2026-12-15,Bonus Proyek Akhir Tahun,2500000,income,Bonus,Bonus Q4',
      '2026-12-14,Makan Malam Keluarga,245000.50,expense,Makanan,Restoran',
      '2026-12-14,Internet Fiber Biznet,425000,expense,Tagihan,Duplikasi potensial',
      '2026-12-13,Nominal Tidak Valid,-5000,expense,Makanan,Akan gagal validasi'
    ].join('\n'),
  };

  let state = JSON.parse(JSON.stringify(initialState));

  function formatRupiah(amount, hideAmounts = state.hideAmounts, withSign = false) {
    if (hideAmounts) return 'Rp •••••••';
    const num = Number(amount) || 0;
    const isNeg = num < 0;
    const abs = Math.abs(num);
    const cents = Math.round(abs * 100);
    const whole = Math.floor(cents / 100);
    const frac = cents % 100;
    const wholeStr = whole.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const numStr = frac === 0 ? wholeStr : `${wholeStr},${String(frac).padStart(2, '0')}`;
    if (withSign && !isNeg && num > 0) return `+Rp ${numStr}`;
    return isNeg ? `-Rp ${numStr}` : `Rp ${numStr}`;
  }

  function getAccountBalance(accountId) {
    const acc = state.accounts.find((a) => a.id === accountId);
    if (!acc) return 0;
    let bal = Number(acc.initialBalance) || 0;
    state.transactions.forEach((tx) => {
      if (tx.accountId === accountId) {
        bal += tx.type === 'income' ? Number(tx.amount) : -Number(tx.amount);
      }
    });
    state.transfers.forEach((tr) => {
      if (tr.toAccountId === accountId) bal += Number(tr.amount);
      if (tr.fromAccountId === accountId) bal -= Number(tr.amount);
    });
    return Math.round(bal * 100) / 100;
  }

  function getTotalAccountsBalance() {
    return state.accounts
      .filter((a) => a.isActive)
      .reduce((sum, acc) => sum + getAccountBalance(acc.id), 0);
  }

  function getPeriodDates(period, customRange = state.customRange) {
    const today = '2026-12-15';
    if (period === 'today') return { start: today, end: today, label: 'Hari Ini (15 Des 2026)' };
    if (period === 'week') return { start: '2026-12-09', end: '2026-12-15', label: '7 Hari Terakhir' };
    if (period === 'month') return { start: '2026-12-01', end: '2026-12-31', label: 'Desember 2026' };
    if (period === 'year') return { start: '2026-01-01', end: '2026-12-31', label: 'Tahun 2026' };
    return {
      start: customRange.start || '2026-12-01',
      end: customRange.end || '2026-12-31',
      label: `${customRange.start || '...'} s/d ${customRange.end || '...'}`,
    };
  }

  function getTransactionsInPeriod(period, customRange) {
    const { start, end } = getPeriodDates(period, customRange);
    return state.transactions.filter((tx) => tx.date >= start && tx.date <= end);
  }

  function getCategory(id) {
    return state.categories.find((c) => c.id === id) || { id: 0, name: 'Tanpa Kategori', type: 'expense', isActive: true };
  }

  function getAccount(id) {
    return state.accounts.find((a) => a.id === id) || { id: 0, name: 'Akun', type: 'other', isActive: true };
  }

  function getBudgetSpent(categoryId, period = '2026-12') {
    return state.transactions
      .filter((tx) => tx.type === 'expense' && tx.categoryId === categoryId && tx.date.startsWith(period))
      .reduce((sum, tx) => sum + Number(tx.amount), 0);
  }

  function nextId(collection) {
    return collection.reduce((max, item) => Math.max(max, item.id), 0) + 1;
  }

  function resetDemo() {
    state = JSON.parse(JSON.stringify(initialState));
  }

  return {
    getState: () => state,
    formatRupiah,
    getAccountBalance,
    getTotalAccountsBalance,
    getPeriodDates,
    getTransactionsInPeriod,
    getCategory,
    getAccount,
    getBudgetSpent,
    nextId,
    resetDemo,
  };
})();
