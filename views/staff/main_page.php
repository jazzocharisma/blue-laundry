<?php
// views/staff/main_page.php
// Variabel yang disiapkan StaffController::index():
//   $staffName  string   — nama staff dari session
//   $stats      array    — antrian, proses, terlambat, siap_diambil, deadline_hari_ini
//   $orders     array    — baris tabel halaman ini
//   $total      int      — total order setelah filter
//   $pages      int      — total halaman
//   $page       int      — halaman aktif
//   $perPage    int      — baris per halaman
//   $search     string   — nilai search saat ini
//   $status     string   — nilai filter status saat ini
//   $prio       string   — nilai filter prioritas saat ini

// ── Helper: inisial dari nama ──
function getInitials(string $name): string {
    $words = explode(' ', trim($name));
    $init  = strtoupper(substr($words[0], 0, 1));
    if (isset($words[1])) $init .= strtoupper(substr($words[1], 0, 1));
    return $init;
}

// ── Helper: konfigurasi tampilan per status ──
function statusConfig(string $s): array {
    return match($s) {
        'dijemput'     => ['label' => 'Dijemput',   'badge' => 'bg-purple-50 text-purple-700', 'border' => 'border-l-purple-400'],
        'dicuci'       => ['label' => 'Dicuci',     'badge' => 'bg-amber-50 text-amber-700',   'border' => 'border-l-amber-400'],
        'disetrika'    => ['label' => 'Disetrika',  'badge' => 'bg-orange-50 text-orange-700', 'border' => 'border-l-orange-400'],
        'siap_diambil' => ['label' => 'Siap Ambil', 'badge' => 'bg-blue-50 text-blue-700',     'border' => 'border-l-blue-400'],
        'selesai'      => ['label' => 'Selesai',    'badge' => 'bg-emerald-50 text-emerald-700','border'=> 'border-l-emerald-400'],
        'dibatalkan'   => ['label' => 'Dibatalkan', 'badge' => 'bg-slate-100 text-slate-400',  'border' => 'border-l-slate-300'],
        default        => ['label' => ucfirst($s),  'badge' => 'bg-slate-100 text-slate-500',  'border' => 'border-l-slate-300'],
    };
}

// ── Helper: warna avatar dari inisial ──
function avatarClass(string $initials): string {
    $classes = [
        'bg-blue-100 text-blue-700', 'bg-violet-100 text-violet-700',
        'bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-700',
        'bg-rose-100 text-rose-700', 'bg-teal-100 text-teal-700',
    ];
    $idx = ((ord($initials[0]) ?? 0) + (ord($initials[1] ?? 'A') ?? 0)) % count($classes);
    return $classes[$idx];
}

