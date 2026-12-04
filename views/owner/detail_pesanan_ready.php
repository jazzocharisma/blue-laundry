<?php
/**
 * views/owner/detail_pesanan_ready.php
 * Variabel dari OwnerController::detailPesananReady():
 *   $order  - array (dari Order::getOrderById()), status = 'siap_diambil'
 */

$ownerName = $ownerName ?? ($_SESSION['nama'] ?? 'Owner');

function rupiahLR($angka) { return 'Rp ' . number_format((float) $angka, 0, ',', '.'); }

function inisialR($nama) {
    $parts = explode(' ', trim($nama ?? '-'));
    if (count($parts) >= 2) return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    return strtoupper(substr($nama ?? '-', 0, 2));
}

$totalItem = $order['items']   ?? [];
$payment   = $order['payment'] ?? null;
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
            <div class="w-7 h-7 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black"><?= inisialR($ownerName) ?></div>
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
            <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                Siap Diambil
            </span>
        </div>

        <!-- Banner siap diambil -->
        <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-5 flex items-center gap-4">
            <div class="w-10 h-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-box-open text-base"></i>
            </div>
            <div>
                <p class="text-sm font-extrabold text-emerald-800">Pesanan siap diambil oleh customer</p>
                <p class="text-xs text-emerald-600 font-medium mt-0.5">
                    Konfirmasi pembayaran dan selesaikan pesanan setelah customer mengambil barang.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-6">

            <!-- Kolom kiri: info & items -->
            <div class="col-span-2 space-y-6">

                <!-- Customer Info -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Customer</h3>
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black">
                            <?= inisialR($order['nama_customer']) ?>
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
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Staff Bertugas</p>
                            <p class="text-slate-700 font-medium"><?= htmlspecialchars($order['nama_staff'] ?? 'Belum ditugaskan') ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Estimasi Selesai</p>
                            <p class="text-slate-700 font-medium"><?= $order['estimasi_selesai'] ? date('d M Y, H:i', strtotime($order['estimasi_selesai'])) : '-' ?></p>
                        </div>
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
                                <td class="px-5 py-3 text-right font-bold text-slate-700"><?= rupiahLR($it['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50">
                                <td colspan="2" class="px-5 py-3 font-bold text-slate-800 text-right">Total Tagihan</td>
                                <td class="px-5 py-3 text-right font-black text-blue-600"><?= rupiahLR($order['total_tagihan']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Kolom kanan: aksi -->
            <div class="space-y-5">

                <!-- Status Pembayaran -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Pembayaran</h3>
                    <?php if ($payment): ?>
                    <div class="flex items-center justify-between text-xs mb-3">
                        <span class="text-slate-500">Metode: <span class="font-bold text-slate-800"><?= htmlspecialchars($payment['metode_bayar']) ?></span></span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $payment['status_pembayaran'] === 'paid' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' ?>">
                            <?= ucfirst($payment['status_pembayaran']) ?>
                        </span>
                    </div>
                    <?php if ($payment['status_pembayaran'] !== 'paid'): ?>
                    <div>
                        <p class="text-[9px] font-bold text-slate-400 uppercase mb-1.5">Metode Pembayaran</p>
                        <select id="metodeBayar" class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl text-slate-600 mb-2 focus:outline-none focus:border-blue-400">
                            <?php foreach (['Cash','QRIS','E-Wallet','Transfer'] as $m): ?>
                            <option value="<?= $m ?>" <?= $payment['metode_bayar'] === $m ? 'selected' : '' ?>><?= $m ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button onclick="confirmPayment()"
                                class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition">
                            <i class="fa-solid fa-check text-xs"></i> Konfirmasi Pembayaran
                        </button>
                    </div>
                    <?php else: ?>
                    <p class="text-xs text-emerald-600 font-bold">Pembayaran sudah dikonfirmasi</p>
                    <?php endif; ?>
                    <?php else: ?>
                    <p class="text-xs text-slate-400 mb-3">Belum ada data pembayaran</p>
                    <select id="metodeBayar" class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-xl text-slate-600 mb-2 focus:outline-none focus:border-blue-400">
                        <?php foreach (['Cash','QRIS','E-Wallet','Transfer'] as $m): ?>
                        <option value="<?= $m ?>"><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button onclick="confirmPayment()"
                            class="w-full py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition">
                        <i class="fa-solid fa-check text-xs"></i> Konfirmasi Pembayaran
                    </button>
                    <?php endif; ?>
                </div>

                <!-- Selesaikan Pesanan -->
                <button onclick="confirmPickup()"
                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition">
                    <i class="fa-solid fa-bag-shopping text-xs"></i> Tandai Sudah Diambil
                </button>

                <!-- Cancel -->
                <button onclick="cancelOrder()"
                        class="w-full py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-xl transition border border-rose-100">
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
    const res  = await fetch('index.php?page=owner_api', { method: 'POST', body });
    return res.json();
}

async function confirmPayment() {
    const el = document.getElementById('metodeBayar');
    const metode = el ? el.value : 'Cash';
    const data = await callApi('confirm_payment', { metode_bayar: metode });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 800);
}

async function confirmPickup() {
    if (!confirm('Tandai pesanan ini sebagai sudah diambil oleh customer?')) return;
    const data = await callApi('confirm_pickup');
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.href = 'index.php?page=dashboard_owner', 1000);
}

async function cancelOrder() {
    const alasan = prompt('Masukkan alasan pembatalan:');
    if (!alasan) return;
    const data = await callApi('cancel_order', { alasan });
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.href = 'index.php?page=dashboard_owner', 1000);
}
</script>

</body>
</html>