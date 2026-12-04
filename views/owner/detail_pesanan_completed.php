<?php
/**
 * views/owner/detail_pesanan_completed.php
 * Variabel dari OwnerController::detailPesananCompleted():
 *   $order  - array (dari Order::getOrderById()), status = 'selesai' | 'dibatalkan'
 */

$ownerName = $ownerName ?? ($_SESSION['nama'] ?? 'Owner');

function rupiahLC($angka) { return 'Rp ' . number_format((float) $angka, 0, ',', '.'); }

function inisialC($nama) {
    $parts = explode(' ', trim($nama ?? '-'));
    if (count($parts) >= 2) return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    return strtoupper(substr($nama ?? '-', 0, 2));
}

$isCancelled = $order['status_pesanan'] === 'dibatalkan';
$totalItem   = $order['items']   ?? [];
$payment     = $order['payment'] ?? null;
$review      = $order['review']  ?? null;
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
    </style>
</head>
<body>

<div class="page-container">

    <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center">
        <a href="index.php?page=dashboard_owner" class="flex items-center gap-2 text-xs font-bold text-slate-500 hover:text-blue-600 no-underline">
            <i class="fa-solid fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <div class="flex items-center gap-2">
            <div class="w-7 h-7 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black"><?= inisialC($ownerName) ?></div>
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
            <span class="px-3 py-1.5 rounded-full text-xs font-bold <?= $isCancelled ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-600' ?>">
                <?= $isCancelled ? 'Dibatalkan' : 'Selesai' ?>
            </span>
        </div>

        <!-- Banner status akhir -->
        <?php if ($isCancelled): ?>
        <div class="bg-rose-50 border border-rose-100 rounded-2xl p-5 flex items-start gap-4">
            <div class="w-10 h-10 bg-rose-100 text-rose-600 rounded-xl flex items-center justify-center flex-shrink-0">
                <i class="fa-solid fa-ban text-base"></i>
            </div>
            <div>
                <p class="text-sm font-extrabold text-rose-800">Pesanan ini telah dibatalkan</p>
                <?php if (!empty($order['alasan_pembatalan'])): ?>
                <p class="text-xs text-rose-600 font-medium mt-0.5">Alasan: <?= htmlspecialchars($order['alasan_pembatalan']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-5 flex items-center gap-4">
            <div class="w-10 h-10 bg-slate-200 text-slate-600 rounded-xl flex items-center justify-center">
                <i class="fa-solid fa-circle-check text-base"></i>
            </div>
            <div>
                <p class="text-sm font-extrabold text-slate-800">Pesanan selesai</p>
                <p class="text-xs text-slate-500 font-medium mt-0.5">
                    Halaman ini hanya untuk melihat rekap. Tidak ada aksi yang tersedia.
                </p>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-3 gap-6">

            <!-- Kolom kiri: info & items -->
            <div class="col-span-2 space-y-6">

                <!-- Customer Info -->
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Customer</h3>
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black">
                            <?= inisialC($order['nama_customer']) ?>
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
                            <p class="text-slate-700 font-medium"><?= htmlspecialchars($order['nama_staff'] ?? '-') ?></p>
                        </div>
                        <div>
                            <p class="text-slate-400 font-bold uppercase text-[9px] mb-1">Jadwal Pickup</p>
                            <p class="text-slate-700 font-medium"><?= $order['jadwal_pickup'] ? date('d M Y, H:i', strtotime($order['jadwal_pickup'])) : '-' ?></p>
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
                                <td class="px-5 py-3 text-right font-bold text-slate-700"><?= rupiahLC($it['subtotal']) ?></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50">
                                <td colspan="2" class="px-5 py-3 font-bold text-slate-800 text-right">Total Tagihan</td>
                                <td class="px-5 py-3 text-right font-black text-blue-600"><?= rupiahLC($order['total_tagihan']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Review (jika ada) -->
                <?php if ($review): ?>
                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-3">Ulasan Customer</h3>
                    <div class="flex items-center gap-1 mb-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                        <i class="fa-solid fa-star text-sm <?= $i <= $review['rating'] ? 'text-amber-400' : 'text-slate-200' ?>"></i>
                        <?php endfor; ?>
                        <span class="text-xs font-bold text-slate-700 ml-1"><?= $review['rating'] ?>/5</span>
                    </div>
                    <?php if (!empty($review['komentar'])): ?>
                    <p class="text-xs text-slate-600 font-medium italic">"<?= htmlspecialchars($review['komentar']) ?>"</p>
                    <?php endif; ?>
                    <p class="text-[10px] text-slate-400 mt-1.5">
                        oleh <?= htmlspecialchars($review['nama_reviewer']) ?> ·
                        <?= date('d M Y', strtotime($review['created_at'])) ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Kolom kanan: ringkasan pembayaran (read-only) -->
            <div class="space-y-5">

                <div class="bg-white border border-slate-100 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider mb-4">Ringkasan</h3>
                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status Pesanan</span>
                            <span class="font-bold <?= $isCancelled ? 'text-rose-600' : 'text-slate-700' ?>">
                                <?= $isCancelled ? 'Dibatalkan' : 'Selesai' ?>
                            </span>
                        </div>
                        <?php if ($payment): ?>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Metode Bayar</span>
                            <span class="font-bold text-slate-700"><?= htmlspecialchars($payment['metode_bayar']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status Bayar</span>
                            <span class="font-bold <?= $payment['status_pembayaran'] === 'paid' ? 'text-emerald-600' : 'text-amber-600' ?>">
                                <?= ucfirst($payment['status_pembayaran']) ?>
                            </span>
                        </div>
                        <?php if ($payment['waktu_bayar']): ?>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Waktu Bayar</span>
                            <span class="font-bold text-slate-700"><?= date('d M Y, H:i', strtotime($payment['waktu_bayar'])) ?></span>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                        <div class="border-t border-slate-100 pt-3 flex justify-between">
                            <span class="font-bold text-slate-700">Total</span>
                            <span class="font-black text-blue-600"><?= rupiahLC($order['total_tagihan']) ?></span>
                        </div>
                    </div>
                </div>

                <a href="index.php?page=reports_management_owner"
                   class="flex items-center justify-center gap-2 w-full py-2.5 bg-slate-50 hover:bg-blue-50 hover:text-blue-600 text-slate-500 text-xs font-bold rounded-xl transition border border-slate-100 hover:border-blue-100">
                    <i class="fa-solid fa-chart-line text-xs"></i> Lihat Laporan
                </a>
            </div>
        </div>
    </main>
</div>

</body>
</html>