// ── Helper: format rupiah ──
function rupiah(float $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

// ── Bangun base URL untuk filter & pagination ──
function buildUrl(array $overrides = []): string {
    $params = [
        'page'     => 'dashboard_staff',
        'search'   => $_GET['search']   ?? '',
        'status'   => $_GET['status']   ?? '',
        'prioritas'=> $_GET['prioritas'] ?? '',
        'p'        => $_GET['p']        ?? 1,
    ];
    foreach ($overrides as $k => $v) $params[$k] = $v;
    // Buang parameter kosong supaya URL bersih
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return 'index.php?' . http_build_query($params);
}

// ── Helper: apakah status order ini boleh dihapus (selesai/dibatalkan) ──
function isDeletableStatus(string $s): bool {
    return in_array($s, ['selesai', 'dibatalkan'], true);
}

$greetingHour = (int)date('H');
$greeting = $greetingHour < 12 ? 'pagi' : ($greetingHour < 17 ? 'siang' : 'malam');
$todayLabel = (function() {
    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $days[date('w')] . ', ' . date('j') . ' ' . $months[(int)date('n')] . ' ' . date('Y');
})();

$fromRow = $total === 0 ? 0 : ($page - 1) * $perPage + 1;
$toRow   = min($page * $perPage, $total);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Staff — Blue Laundry</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #e2e8f0; margin: 0; padding: 20px 0; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background: #fff; box-shadow: 0 0 60px rgba(0,0,0,.08); border-radius: 16px; overflow: hidden; }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

        .greeting-bar { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%); }
        .counter-card { transition: box-shadow .2s, transform .2s; }
        .counter-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.07); transform: translateY(-1px); }
        .order-row { border-left-width: 3px; transition: background .15s; }
        .order-row:hover { background: #f8fafc; }
        .order-row.row-selected { background: #fff1f2; }

        .filter-input { transition: border-color .15s, box-shadow .15s; }
        .filter-input:focus { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }

        .pg-btn { transition: background .15s, color .15s; }
        .pg-btn:hover:not([disabled]) { background: #eff6ff; color: #2563eb; }
        .pg-btn.active { background: #2563eb !important; color: #fff !important; border-color: #2563eb !important; }
        .pg-btn[disabled] { opacity: .35; cursor: not-allowed; }

        #toast { position:fixed; bottom:28px; left:50%; transform:translateX(-50%) translateY(60px); opacity:0; transition:all .35s cubic-bezier(.4,0,.2,1); z-index:9999; pointer-events:none; }
        #toast.show { transform:translateX(-50%) translateY(0); opacity:1; }

        .qa-menu { display:none; position:absolute; right:0; top:calc(100% + 4px); background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 8px 24px rgba(0,0,0,.1); z-index:50; min-width:168px; overflow:hidden; }
        .qa-wrap:hover .qa-menu, .qa-wrap:focus-within .qa-menu { display:block; }
        .qa-item { display:flex; align-items:center; gap:8px; padding:9px 14px; font-size:12px; font-weight:600; color:#374151; cursor:pointer; transition:background .12s; white-space:nowrap; border:none; background:none; width:100%; text-align:left; }
        .qa-item:hover { background:#f0f9ff; color:#2563eb; }
        .qa-item.danger { color:#f43f5e; }
        .qa-item.danger:hover { background:#fff1f2; }

        @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
    </style>
</head>
<body>
<div class="page-container flex flex-col">

    <!-- ═══ HEADER ═══ -->
    <header class="bg-white border-b border-slate-100 px-8 flex justify-between items-center sticky top-0 z-20">
        <div class="flex items-center gap-8">
            <a href="index.php?page=dashboard_staff" class="flex items-center gap-2 py-4">
                <div class="w-8 h-8 bg-blue-600 text-white rounded-lg flex items-center justify-center font-black text-sm">BL</div>
                <span class="font-extrabold text-sm tracking-tight text-slate-800">Blue Laundry</span>
            </a>
            <nav class="flex gap-0">
                <a href="index.php?page=dashboard_staff" class="px-4 py-4 text-xs font-bold text-blue-600 border-b-2 border-blue-600">Dashboard</a>
                <a href="index.php?page=new_order_staff" class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 border-b-2 border-transparent hover:border-slate-200 transition">New Order</a>
            </nav>
        </div>
        <div class="flex items-center gap-3">
            <button class="w-9 h-9 rounded-full bg-slate-50 hover:bg-slate-100 flex items-center justify-center text-slate-500 relative transition">
                <i class="fa-regular fa-bell text-sm"></i>
                <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white"></span>
            </button>
            <div class="flex items-center gap-2.5 border-l border-slate-100 pl-3">
                <div class="text-right">
                    <p class="text-xs font-bold text-slate-800 leading-tight"><?= htmlspecialchars($staffName) ?></p>
                    <p class="text-[10px] text-slate-400 font-medium leading-tight">Staff</p>
                </div>
                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-xs font-extrabold text-blue-700 border border-blue-200">
                    <?= getInitials($staffName) ?>
                </div>
            </div>
            <a href="index.php?page=logout" class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition flex items-center gap-1">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="flex-1 bg-slate-50/60 p-8 space-y-6">

        <!-- ═══ GREETING BAR ═══ -->
        <div class="greeting-bar rounded-2xl px-7 py-5 flex items-center justify-between">
            <div>
                <p class="text-white/70 text-xs font-semibold mb-0.5"><?= $todayLabel ?></p>
                <h1 class="text-white font-extrabold text-lg tracking-tight">Selamat <?= $greeting ?>, <?= htmlspecialchars(explode(' ', $staffName)[0]) ?>! 👋</h1>
                <p class="text-blue-200 text-xs font-medium mt-0.5">
                    Ada <span class="text-white font-bold"><?= (int)($stats['antrian'] ?? 0) ?></span> order aktif yang perlu ditangani hari ini.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="index.php?page=new_order_staff" class="px-4 py-2 bg-white text-blue-600 hover:bg-blue-50 font-bold rounded-xl text-xs transition flex items-center gap-1.5 shadow-lg shadow-blue-900/20">
                    <i class="fa-solid fa-plus"></i> Order Baru
                </a>
            </div>
        </div>

        <!-- ═══ COUNTER CARDS ═══ -->
        <div class="grid grid-cols-5 gap-4">
            <div class="counter-card bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Antrian</p>
                    <p class="text-2xl font-black text-slate-800 mt-1"><?= (int)($stats['antrian'] ?? 0) ?></p>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">order masuk</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center text-base">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
            </div>
            <div class="counter-card bg-white p-5 rounded-2xl border border-amber-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-amber-400 uppercase tracking-wider">Diproses</p>
                    <p class="text-2xl font-black text-amber-500 mt-1"><?= (int)($stats['proses'] ?? 0) ?></p>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">sedang berjalan</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-base">
                    <i class="fa-solid fa-rotate" style="animation: spin 2.5s linear infinite;"></i>
                </div>
            </div>
            <div class="counter-card bg-white p-5 rounded-2xl border border-rose-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-rose-400 uppercase tracking-wider">Terlambat</p>
                    <p class="text-2xl font-black text-rose-500 mt-1"><?= (int)($stats['terlambat'] ?? 0) ?></p>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">lewat estimasi</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center text-base">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <div class="counter-card bg-white p-5 rounded-2xl border border-emerald-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-emerald-500 uppercase tracking-wider">Siap Ambil</p>
                    <p class="text-2xl font-black text-emerald-500 mt-1"><?= (int)($stats['siap_diambil'] ?? 0) ?></p>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">menunggu pickup</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center text-base">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <div class="counter-card bg-white p-5 rounded-2xl border border-blue-100 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-[10px] font-bold text-blue-400 uppercase tracking-wider">Deadline Hari Ini</p>
                    <p class="text-2xl font-black text-blue-600 mt-1"><?= (int)($stats['deadline_hari_ini'] ?? 0) ?></p>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">harus selesai</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-500 flex items-center justify-center text-base">
                    <i class="fa-regular fa-clock"></i>
                </div>
            </div>
        </div>

        <!-- ═══ TABLE SECTION ═══ -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

            <!-- Table Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">Transactions List</h2>
                    <p class="text-[11px] text-slate-400 font-medium">
                        <?php if ($total > 0): ?>
                            Menampilkan <?= $fromRow ?>–<?= $toRow ?> dari <strong><?= $total ?></strong> order
                        <?php else: ?>
                            Tidak ada order yang cocok
                        <?php endif; ?>
                    </p>
                </div>
                <!-- Filter Form (GET) -->
                <form method="GET" action="index.php" class="flex items-center gap-2" id="filterForm">
                    <input type="hidden" name="page" value="dashboard_staff">
                    <input type="hidden" name="p" value="1">
                    <!-- Search -->
                    <div class="relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-xs"></i>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            placeholder="Cari ID atau nama..."
                            class="filter-input pl-8 pr-4 py-2 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-700 w-52 transition">
                    </div>
                    <!-- Filter Status -->
                    <select name="status" class="filter-input px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-600 cursor-pointer" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <?php foreach (['dijemput','dicuci','disetrika','siap_diambil','selesai','dibatalkan'] as $s): ?>
                            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                                <?= statusConfig($s)['label'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <!-- Filter Prioritas -->
                    <select name="prioritas" class="filter-input px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-600 cursor-pointer" onchange="this.form.submit()">
                        <option value="">Semua Prioritas</option>
                        <option value="Express" <?= $prio === 'Express' ? 'selected' : '' ?>>Express</option>
                        <option value="Rush"    <?= $prio === 'Rush'    ? 'selected' : '' ?>>Rush</option>
                        <option value="Normal"  <?= $prio === 'Normal'  ? 'selected' : '' ?>>Normal</option>
                    </select>
                    <button type="submit" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition flex items-center gap-1.5">
                        <i class="fa-solid fa-magnifying-glass"></i> Cari
                    </button>
                    <?php if ($search !== '' || $status !== '' || $prio !== ''): ?>
                        <a href="index.php?page=dashboard_staff" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl text-xs transition flex items-center gap-1">
                            <i class="fa-solid fa-xmark"></i> Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Bulk Action Bar — muncul saat ada row dipilih -->
            <div id="bulkActionBar" class="hidden px-6 py-3 bg-rose-50 border-b border-rose-100 flex items-center justify-between">
                <p class="text-xs font-bold text-rose-600">
                    <span id="bulkCount">0</span> order dipilih
                </p>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="clearSelection()"
                        class="px-3 py-1.5 bg-white border border-slate-200 text-slate-600 font-bold rounded-lg text-[11px] transition hover:bg-slate-50">
                        Batal Pilih
                    </button>
                    <button type="button" onclick="bulkDeleteOrders()"
                        class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-lg text-[11px] transition flex items-center gap-1.5">
                        <i class="fa-solid fa-trash"></i> Hapus Terpilih
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left" style="border-collapse:collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100">
                            <th class="px-4 py-3 w-10">
                                <input type="checkbox" id="selectAllCheckbox"
                                    class="w-4 h-4 accent-rose-600 cursor-pointer rounded"
                                    onchange="toggleSelectAll(this)"
                                    title="Pilih semua order Selesai/Dibatalkan di halaman ini">
                            </th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Order ID</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Customer</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Check In</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Est. Selesai</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Prioritas</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-xs font-medium text-slate-600 divide-y divide-slate-50">

                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="9" class="py-16 text-center">
                                <div class="w-14 h-14 bg-slate-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-inbox text-slate-300 text-2xl"></i>
                                </div>
                                <p class="text-sm font-bold text-slate-400">Tidak ada order ditemukan</p>
                                <p class="text-xs text-slate-300 font-medium mt-0.5">Coba ubah filter atau kata kunci pencarian</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o):
                            $sc       = statusConfig($o['status_pesanan']);
                            $initials = getInitials($o['nama_customer']);
                            $avClass  = avatarClass($initials);
                            $orderId  = 'BL-' . str_pad($o['id'], 4, '0', STR_PAD_LEFT);
                            $isLate   = strtotime($o['estimasi_selesai']) < time()
                                        && !in_array($o['status_pesanan'], ['selesai','dibatalkan']);
                            $canDelete = isDeletableStatus($o['status_pesanan']);
                        ?>
                        <tr class="order-row <?= $sc['border'] ?>" data-row-id="<?= $o['id'] ?>">
                            <td class="px-4 py-3.5">
                                <?php if ($canDelete): ?>
                                    <input type="checkbox" class="row-checkbox w-4 h-4 accent-rose-600 cursor-pointer rounded"
                                        value="<?= $o['id'] ?>" onchange="updateBulkBar()">
                                <?php else: ?>
                                    <input type="checkbox" class="w-4 h-4 rounded opacity-30 cursor-not-allowed" disabled
                                        title="Hanya order Selesai/Dibatalkan yang bisa dihapus">
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="font-extrabold text-slate-800"><?= $orderId ?></span>
                                <?php if ($isLate): ?>
                                    <span class="ml-1 text-[9px] font-black text-rose-500 uppercase">● Terlambat</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full <?= $avClass ?> flex items-center justify-center text-[10px] font-black flex-shrink-0">
                                        <?= $initials ?>
                                    </div>
                                    <span class="font-semibold text-slate-700"><?= htmlspecialchars($o['nama_customer']) ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-3.5 text-slate-400 text-[11px]">
                                <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                            </td>
                            <td class="px-6 py-3.5 text-[11px] <?= $isLate ? 'text-rose-500 font-bold' : 'text-slate-500 font-semibold' ?>">
                                <?= date('d M Y, H:i', strtotime($o['estimasi_selesai'])) ?>
                            </td>
                            <td class="px-6 py-3.5">
                                <?php if ($o['prioritas'] === 'Express'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-orange-50 text-orange-700 text-[9px] font-black uppercase tracking-wider">⚡ Express</span>
                                <?php elseif ($o['prioritas'] === 'Rush'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[9px] font-black uppercase tracking-wider">🔥 Rush</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[9px] font-bold uppercase tracking-wider">Normal</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-3.5 font-bold text-slate-700">
                                <?= rupiah((float)$o['total_tagihan']) ?>
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="px-2.5 py-1 rounded-full <?= $sc['badge'] ?> text-[9px] font-black uppercase tracking-wider">
                                    <?= $sc['label'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="index.php?page=order_detail_staff&id=<?= $o['id'] ?>"
                                       class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 font-bold rounded-lg text-[11px] transition">
                                        Detail
                                    </a>
                                    <div class="qa-wrap relative">
                                        <button class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition text-xs">
                                            <i class="fa-solid fa-ellipsis-vertical"></i>
                                        </button>
                                        <div class="qa-menu">
                                            <!-- Update Status: butuh pilih status tujuan, jadi arahkan ke halaman detail (modal sudah tersedia di sana) -->
                                            <a href="index.php?page=order_detail_staff&id=<?= $o['id'] ?>" class="qa-item">
                                                <i class="fa-solid fa-arrows-rotate text-blue-500"></i> Update Status
                                            </a>
                                            <?php if (($o['status_pembayaran'] ?? '') !== 'paid'): ?>
                                            <button type="button" class="qa-item" onclick="quickConfirmPayment(<?= $o['id'] ?>, '<?= $orderId ?>')">
                                                <i class="fa-solid fa-circle-check text-emerald-500"></i> Konfirmasi Bayar
                                            </button>
                                            <?php endif; ?>
                                            <?php if (!in_array($o['status_pesanan'], ['selesai','dibatalkan'])): ?>
                                            <button type="button" class="qa-item danger" onclick="quickCancelOrder(<?= $o['id'] ?>, '<?= $orderId ?>')">
                                                <i class="fa-solid fa-xmark"></i> Batalkan Order
                                            </button>
                                            <?php endif; ?>
                                            <?php if ($canDelete): ?>
                                            <button type="button" class="qa-item danger" onclick="quickDeleteSingle(<?= $o['id'] ?>, '<?= $orderId ?>')">
                                                <i class="fa-solid fa-trash"></i> Hapus Order
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <?php if ($pages > 1): ?>
            <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-between bg-slate-50/50">
                <p class="text-[11px] text-slate-400 font-medium">
                    Halaman <strong><?= $page ?></strong> dari <strong><?= $pages ?></strong>
                </p>
                <div class="flex items-center gap-1.5">
                    <!-- Prev -->
                    <?php if ($page > 1): ?>
                        <a href="<?= buildUrl(['p' => $page - 1]) ?>"
                           class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold text-slate-500 border border-slate-200 flex items-center justify-center">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    <?php else: ?>
                        <button disabled class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold border border-slate-200 flex items-center justify-center">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                    <?php endif; ?>

                    <!-- Page Numbers -->
                    <?php
                    // Tampilkan max 5 nomor halaman seputar halaman aktif
                    $pageStart = max(1, $page - 2);
                    $pageEnd   = min($pages, $page + 2);
                    if ($pageStart > 1): ?>
                        <a href="<?= buildUrl(['p' => 1]) ?>" class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold text-slate-500 border border-slate-200 flex items-center justify-center">1</a>
                        <?php if ($pageStart > 2): ?>
                            <span class="text-slate-300 text-xs font-bold px-1">…</span>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $pageStart; $i <= $pageEnd; $i++): ?>
                        <a href="<?= buildUrl(['p' => $i]) ?>"
                           class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold border border-slate-200 flex items-center justify-center <?= $i === $page ? 'active' : 'text-slate-500' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pageEnd < $pages): ?>
                        <?php if ($pageEnd < $pages - 1): ?>
                            <span class="text-slate-300 text-xs font-bold px-1">…</span>
                        <?php endif; ?>
                        <a href="<?= buildUrl(['p' => $pages]) ?>" class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold text-slate-500 border border-slate-200 flex items-center justify-center"><?= $pages ?></a>
                    <?php endif; ?>

                    <!-- Next -->
                    <?php if ($page < $pages): ?>
                        <a href="<?= buildUrl(['p' => $page + 1]) ?>"
                           class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold text-slate-500 border border-slate-200 flex items-center justify-center">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <button disabled class="pg-btn w-7 h-7 rounded-lg text-[11px] font-bold border border-slate-200 flex items-center justify-center">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- /table card -->
    </main>

    <!-- Footer -->
    <footer class="px-8 py-4 border-t border-slate-100 flex items-center justify-between">
        <p class="text-[11px] text-slate-300 font-medium">© <?= date('Y') ?> Blue Laundry</p>
        <p class="text-[11px] text-slate-300 font-medium">Staff Panel v1.0</p>
    </footer>
</div>

<!-- Toast -->
<div id="toast">
    <div class="flex items-center gap-3 bg-slate-800 text-white px-5 py-3 rounded-2xl shadow-xl text-xs font-semibold">
        <i id="toastIcon" class="fa-solid fa-circle-check text-emerald-400"></i>
        <span id="toastMsg">Berhasil!</span>
    </div>
</div>

<script>
// Auto-submit form saat tekan Enter di search
document.querySelector('input[name="search"]').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); this.closest('form').submit(); }
});

// Toast helper (dipakai halaman lain via session flash)
<?php if (!empty($_SESSION['flash_message'])): ?>
showToast(<?= json_encode($_SESSION['flash_message']) ?>, <?= json_encode($_SESSION['flash_type'] ?? 'success') ?>);
<?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

function showToast(msg, type = 'success') {
    const t    = document.getElementById('toast');
    const icon = document.getElementById('toastIcon');
    document.getElementById('toastMsg').textContent = msg;
    icon.className = type === 'success'
        ? 'fa-solid fa-circle-check text-emerald-400'
        : 'fa-solid fa-circle-xmark text-rose-400';
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3000);
}

// ── AJAX helper (single field per key) ─────────────────────────────────
async function postAjax(page, body) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(body)) fd.append(k, v);
    const res = await fetch(`index.php?page=${page}`, { method: 'POST', body: fd });
    return res.json();
}

// ── Quick Action: Konfirmasi Pembayaran langsung dari daftar ──────────
async function quickConfirmPayment(orderId, orderLabel) {
    if (!confirm(`Konfirmasi pembayaran untuk ${orderLabel}?`)) return;
    const data = await postAjax('confirm_payment_staff', { order_id: orderId });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1000);
}

// ── Quick Action: Batalkan Order langsung dari daftar ─────────────────
async function quickCancelOrder(orderId, orderLabel) {
    if (!confirm(`Yakin batalkan order ${orderLabel}?`)) return;
    const data = await postAjax('cancel_order_staff', { order_id: orderId });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1000);
}

