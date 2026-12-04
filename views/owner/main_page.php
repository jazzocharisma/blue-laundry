<?php
/**
 * views/owner/main_page.php
 * Variabel yang disiapkan oleh OwnerController::index():
 *   $stats          - array statistik dashboard (dari Analytics::getDashboardStats())
 *   $chartRevenue   - array data chart (dari Analytics::getRevenueByDate())
 *   $recentOrders   - array order terbaru (dari Order::getRecentOrders())
 *   $topStaff       - array top staff (dari Analytics::getStaffPerformance())
 *   $ownerName      - string nama owner dari session
 */

// ── Helper: format Rupiah ──────────────────────────────────────────────────
function rupiah($angka) {
    if ($angka >= 1000000) {
        return 'Rp ' . number_format($angka / 1000000, 1, ',', '.') . 'jt';
    }
    if ($angka >= 1000) {
        return 'Rp ' . number_format($angka / 1000, 0, ',', '.') . 'K';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// ── Helper: badge status pesanan ──────────────────────────────────────────
function badgeStatus($status) {
    $map = [
        'dijemput'    => ['bg:#eff6ff;color:#1d4ed8',  'Dijemput'],
        'dicuci'      => ['bg:#f0fdf4;color:#15803d',  'Dicuci'],
        'disetrika'   => ['bg:#fefce8;color:#a16207',  'Disetrika'],
        'siap_diambil'=> ['bg:#ecfdf5;color:#047857',  'Siap Ambil'],
        'selesai'     => ['bg:#f1f5f9;color:#475569',  'Selesai'],
        'dibatalkan'  => ['bg:#fff1f2;color:#be123c',  'Dibatalkan'],
    ];
    $d = $map[$status] ?? ['bg:#f1f5f9;color:#475569', ucfirst($status)];
    return "<span style=\"display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;{$d[0]}\">{$d[1]}</span>";
}

// ── Helper: badge prioritas ───────────────────────────────────────────────
function badgePrioritas($prioritas) {
    if (strtolower($prioritas) === 'express') {
        return '<span style="display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:999px;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;background:#fff7ed;color:#c2410c"><i class="fa-solid fa-bolt" style="font-size:8px"></i> Express</span>';
    }
    return '<span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;background:#f8fafc;color:#64748b">Normal</span>';
}

// ── Helper: inisial dari nama ─────────────────────────────────────────────
function inisial($nama) {
    $parts = explode(' ', trim($nama));
    if (count($parts) >= 2) return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    return strtoupper(substr($nama, 0, 2));
}

// ── Helper: warna avatar berdasarkan index ────────────────────────────────
function avatarColor($index) {
    $colors = ['#2563eb','#7c3aed','#059669','#d97706','#dc2626','#0891b2','#db2777'];
    return $colors[$index % count($colors)];
}

// ── Helper: link detail pesanan berdasarkan status ────────────────────────
function detailLink($orderId, $status) {
    if (in_array($status, ['dijemput', 'dicuci', 'disetrika'])) {
        return "index.php?page=detail_pesanan_processing_owner&order_id=$orderId";
    }
    if ($status === 'siap_diambil') {
        return "index.php?page=detail_pesanan_ready_owner&order_id=$orderId";
    }
    return "index.php?page=detail_pesanan_completed_owner&order_id=$orderId";
}

// ── Greeting sesuai jam ───────────────────────────────────────────────────
$hour     = (int) date('H');
$greeting = $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));

// ── Shorthand stats ───────────────────────────────────────────────────────
$revenueHariIni      = $stats['revenue_hari_ini']       ?? 0;
$revenueChange       = $stats['revenue_change_percent'] ?? 0;
$totalOrdersHariIni  = $stats['total_orders_hari_ini']  ?? 0;
$pesananTerlambat    = $stats['pesanan_terlambat']       ?? 0;
$avgOrderValue       = $stats['avg_order_value']        ?? 0;
$staffAktif          = $stats['staff_aktif']            ?? 0;

// ── Chart data sebagai JSON ───────────────────────────────────────────────
$chartLabels      = json_encode($chartRevenue['labels']       ?? []);
$chartData        = json_encode($chartRevenue['data']         ?? []);
$totalBulan       = $chartRevenue['total_bulan']              ?? 0;
$chartChange      = $chartRevenue['change_percent']           ?? 0;

