<?php
/**
 * views/owner/detail_pesanan_processing.php
 * Variabel dari OwnerController::detailPesananProcessing():
 *   $order      - array (dari Order::getOrderById()), termasuk 'items', 'payment', 'review'
 *   $staffList  - array staff aktif (dari Order::getActiveStaffList())
 */

$ownerName = $ownerName ?? ($_SESSION['nama'] ?? 'Owner');

function rupiahL($angka) { return 'Rp ' . number_format((float) $angka, 0, ',', '.'); }

function inisialD($nama) {
    $parts = explode(' ', trim($nama ?? '-'));
    if (count($parts) >= 2) return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    return strtoupper(substr($nama ?? '-', 0, 2));
}

function statusInfoD($status) {
    $map = [
        'dijemput'     => ['Dijemput',   '#1d4ed8', '#eff6ff'],
        'dicuci'       => ['Dicuci',     '#15803d', '#f0fdf4'],
        'disetrika'    => ['Disetrika',  '#a16207', '#fefce8'],
        'siap_diambil' => ['Siap Ambil', '#047857', '#ecfdf5'],
        'selesai'      => ['Selesai',    '#475569', '#f1f5f9'],
        'dibatalkan'   => ['Dibatalkan', '#be123c', '#fff1f2'],
    ];
    return $map[$status] ?? [ucfirst($status), '#475569', '#f1f5f9'];
}

[$statusLabel, $statusColor, $statusBg] = statusInfoD($order['status_pesanan']);

// Urutan tahap proses, untuk dropdown "ubah status"
$urutanStatus = ['dijemput', 'dicuci', 'disetrika', 'siap_diambil'];
$totalItem    = $order['items'] ?? [];
$payment      = $order['payment'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Detail Pesanan BL-<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0f172a; margin: 0; padding: 20px 0; }
        .page-container {
            width: 1100px; margin: 0 auto; min-height: 100vh; background-color: #fff;
            box-shadow: 0 0 80px rgba(0,0,0,0.25); border-radius: 16px; overflow-x: hidden;
        }
        #toast {
            position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%) translateY(80px);
            background: #1e293b; color: white; padding: 12px 20px; border-radius: 12px;
            font-size: 13px; font-weight: 600; z-index: 9999; opacity: 0; transition: all .3s ease;
            display: flex; align-items: center; gap: 8px; pointer-events: none;
        }
        #toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
        #toast.success { background: #15803d; }
        #toast.error   { background: #be123c; }
    </style>
</head>
<body>
<div id="toast"><i class="fa-solid fa-circle-check"></i> <span id="toast-msg"></span></div>