// ── Hapus satu order lewat menu titik tiga ────────────────────────────
async function quickDeleteSingle(orderId, orderLabel) {
    if (!confirm(`Yakin hapus order ${orderLabel}? Tindakan ini tidak dapat dibatalkan.`)) return;
    const data = await deleteOrdersRequest([orderId]);
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1000);
}

// ── Bulk select / delete ───────────────────────────────────────────────
function getRowCheckboxes() {
    return Array.from(document.querySelectorAll('.row-checkbox'));
}

function updateBulkBar() {
    const all     = getRowCheckboxes();
    const checked = all.filter(cb => cb.checked);

    document.getElementById('bulkCount').textContent = checked.length;
    document.getElementById('bulkActionBar').classList.toggle('hidden', checked.length === 0);

    // Tandai baris terpilih secara visual
    all.forEach(cb => {
        const row = cb.closest('.order-row');
        if (row) row.classList.toggle('row-selected', cb.checked);
    });

    // Sinkronkan state checkbox "select all"
    const selectAll = document.getElementById('selectAllCheckbox');
    selectAll.checked = all.length > 0 && checked.length === all.length;
    selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
}

function toggleSelectAll(cb) {
    getRowCheckboxes().forEach(rc => { rc.checked = cb.checked; });
    updateBulkBar();
}

function clearSelection() {
    getRowCheckboxes().forEach(rc => { rc.checked = false; });
    const selectAll = document.getElementById('selectAllCheckbox');
    selectAll.checked = false;
    selectAll.indeterminate = false;
    updateBulkBar();
}

async function deleteOrdersRequest(orderIds) {
    const fd = new FormData();
    orderIds.forEach(id => fd.append('order_ids[]', id));
    const res = await fetch('index.php?page=delete_orders_staff', { method: 'POST', body: fd });
    return res.json();
}

async function bulkDeleteOrders() {
    const ids = getRowCheckboxes().filter(cb => cb.checked).map(cb => cb.value);
    if (ids.length === 0) return;
    if (!confirm(`Yakin hapus ${ids.length} order terpilih? Tindakan ini tidak dapat dibatalkan.`)) return;

    const data = await deleteOrdersRequest(ids);
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1000);
}
</script>
</body>
</html>