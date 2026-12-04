<?php
/**
 * views/owner/reports_management.php
 * Variabel yang disiapkan oleh OwnerController::reportsManagement():
 *   $startDate         - string tanggal awal filter (Y-m-d)
 *   $endDate           - string tanggal akhir filter (Y-m-d)
 *   $revenueData       - array (dari Analytics::getRevenueByDate())
 *   $paymentStats      - array (dari Analytics::getPaymentMethodStats())
 *   $ordersByStatus    - array key=>jumlah (dari Analytics::getOrdersByStatus())
 *   $topCustomers      - array (dari Analytics::getTopCustomers())
 *   $topServices       - array (dari Analytics::getTopServices())
 *   $staffPerformance  - array (dari Analytics::getStaffPerformance())
 */

// Controller belum mengirim $ownerName, fallback ke session supaya tidak warning.
$ownerName = $ownerName ?? ($_SESSION['nama'] ?? 'Owner');

// ── Helper: format Rupiah singkat (untuk card) ─────────────────────────────
function rupiahSingkat($angka) {
    $angka = (float) $angka;
    if ($angka >= 1000000) {
        return 'Rp ' . number_format($angka / 1000000, 1, ',', '.') . 'jt';
    }
    if ($angka >= 1000) {
        return 'Rp ' . number_format($angka / 1000, 0, ',', '.') . 'K';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// ── Helper: format Rupiah lengkap (untuk tabel) ────────────────────────────
function rupiahLengkap($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// ── Helper: inisial dari nama ──────────────────────────────────────────────
function inisial($nama) {
    $parts = explode(' ', trim($nama));
    if (count($parts) >= 2) return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    return strtoupper(substr($nama, 0, 2));
}

// ── Helper: warna avatar berdasarkan index ─────────────────────────────────
function avatarColor($index) {
    $colors = ['#2563eb', '#7c3aed', '#059669', '#d97706', '#dc2626', '#0891b2', '#db2777'];
    return $colors[$index % count($colors)];
}

// ── Helper: label & warna status pesanan ───────────────────────────────────
function statusInfo($status) {
    $map = [
        'dijemput'     => ['Dijemput',   '#2563eb', '#eff6ff'],
        'dicuci'       => ['Dicuci',     '#15803d', '#f0fdf4'],
        'disetrika'    => ['Disetrika',  '#a16207', '#fefce8'],
        'siap_diambil' => ['Siap Ambil', '#047857', '#ecfdf5'],
        'selesai'      => ['Selesai',    '#475569', '#f1f5f9'],
        'dibatalkan'   => ['Dibatalkan', '#be123c', '#fff1f2'],
    ];
    return $map[$status] ?? [ucfirst($status), '#475569', '#f1f5f9'];
}

// ── Breakdown status pesanan (seluruh waktu, sesuai Analytics::getOrdersByStatus) ─
$totalOrderSemua = array_sum($ordersByStatus ?? []);

// ── Data metode pembayaran (sudah terfilter sesuai periode) ────────────────
$paymentLabels       = json_encode(array_map(fn($p) => $p['metode_bayar'], $paymentStats ?? []));
$paymentValues       = json_encode(array_map(fn($p) => (float) $p['total'], $paymentStats ?? []));
$totalTransaksiPaid  = array_sum(array_map(fn($p) => (int) $p['jumlah'], $paymentStats ?? []));
$totalRevenuePaid    = array_sum(array_map(fn($p) => (float) $p['total'], $paymentStats ?? []));
$avgPerTransaksi     = $totalTransaksiPaid > 0 ? $totalRevenuePaid / $totalTransaksiPaid : 0;

// ── Data chart revenue ──────────────────────────────────────────────────────
$chartLabels = json_encode($revenueData['labels'] ?? []);
$chartData   = json_encode($revenueData['data']   ?? []);
$totalBulan  = $revenueData['total_bulan']      ?? 0;
$totalLalu   = $revenueData['total_bulan_lalu'] ?? 0;
$chartChange = $revenueData['change_percent']   ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Reports & Analytics</title>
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

        .stat-icon {
            width: 40px; height: 40px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }
        .chart-wrapper { position: relative; height: 220px; }
        .donut-wrapper { position: relative; height: 200px; }
        tbody tr:hover { background: #f8fafc; }

        @media print {
            body { background: white; padding: 0; }
            .page-container { width: 100%; box-shadow: none; border-radius: 0; }
            header, footer, .no-print { display: none !important; }
        }
    </style>
</head>
<body>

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
                   class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 transition">Dashboard</a>
                <a href="index.php?page=manage_staff_owner"
                   class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 transition">Manage Staff</a>
                <a href="index.php?page=reports_management_owner"
                   class="px-4 py-4 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">Reports</a>
            </nav>
        </div>
        <div class="flex items-center gap-3">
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

        <!-- ═══ TITLE + FILTER ═══ -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">Reports & Analytics</h1>
                <p class="text-xs text-slate-400 font-medium mt-0.5">
                    Periode: <?= date('d M Y', strtotime($startDate)) ?> — <?= date('d M Y', strtotime($endDate)) ?>
                </p>
            </div>
            <div class="flex items-center gap-2 no-print">
                <form action="index.php" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="page" value="reports_management_owner">
                    <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>"
                           class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl text-slate-600 focus:outline-none focus:border-blue-400">
                    <span class="text-slate-300 text-xs">—</span>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>"
                           class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl text-slate-600 focus:outline-none focus:border-blue-400">
                    <button type="submit"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition">
                        Terapkan
                    </button>
                </form>
                <button onclick="window.print()"
                        class="flex items-center gap-1.5 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-print text-xs"></i> Cetak
                </button>
            </div>
        </div>

        <!-- ═══ STAT CARDS ═══ -->
        <div class="grid grid-cols-4 gap-4">

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-blue-50 text-blue-600">
                    <i class="fa-solid fa-money-bill-wave text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Revenue Periode Ini</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= rupiahSingkat($totalBulan) ?></p>
                    <span class="text-[10px] font-bold block mt-1.5 <?= $chartChange >= 0 ? 'text-emerald-600' : 'text-rose-500' ?>">
                        <i class="fa-solid fa-arrow-<?= $chartChange >= 0 ? 'up' : 'down' ?>"></i>
                        <?= ($chartChange >= 0 ? '+' : '') . $chartChange ?>% vs periode sebelumnya
                    </span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-slate-100 text-slate-500">
                    <i class="fa-solid fa-clock-rotate-left text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Revenue Bulan Lalu</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= rupiahSingkat($totalLalu) ?></p>
                    <span class="text-[10px] text-slate-400 font-medium block mt-1.5">Pembanding</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-violet-50 text-violet-600">
                    <i class="fa-solid fa-receipt text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Transaksi Lunas</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= $totalTransaksiPaid ?></p>
                    <span class="text-[10px] text-slate-400 font-medium block mt-1.5">Dalam periode terpilih</span>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-start gap-4">
                <div class="stat-icon bg-amber-50 text-amber-600">
                    <i class="fa-solid fa-coins text-base"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Avg / Transaksi</p>
                    <p class="text-xl font-black text-slate-800 mt-1 leading-none"><?= rupiahSingkat($avgPerTransaksi) ?></p>
                    <span class="text-[10px] text-slate-400 font-medium block mt-1.5">Rata-rata nilai bayar</span>
                </div>
            </div>
        </div>

        <!-- ═══ ROW: Revenue Chart + Payment Methods ═══ -->
        <div class="grid grid-cols-3 gap-6">

            <div class="col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 pt-5 pb-4 border-b border-slate-50">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Tren Revenue</h3>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">Sesuai periode filter di atas</p>
                </div>
                <div class="p-6">
                    <div class="chart-wrapper">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                <div class="px-6 pt-5 pb-4 border-b border-slate-50">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Metode Pembayaran</h3>
                    <p class="text-[10px] text-slate-400 font-medium mt-0.5">Distribusi revenue (lunas)</p>
                </div>
                <div class="p-6 flex-1 flex flex-col">
                    <?php if (empty($paymentStats)): ?>
                        <div class="flex-1 flex items-center justify-center text-slate-400 text-xs">Belum ada data</div>
                    <?php else: ?>
                        <div class="donut-wrapper">
                            <canvas id="paymentChart"></canvas>
                        </div>
                        <div class="mt-4 space-y-2">
                            <?php foreach ($paymentStats as $i => $p): ?>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="flex items-center gap-2 font-medium text-slate-600">
                                    <span class="w-2.5 h-2.5 rounded-full" style="background:<?= avatarColor($i) ?>"></span>
                                    <?= htmlspecialchars($p['metode_bayar']) ?>
                                </span>
                                <span class="font-bold text-slate-800"><?= rupiahLengkap($p['total']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══ ORDERS BY STATUS ═══ -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-1">Distribusi Status Pesanan</h3>
            <p class="text-[10px] text-slate-400 font-medium mb-4">Seluruh waktu, total <?= $totalOrderSemua ?> pesanan</p>
            <div class="grid grid-cols-6 gap-3">
                <?php foreach (($ordersByStatus ?? []) as $status => $jumlah):
                    [$label, $color, $bg] = statusInfo($status);
                    $pct = $totalOrderSemua > 0 ? round(($jumlah / $totalOrderSemua) * 100, 1) : 0;
                ?>
                <div class="p-4 rounded-xl text-center" style="background:<?= $bg ?>">
                    <p class="text-lg font-black" style="color:<?= $color ?>"><?= $jumlah ?></p>
                    <p class="text-[10px] font-bold mt-0.5" style="color:<?= $color ?>"><?= $label ?></p>
                    <p class="text-[9px] text-slate-400 mt-0.5"><?= $pct ?>%</p>
                </div>
                <?php endforeach; ?>
                <?php if (empty($ordersByStatus)): ?>
                <div class="col-span-6 text-center text-slate-400 text-xs py-4">Belum ada data pesanan</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══ TOP SERVICES ═══ -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-50">
                <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Layanan Terpopuler</h3>
            </div>
            <table class="w-full text-left text-xs font-medium text-slate-600 border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Layanan</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Kategori</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Harga</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total Dipesan</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total Berat</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider text-right">Revenue</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (empty($topServices)): ?>
                    <tr><td colspan="6" class="px-6 py-8 text-center text-slate-400 text-xs">Belum ada data layanan</td></tr>
                    <?php else: foreach ($topServices as $s): ?>
                    <tr>
                        <td class="px-6 py-3 font-bold text-slate-800"><?= htmlspecialchars($s['nama_layanan']) ?></td>
                        <td class="px-6 py-3"><?= htmlspecialchars($s['kategori']) ?></td>
                        <td class="px-6 py-3"><?= rupiahLengkap($s['harga']) ?> / <?= htmlspecialchars($s['satuan']) ?></td>
                        <td class="px-6 py-3"><?= $s['total_dipesan'] ?>x</td>
                        <td class="px-6 py-3"><?= number_format((float)$s['total_berat'], 1) ?> <?= htmlspecialchars($s['satuan']) ?></td>
                        <td class="px-6 py-3 text-right font-bold text-slate-800"><?= rupiahLengkap($s['total_revenue']) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ═══ ROW: Top Customers + Staff Performance ═══ -->
        <div class="grid grid-cols-2 gap-6">

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-50">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Top Customers</h3>
                </div>
                <div class="divide-y divide-slate-50">
                    <?php if (empty($topCustomers)): ?>
                    <div class="px-6 py-8 text-center text-slate-400 text-xs">Belum ada data customer</div>
                    <?php else: foreach ($topCustomers as $i => $c): ?>
                    <div class="px-6 py-3 flex items-center gap-3">
                        <div class="w-7 h-7 text-white rounded-full flex items-center justify-center text-[10px] font-black flex-shrink-0"
                             style="background:<?= avatarColor($i) ?>">
                            <?= inisial($c['nama']) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-800 leading-none truncate"><?= htmlspecialchars($c['nama']) ?></p>
                            <p class="text-[10px] text-slate-400 mt-0.5"><?= $c['total_order'] ?> pesanan</p>
                        </div>
                        <p class="text-xs font-bold text-slate-700 flex-shrink-0"><?= rupiahLengkap($c['total_belanja']) ?></p>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-50">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Staff Performance</h3>
                </div>
                <div class="divide-y divide-slate-50">
                    <?php if (empty($staffPerformance)): ?>
                    <div class="px-6 py-8 text-center text-slate-400 text-xs">Belum ada data staff</div>
                    <?php else: foreach ($staffPerformance as $i => $st): ?>
                    <div class="px-6 py-3 flex items-center gap-3">
                        <div class="w-7 h-7 text-white rounded-full flex items-center justify-center text-[10px] font-black flex-shrink-0"
                             style="background:<?= avatarColor($i) ?>">
                            <?= inisial($st['nama']) ?>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-800 leading-none truncate"><?= htmlspecialchars($st['nama']) ?></p>
                            <p class="text-[10px] text-slate-400 mt-0.5">
                                <?= $st['total_order'] ?> order selesai ·
                                <?= $st['status_aktif'] ? 'Aktif' : 'Nonaktif' ?>
                            </p>
                        </div>
                        <?php if ((float)$st['avg_rating'] > 0): ?>
                        <p class="text-xs font-bold text-slate-700 flex-shrink-0">
                            <i class="fa-solid fa-star text-amber-400 text-[10px]"></i> <?= number_format((float)$st['avg_rating'], 1) ?>
                        </p>
                        <?php else: ?>
                        <p class="text-[10px] text-slate-400 flex-shrink-0">-</p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-100 px-8 py-4 flex items-center justify-between">
        <p class="text-[10px] text-slate-400 font-medium">© <?= date('Y') ?> Blue Laundry · Reports & Analytics</p>
        <p class="text-[10px] text-slate-400 font-medium">Data diperbarui sesuai periode filter</p>
    </footer>

</div>

<script>
(function() {
    const ctx = document.getElementById('revenueChart');
    if (ctx) {
        new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: <?= $chartLabels ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?= $chartData ?>,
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
                        callbacks: { label: c => 'Rp ' + c.raw.toLocaleString('id-ID') },
                        backgroundColor: '#1e293b', titleColor: '#94a3b8', bodyColor: '#f8fafc',
                        titleFont: { family: 'Plus Jakarta Sans', size: 10 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
                        padding: 10, cornerRadius: 8
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 9 }, color: '#94a3b8', maxTicksLimit: 10, maxRotation: 0 }, border: { display: false } },
                    y: {
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            font: { size: 9 }, color: '#94a3b8',
                            callback: v => v >= 1000000 ? 'Rp ' + (v/1000000).toFixed(1) + 'jt' : (v >= 1000 ? 'Rp ' + (v/1000).toFixed(0) + 'K' : 'Rp ' + v)
                        },
                        border: { display: false }
                    }
                }
            }
        });
    }

    const donutCtx = document.getElementById('paymentChart');
    if (donutCtx) {
        new Chart(donutCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?= $paymentLabels ?>,
                datasets: [{
                    data: <?= $paymentValues ?>,
                    backgroundColor: ['#2563eb','#7c3aed','#059669','#d97706','#dc2626','#0891b2','#db2777'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: { label: c => c.label + ': Rp ' + c.raw.toLocaleString('id-ID') },
                        backgroundColor: '#1e293b', titleColor: '#94a3b8', bodyColor: '#f8fafc',
                        bodyFont: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
                        padding: 10, cornerRadius: 8
                    }
                }
            }
        });
    }
})();
</script>

</body>
</html>