<div class="page-container">

    <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center">
        <a href="index.php?page=dashboard_owner" class="flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-blue-600 no-underline">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black"><?= inisialD($ownerName) ?></div>
            <span class="text-xs font-bold text-slate-700"><?= htmlspecialchars($ownerName) ?></span>
        </div>
    </header>

    <main class="p-8 space-y-6">

        <!-- Title -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-lg font-extrabold text-slate-800">
                    Pesanan BL-<?= str_pad($order['id'], 4, '0', STR_PAD_LEFT) ?>
                </h1>
                <p class="text-xs text-slate-400 font-medium mt-0.5">
                    Dibuat <?= date('d M Y, H:i', strtotime($order['created_at'])) ?>
                </p>
            </div>
            <span class="px-3 py-1.5 rounded-full text-xs font-bold" style="background:<?= $statusBg ?>;color:<?= $statusColor ?>">
                <?= $statusLabel ?>
            </span>
        </div>

        <div class="grid grid-cols-3 gap-6">

            <!-- Kolom kiri: info customer & item -->
            <div class="col-span-2 space-y-6">

                <!-- Customer Info -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Customer</h3>
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black">
                            <?= inisialD($order['nama_customer']) ?>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-slate-800 leading-none"><?= htmlspecialchars($order['nama_customer'] ?? '-') ?></p>
                            <p class="text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($order['hp_customer'] ?? '-') ?> · <?= htmlspecialchars($order['email_customer'] ?? '-') ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Alamat Pengiriman</p>
                            <p class="text-slate-700 font-medium"><?= htmlspecialchars($order['alamat_pengiriman'] ?? '-') ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Prioritas</p>
                            <p class="text-slate-700 font-medium"><?= htmlspecialchars($order['prioritas'] ?? 'Normal') ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Jadwal Pickup</p>
                            <p class="text-slate-700 font-medium"><?= $order['jadwal_pickup'] ? date('d M Y, H:i', strtotime($order['jadwal_pickup'])) : '-' ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Estimasi Selesai</p>
                            <p class="text-slate-700 font-medium"><?= $order['estimasi_selesai'] ? date('d M Y, H:i', strtotime($order['estimasi_selesai'])) : '-' ?></p>
                        </div>
                        <?php if (!empty($order['catatan'])): ?>
                        <div class="col-span-2">
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Catatan</p>
                            <p class="text-slate-700 font-medium"><?= htmlspecialchars($order['catatan']) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="bg-white border border-slate-100 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-50">
                        <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Item Pesanan</h3>
                    </div>
                    <table class="w-full text-left text-xs font-medium text-slate-600 border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100">
                                <th class="px-5 py-2.5 text-[9px] font-bold text-slate-400 uppercase">Layanan</th>
                                <th class="px-5 py-2.5 text-[9px] font-bold text-slate-400 uppercase">Berat/Qty</th>
                                <th class="px-5 py-2.5 text-[9px] font-bold text-slate-400 uppercase text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php if (empty($totalItem)): ?>
                            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-400">Tidak ada item</td></tr>
                            <?php else: foreach ($totalItem as $it): ?>
                            <tr>
                                <td class="px-5 py-3 font-bold text-slate-800"><?= htmlspecialchars($it['nama_layanan']) ?></td>
                                <td class="px-5 py-3"><?= $it['jumlah_berat'] ?> <?= htmlspecialchars($it['satuan']) ?></td>
                                <td class="px-5 py-3 text-right font-bold text-slate-700"><?= rupiahL($it['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50">
                                <td colspan="2" class="px-5 py-3 font-bold text-slate-800 text-right">Total Tagihan</td>
                                <td class="px-5 py-3 text-right font-black text-blue-600"><?= rupiahL($order['total_tagihan']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Payment Info -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Pembayaran</h3>
                    <?php if ($payment): ?>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-500">Metode: <span class="font-bold text-slate-800"><?= htmlspecialchars($payment['metode_bayar']) ?></span></span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $payment['status_pembayaran'] === 'paid' ? 'bg-emerald-50 text-emerald-600' : ($payment['status_pembayaran'] === 'failed' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600') ?>">
                            <?= ucfirst($payment['status_pembayaran']) ?>
                        </span>
                    </div>
                    <?php else: ?>
                    <p class="text-xs text-slate-400">Belum ada data pembayaran</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Kolom kanan: aksi -->
            <div class="space-y-5 no-print">
                <!-- Update Status -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Update Status</h3>
                    <select id="statusSelect" class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl text-slate-600 mb-2 focus:outline-none focus:border-blue-400">
                        <?php foreach ($urutanStatus as $st): [$lbl] = statusInfoD($st); ?>
                        <option value="<?= $st ?>" <?= $st === $order['status_pesanan'] ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button onclick="updateStatus()" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition">
                        Update Status
                    </button>
                </div>

                <!-- Update Estimasi -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Estimasi Selesai</h3>
                    <input type="datetime-local" id="estimasiInput"
                           value="<?= $order['estimasi_selesai'] ? date('Y-m-d\TH:i', strtotime($order['estimasi_selesai'])) : '' ?>"
                           class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl text-slate-600 mb-2 focus:outline-none focus:border-blue-400">
                    <button onclick="updateEstimasi()" class="w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Update Estimasi
                    </button>
                </div>

                <!-- Cancel -->
                <button onclick="cancelOrder()" class="w-full py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-xl transition border border-rose-100">
                    <i class="fa-solid fa-ban text-xs"></i> Batalkan Pesanan
                </button>
            </div>
        </div>
    </main>
</div>

<script>
const ORDER_ID = <?= (int) $order['id'] ?>;

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    t.className = 'show ' + type;
    setTimeout(() => t.className = '', 3000);
}

async function callApi(action, params = {}) {
    const body = new URLSearchParams({ action, order_id: ORDER_ID, ...params });
    const res = await fetch('index.php?page=owner_api', { method: 'POST', body });
    return res.json();
}

async function updateStatus() {
    const status = document.getElementById('statusSelect').value;
    const data = await callApi('update_order_status', { status_pesanan: status });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 800);
}

async function updateEstimasi() {
    const val = document.getElementById('estimasiInput').value;
    if (!val) { showToast('Pilih tanggal & waktu estimasi', 'error'); return; }
    const data = await callApi('update_order_estimasi', { estimasi_selesai: val });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 800);
}

async function cancelOrder() {
    if (!confirm('Yakin ingin membatalkan pesanan ini?')) return;
    const data = await callApi('cancel_order', { alasan: '-' });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.href = 'index.php?page=dashboard_owner', 1000);
}
</script>

</body>
</html>