// ── Max order untuk progress bar staff ───────────────────────────────────
$maxOrders = 1;
foreach ($topStaff as $s) {
    if ((int)$s['total_order'] > $maxOrders) $maxOrders = (int)$s['total_order'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Owner Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #0f172a;
            margin: 0;
            padding: 20px 0;
        }
        .page-container {
            width: 1440px;
            margin: 0 auto;
            min-height: 100vh;
            background-color: #ffffff;
            box-shadow: 0 0 80px rgba(0,0,0,0.25);
            position: relative;
            overflow-x: hidden;
            border-radius: 16px;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

        .greeting-banner {
            background: linear-gradient(135deg, #1e40af 0%, #2563eb 60%, #3b82f6 100%);
            position: relative; overflow: hidden;
        }
        .greeting-banner::before {
            content: ''; position: absolute;
            top: -40px; right: -40px;
            width: 220px; height: 220px;
            background: rgba(255,255,255,0.06); border-radius: 50%;
        }
        .greeting-banner::after {
            content: ''; position: absolute;
            bottom: -60px; right: 120px;
            width: 160px; height: 160px;
            background: rgba(255,255,255,0.04); border-radius: 50%;
        }
        .stat-icon {
            width: 40px; height: 40px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }
        .chart-wrapper { position: relative; height: 200px; }
        .rank-badge {
            width: 22px; height: 22px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 10px; font-weight: 800; flex-shrink: 0;
        }
        .progress-bar { height: 4px; border-radius: 999px; background: #e2e8f0; overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 999px; }
        @keyframes pulse-red { 0%,100%{opacity:1} 50%{opacity:.5} }
        .pulse-red { animation: pulse-red 2s ease-in-out infinite; }

        #toast {
            position: fixed; bottom: 24px; left: 50%;
            transform: translateX(-50%) translateY(80px);
            background: #1e293b; color: white;
            padding: 12px 20px; border-radius: 12px;
            font-size: 13px; font-weight: 600;
            z-index: 9999; opacity: 0;
            transition: all .3s ease;
            display: flex; align-items: center; gap: 8px;
            pointer-events: none;
        }
        #toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
        #toast.success { background: #15803d; }
        #toast.error   { background: #be123c; }
        tbody tr:hover { background: #f8fafc; }

        /* Late row highlight */
        tr.late-row td { background-color: #fff5f5 !important; }
        tr.late-row:hover td { background-color: #fee2e2 !important; }
    </style>
</head>
<body>
<div id="toast"><i class="fa-solid fa-circle-check"></i> <span id="toast-msg"></span></div>

<div class="page-container flex flex-col">

    <!-- ═══ HEADER ═══ -->
    <header class="bg-white border-b border-slate-100 px-8 flex justify-between items-center sticky top-0 z-20">
        <div class="flex items-center gap-8">
            <a href="index.php?page=dashboard_owner" class="flex items-center gap-2.5 py-4 no-underline">
                <div class="w-8 h-8 bg-blue-600 text-white rounded-lg flex items-center justify-center font-black text-xs shadow-sm">BL</div>
                <div>
                    <span class="font-extrabold text-sm tracking-tight text-slate-800 block leading-none">Blue Laundry</span>
                    <span class="text-[9px] text-slate-400 font-bold uppercase tracking-wider">HQ Dashboard</span>
                </div>
            </a>
            <nav class="flex gap-1">
                <a href="index.php?page=dashboard_owner"
                   class="px-4 py-4 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">Dashboard</a>
                <a href="index.php?page=manage_staff_owner"
                   class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 transition">Manage Staff</a>
                <a href="index.php?page=reports_management_owner"
                   class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 transition">Reports</a>
            </nav>
        </div>
        <div class="flex items-center gap-3">
            <button class="relative w-8 h-8 flex items-center justify-center text-slate-400 hover:text-slate-600 hover:bg-slate-50 rounded-lg transition">
                <i class="fa-regular fa-bell text-sm"></i>
                <?php if ($pesananTerlambat > 0): ?>
                <span class="absolute top-1 right-1 w-2 h-2 bg-rose-500 rounded-full border border-white"></span>
                <?php endif; ?>
            </button>
            <div class="w-px h-5 bg-slate-100"></div>
            <div class="text-right">
                <p class="text-xs font-bold text-slate-800 leading-none"><?= htmlspecialchars($ownerName) ?></p>
                <p class="text-[10px] text-slate-400 font-medium mt-0.5">Owner · HQ Administrator</p>
            </div>
            <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black">
                <?= inisial($ownerName) ?>
            </div>
            <a href="index.php?page=logout"
               class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
               onclick="return confirm('Yakin ingin keluar?')">
                <i class="fa-solid fa-right-from-bracket text-xs"></i> Keluar
            </a>
        </div>
    </header>

    <main class="flex-1 bg-slate-50/60 p-8 space-y-6">

        <!-- ═══ GREETING BANNER ═══ -->
        <div class="greeting-banner rounded-2xl p-7 flex items-center justify-between">
            <div class="relative z-10">
                <p class="text-blue-200 text-xs font-semibold mb-1">
                    <?= date('l, d F Y') ?>
                </p>
                <h1 class="text-white text-xl font-extrabold leading-snug">
                    Selamat <?= $greeting ?>, <?= htmlspecialchars(explode(' ', $ownerName)[0]) ?>! 👋
                </h1>
                <p class="text-blue-200 text-xs font-medium mt-1">
                    <?php if ($pesananTerlambat > 0): ?>
                        Ada <span class="text-white font-bold"><?= $pesananTerlambat ?></span>
                        pesanan terlambat yang membutuhkan perhatian hari ini.
                    <?php else: ?>
                        Semua pesanan berjalan tepat waktu. Kerja bagus! 🎉
                    <?php endif; ?>
                </p>
            </div>
            <div class="flex items-center gap-3 relative z-10">
                <a href="index.php?page=reports_management_owner"
                   class="flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl transition border border-white/20">
                    <i class="fa-solid fa-chart-line text-xs"></i> Lihat Laporan
                </a>
                <a href="index.php?page=manage_staff_owner"
                   class="flex items-center gap-2 px-4 py-2 bg-white text-blue-700 text-xs font-black rounded-xl transition hover:bg-blue-50 shadow-sm">
                    <i class="fa-solid fa-users text-xs"></i> Kelola Staff
                </a>
            </div>
        </div>

        <!-- ═══ STAT CARDS ═══ -->
        <div class="grid grid-cols-5 gap-4">

            <!-- Revenue -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-blue-50 text-blue-600">
                    <i class="fa-solid fa-money-bill-wave text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Revenue Hari Ini</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= rupiah($revenueHariIni) ?></p>
                    <span class="text-[10px] font-bold block mt-1.5 <?= $revenueChange >= 0 ? 'text-emerald-600' : 'text-rose-500' ?>">
                        <i class="fa-solid fa-arrow-<?= $revenueChange >= 0 ? 'up' : 'down' ?>"></i>
                        <?= ($revenueChange >= 0 ? '+' : '') . $revenueChange ?>% vs kemarin
                    </span>
                </div>
            </div>

            <!-- Total Orders -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-violet-50 text-violet-600">
                    <i class="fa-solid fa-basket-shopping text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Orders Hari Ini</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= $totalOrdersHariIni ?></p>
                    <span class="text-[10px] text-slate-400 font-medium block mt-1.5">Aktif di antrian</span>
                </div>
            </div>

            <!-- Pesanan Terlambat -->
            <div class="bg-white p-5 rounded-2xl border <?= $pesananTerlambat > 0 ? 'border-rose-100' : 'border-slate-100' ?> shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-rose-50 text-rose-500 <?= $pesananTerlambat > 0 ? 'pulse-red' : '' ?>">
                    <i class="fa-solid fa-triangle-exclamation text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Pesanan Terlambat</p>
                    <p class="text-xl font-black <?= $pesananTerlambat > 0 ? 'text-rose-500' : 'text-slate-800' ?> mt-1 leading-none">
                        <?= $pesananTerlambat ?>
                    </p>
                    <span class="text-[10px] <?= $pesananTerlambat > 0 ? 'text-rose-600 font-bold' : 'text-emerald-600 font-bold' ?> block mt-1.5">
                        <?= $pesananTerlambat > 0 ? 'Membutuhkan tindakan' : 'Semua tepat waktu' ?>
                    </span>
                </div>
            </div>

            <!-- Avg Order Value -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-amber-50 text-amber-600">
                    <i class="fa-solid fa-receipt text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Avg Order Value</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= rupiah($avgOrderValue) ?></p>
                    <span class="text-[10px] text-slate-400 font-medium block mt-1.5">Rata-rata per order</span>
                </div>
            </div>

            <!-- Staff Aktif -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-emerald-50 text-emerald-600">
                    <i class="fa-solid fa-users text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Staff Aktif</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= $staffAktif ?></p>
                    <span class="text-[10px] text-emerald-600 font-bold block mt-1.5">Sedang bertugas</span>
                </div>
            </div>
        </div>

        <!-- ═══ ROW 2: Chart + Top Staff ═══ -->
        <div class="grid grid-cols-3 gap-6">

            <!-- Revenue Chart -->
            <div class="col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 pt-5 pb-4 border-b border-slate-50 flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Revenue Bulan Ini</h3>
                        <p class="text-[10px] text-slate-400 font-medium mt-0.5">
                            <?= date('F Y') ?> · Total:
                            <span class="text-blue-600 font-bold"><?= rupiah($totalBulan) ?></span>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <?php if ($chartChange != 0): ?>
                        <span class="text-[10px] font-bold <?= $chartChange >= 0 ? 'text-emerald-600 bg-emerald-50' : 'text-rose-600 bg-rose-50' ?> px-2 py-1 rounded-lg">
                            <i class="fa-solid fa-arrow-<?= $chartChange >= 0 ? 'up' : 'down' ?> text-[8px]"></i>
                            <?= ($chartChange >= 0 ? '+' : '') . $chartChange ?>% vs bulan lalu
                        </span>
                        <?php endif; ?>
                        <a href="index.php?page=reports_management_owner" class="text-xs font-bold text-blue-600 hover:underline">Detail →</a>
                    </div>
                </div>
                <div class="p-6">
                    <div class="chart-wrapper">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Staff Performance -->
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex flex-col gap-4">
                <div class="flex items-center justify-between border-b border-slate-50 pb-3">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Top Staff</h3>
                    <a href="index.php?page=manage_staff_owner" class="text-[10px] font-bold text-blue-600 hover:underline">Lihat semua →</a>
                </div>

                <div class="space-y-3 text-xs font-medium flex-1">
                    <?php
                    $rankColors = [
                        ['bg-amber-100 text-amber-700', '#2563eb'],
                        ['bg-slate-200 text-slate-600',  '#7c3aed'],
                        ['bg-slate-200 text-slate-500',  '#059669'],
                    ];
                    foreach ($topStaff as $i => $staff):
                        $pct = $maxOrders > 0 ? round(($staff['total_order'] / $maxOrders) * 100) : 0;
                        $rankClass  = $rankColors[$i][0] ?? 'bg-slate-100 text-slate-500';
                        $barColor   = $rankColors[$i][1] ?? '#64748b';
                        $ini        = inisial($staff['nama']);
                        $avatarBg   = avatarColor($i);
                        $avgRating  = round((float)$staff['avg_rating'], 1);
                    ?>
                    <div class="p-3 bg-slate-50 rounded-xl">
                        <div class="flex items-center gap-2.5 mb-2">
                            <div class="rank-badge <?= $rankClass ?>">#<?= $i + 1 ?></div>
                            <div class="w-7 h-7 text-white rounded-full flex items-center justify-center text-[10px] font-black"
                                 style="background: <?= $avatarBg ?>">
                                <?= $ini ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold text-slate-800 leading-none truncate"><?= htmlspecialchars($staff['nama']) ?></p>
                                <p class="text-[9px] text-slate-400 mt-0.5"><?= $staff['total_order'] ?> orders diproses</p>
                            </div>
                            <?php if ($avgRating > 0): ?>
                            <span class="text-[10px] font-bold text-slate-700 flex-shrink-0">
                                <i class="fa-solid fa-star text-amber-400 text-[9px]"></i> <?= number_format($avgRating, 1) ?>
                            </span>
                            <?php else: ?>
                            <span class="text-[10px] text-slate-400 flex-shrink-0">-</span>
                            <?php endif; ?>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width:<?= $pct ?>%;background:<?= $barColor ?>"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <?php if (empty($topStaff)): ?>
                    <div class="text-center py-4 text-slate-400 text-xs">Belum ada data staff</div>
                    <?php endif; ?>
                </div>

                <a href="index.php?page=manage_staff_owner"
                   class="flex items-center justify-center gap-2 w-full py-2.5 bg-slate-50 hover:bg-blue-50 hover:text-blue-600 text-slate-500 text-xs font-bold rounded-xl transition border border-slate-100 hover:border-blue-100">
                    <i class="fa-solid fa-user-plus text-xs"></i> Tambah Staff Baru
                </a>
            </div>
        </div>

        <!-- ═══ RECENT TRANSACTIONS TABLE ═══ -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-50 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Recent Transactions</h3>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">10 transaksi terbaru dari semua status</p>
                </div>
                <a href="index.php?page=reports_management_owner"
                   class="flex items-center gap-1.5 text-xs font-bold text-blue-600 hover:underline">
                    Lihat Semua Laporan <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <table class="w-full text-left text-xs font-medium text-slate-600 border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Order ID</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Check In</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Est. Selesai</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Prioritas</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-10 text-center text-slate-400 text-xs">
                            <i class="fa-regular fa-inbox text-2xl block mb-2"></i>
                            Belum ada transaksi
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($recentOrders as $idx => $order):
                        $isLate = strtotime($order['estimasi_selesai']) < time()
                               && !in_array($order['status_pesanan'], ['selesai','dibatalkan']);
                        $link   = detailLink($order['id'], $order['status_pesanan']);
                        $ini    = inisial($order['nama_customer'] ?? '?');
                        $bg     = avatarColor($idx);
                        $statusLabel = $order['status_pesanan'];
                        $isCompleted = in_array($statusLabel, ['selesai','dibatalkan']);
                    ?>
                    <tr class="transition cursor-pointer <?= $isLate ? 'late-row' : '' ?>"
                        onclick="window.location.href='<?= $link ?>'">
                        <td class="px-6 py-4 font-bold text-slate-800">
                            BL-<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 text-white rounded-full flex items-center justify-center text-[9px] font-black flex-shrink-0"
                                     style="background:<?= $bg ?>">
                                    <?= $ini ?>
                                </div>
                                <?= htmlspecialchars($order['nama_customer'] ?? '-') ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-slate-500">
                            <?= date('d M, H:i', strtotime($order['created_at'])) ?>
                        </td>
                        <td class="px-6 py-4 <?= $isLate ? 'text-rose-600 font-bold' : 'text-slate-500' ?>">
                            <?= date('d M, H:i', strtotime($order['estimasi_selesai'])) ?>
                            <?= $isLate ? ' ⚠' : '' ?>
                        </td>
                        <td class="px-6 py-4">
                            <?= badgePrioritas($order['prioritas'] ?? 'normal') ?>
                        </td>
                        <td class="px-6 py-4 font-bold text-slate-700">
                            Rp <?= number_format($order['total_tagihan'], 0, ',', '.') ?>
                        </td>
                        <td class="px-6 py-4">
                            <?= badgeStatus($order['status_pesanan']) ?>
                        </td>
                        <td class="px-6 py-4 text-right" onclick="event.stopPropagation()">
                            <a href="<?= $link ?>"
                               class="px-3 py-1.5 <?= $isLate ? 'bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white' : 'bg-slate-100 text-slate-600 hover:bg-blue-600 hover:text-white' ?> rounded-lg text-[10px] font-bold transition inline-block">
                                Detail
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-100 px-8 py-4 flex items-center justify-between">
        <p class="text-[10px] text-slate-400 font-medium">© <?= date('Y') ?> Blue Laundry · Owner Dashboard</p>
        <p class="text-[10px] text-slate-400 font-medium">Data diperbarui otomatis setiap 5 menit</p>
    </footer>

</div>

<!-- ═══ SCRIPTS ═══ -->
<script>
(function() {
    // Revenue Chart
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;

    const labels = <?= $chartLabels ?>;
    const data   = <?= $chartData ?>;

    new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Revenue',
                data,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37,99,235,0.07)',
                borderWidth: 2,
                pointRadius: 2.5,
                pointBackgroundColor: '#2563eb',
                pointHoverRadius: 5,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => 'Rp ' + ctx.raw.toLocaleString('id-ID')
                    },
                    backgroundColor: '#1e293b',
                    titleColor: '#94a3b8',
                    bodyColor: '#f8fafc',
                    titleFont: { family: 'Plus Jakarta Sans', size: 10 },
                    bodyFont: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
                    padding: 10,
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { family: 'Plus Jakarta Sans', size: 9 },
                        color: '#94a3b8',
                        maxTicksLimit: 10,
                        maxRotation: 0
                    },
                    border: { display: false }
                },
                y: {
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        font: { family: 'Plus Jakarta Sans', size: 9 },
                        color: '#94a3b8',
                        callback: v => {
                            if (v >= 1000000) return 'Rp ' + (v/1000000).toFixed(1) + 'jt';
                            if (v >= 1000)    return 'Rp ' + (v/1000).toFixed(0) + 'K';
                            return 'Rp ' + v;
                        }
                    },
                    border: { display: false }
                }
            }
        }
    });
})();

// Toast helper (bisa dipanggil dari halaman lain lewat sessionStorage)
function showToast(msg, type = 'success') {
    const t   = document.getElementById('toast');
    const msg_el = document.getElementById('toast-msg');
    msg_el.textContent = msg;
    t.className = 'show ' + type;
    setTimeout(() => t.className = '', 3000);
}

// Cek apakah ada flash message dari halaman sebelumnya
const flash = sessionStorage.getItem('flash');
if (flash) {
    const f = JSON.parse(flash);
    showToast(f.msg, f.type);
    sessionStorage.removeItem('flash');
}
</script>

</body>
</html>