<?php
// views/customer/history.php
// Variabel yang tersedia dari controller:
//   $orders        — array riwayat order
//   $filter_status — filter status aktif
//   $sort          — sorting aktif

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($datetime) {
    if (!$datetime) return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int)date('m', $ts)] . ' ' . date('Y', $ts);
}

function statusBadge($status) {
    return match($status) {
        'selesai'    => ['label' => 'Selesai',    'class' => 'text-emerald-600 bg-emerald-50'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'class' => 'text-rose-600 bg-rose-50'],
        default      => ['label' => ucfirst($status), 'class' => 'text-slate-600 bg-slate-100'],
    };
}

function prioritasBadge($prioritas) {
    return match(strtolower($prioritas)) {
        'express' => ['label' => 'Express', 'class' => 'text-amber-600 bg-amber-50'],
        default   => ['label' => 'Reguler', 'class' => 'text-blue-600 bg-blue-50'],
    };
}

function metodeBayarIcon($metode) {
    return match($metode) {
        'QRIS'     => 'fa-qrcode',
        'E-Wallet' => 'fa-mobile-screen-button',
        'Transfer' => 'fa-building-columns',
        default    => 'fa-money-bill-wave',
    };
}

function formatOrderId($id) {
    return 'BL-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

$nama_customer = $_SESSION['nama'] ?? 'Customer';
$inisial       = strtoupper(substr($nama_customer, 0, 1));
$totalOrders   = count($orders);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry — Riwayat Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background-color: #ffffff; box-shadow: 0 0 50px rgba(0,0,0,0.05); position: relative; overflow-x: hidden; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

        /* Modal */
        .modal-wrap { transition: opacity 0.2s ease; }
        .modal-wrap.hidden { opacity: 0; pointer-events: none; }
        .modal-inner { transition: transform 0.25s cubic-bezier(0.34,1.56,0.64,1), opacity 0.2s ease; }
        .modal-wrap.hidden .modal-inner { transform: translateY(20px) scale(0.97); opacity: 0; }

        /* Rating stars */
        .star-btn { cursor:pointer; transition: transform 0.1s ease; }
        .star-btn:hover { transform: scale(1.2); }
        .star-btn.active i { color: #f59e0b; }
        .star-btn:not(.active) i { color: #e2e8f0; }

        /* Toast */
        #toast {
            position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(80px);
            background:#1e293b; color:#fff; padding:12px 20px; border-radius:12px;
            font-size:13px; font-weight:600; z-index:9999; opacity:0;
            transition:all .3s ease; display:flex; align-items:center; gap:8px; pointer-events:none;
        }
        #toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
        #toast.success { background:#15803d; }
        #toast.error   { background:#be123c; }

        .order-row { animation: fadeSlideIn 0.25s ease both; }
        @keyframes fadeSlideIn {
            from { opacity:0; transform:translateY(8px); }
            to   { opacity:1; transform:translateY(0); }
        }
    </style>
</head>
<body class="bg-slate-900 py-4">

<div id="toast"><i class="fa-solid fa-circle-check"></i><span id="toast-msg"></span></div>

<div class="page-container flex flex-col">

    <!-- ══ HEADER ══ -->
    <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center z-10">
        <div class="flex items-center gap-6" onclick="window.location.href='index.php?page=dashboard_customer'" style="cursor:pointer">
            <div class="w-9 h-9 bg-blue-600 text-white rounded-xl flex items-center justify-center font-black text-base shadow-md shadow-blue-500/20">B</div>
            <span class="font-black text-sm tracking-tight text-slate-800">Blue Laundry</span>
        </div>
        <nav class="flex gap-1">
            <a href="index.php?page=dashboard_customer" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">Track Order</a>
            <a href="index.php?page=new_order"          class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">New Order</a>
            <a href="index.php?page=history"            class="px-3.5 py-2 text-xs transition bg-blue-600 text-white font-bold rounded-lg">History</a>
            <a href="index.php?page=profile"            class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">My Profile</a>
        </nav>
        <div class="flex items-center gap-3">
            <button class="w-9 h-9 bg-slate-50 hover:bg-slate-100 rounded-full flex items-center justify-center text-slate-500 relative transition">
                <i class="fa-regular fa-bell"></i>
                <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full"></span>
            </button>
            <div class="w-8 h-8 bg-blue-50 text-blue-600 border border-blue-100 font-black text-xs rounded-full flex items-center justify-center">
                <?= htmlspecialchars($inisial) ?>
            </div>
        </div>
    </header>

    <!-- ══ MAIN ══ -->
    <main class="flex-1 bg-slate-50/50 p-8 space-y-6">

        <div class="flex justify-between items-end border-b border-slate-100 pb-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-800 tracking-tight">Riwayat Transaksi Laundry</h2>
                <p class="text-xs text-slate-400 font-medium mt-0.5">
                    <?php if ($totalOrders > 0): ?>
                        Menampilkan <span class="text-slate-600 font-semibold"><?= $totalOrders ?></span> transaksi
                    <?php else: ?>
                        Belum ada riwayat transaksi
                    <?php endif; ?>
                </p>
            </div>

            <form method="GET" action="index.php" class="flex gap-2 items-center" id="filter-form">
                <input type="hidden" name="page" value="history">
                <div class="relative">
                    <select name="status" onchange="document.getElementById('filter-form').submit()"
                        class="appearance-none bg-white border border-slate-200 text-xs text-slate-600 rounded-xl pl-3 pr-8 py-2 font-medium focus:outline-none focus:border-blue-400 cursor-pointer">
                        <option value="semua"      <?= $filter_status === 'semua'      ? 'selected' : '' ?>>Semua Status</option>
                        <option value="selesai"    <?= $filter_status === 'selesai'    ? 'selected' : '' ?>>Selesai</option>
                        <option value="dibatalkan" <?= $filter_status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px] pointer-events-none"></i>
                </div>
                <div class="relative">
                    <select name="sort" onchange="document.getElementById('filter-form').submit()"
                        class="appearance-none bg-white border border-slate-200 text-xs text-slate-600 rounded-xl pl-3 pr-8 py-2 font-medium focus:outline-none focus:border-blue-400 cursor-pointer">
                        <option value="terbaru"  <?= $sort === 'terbaru'  ? 'selected' : '' ?>>Terbaru</option>
                        <option value="terlama"  <?= $sort === 'terlama'  ? 'selected' : '' ?>>Terlama</option>
                        <option value="termahal" <?= $sort === 'termahal' ? 'selected' : '' ?>>Harga Tertinggi</option>
                        <option value="termurah" <?= $sort === 'termurah' ? 'selected' : '' ?>>Harga Terendah</option>
                    </select>
                    <i class="fa-solid fa-chevron-down absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-[10px] pointer-events-none"></i>
                </div>
            </form>
        </div>

        <?php if (empty($orders)): ?>
        <div class="flex flex-col items-center justify-center py-20 text-center">
            <div class="w-16 h-16 bg-slate-100 rounded-2xl flex items-center justify-center text-slate-400 text-2xl mb-4">
                <i class="fa-regular fa-folder-open"></i>
            </div>
            <p class="text-sm font-bold text-slate-600">Belum ada riwayat transaksi</p>
            <p class="text-xs text-slate-400 mt-1 mb-5">
                <?php if ($filter_status !== 'semua'): ?>
                    Tidak ada order dengan status "<?= htmlspecialchars($filter_status) ?>"
                <?php else: ?>
                    Transaksi yang sudah selesai akan muncul di sini
                <?php endif; ?>
            </p>
            <a href="index.php?page=new_order"
               class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition">
                + Buat Order Baru
            </a>
        </div>

        <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($orders as $index => $order):
                $badge      = statusBadge($order['status_pesanan']);
                $prioBadge  = prioritasBadge($order['prioritas']);
                $orderId    = formatOrderId($order['id']);
                $tanggal    = formatTanggal($order['created_at']);
                $total      = formatRupiah($order['total_tagihan']);
                $metodeIcon = metodeBayarIcon($order['metode_bayar'] ?? 'Cash');
                $layanan    = $order['nama_layanan_list'] ?? '-';
                $isSelesai  = $order['status_pesanan'] === 'selesai';
            ?>
            <div class="order-row p-4 bg-white border border-slate-100 rounded-2xl shadow-sm hover:shadow-md hover:border-slate-200 transition-all duration-200 flex justify-between items-center"
                 style="animation-delay: <?= min($index * 0.04, 0.24) ?>s">

                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm flex-shrink-0
                        <?= $isSelesai ? 'bg-emerald-50 text-emerald-500 border border-emerald-100' : 'bg-rose-50 text-rose-400 border border-rose-100' ?>">
                        <i class="fa-solid <?= $isSelesai ? 'fa-receipt' : 'fa-ban' ?>"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <p class="text-xs font-bold text-slate-800">Order ID: <?= $orderId ?></p>
                            <span class="text-[9px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-full <?= $prioBadge['class'] ?>">
                                <?= $prioBadge['label'] ?>
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-0.5">
                            <?= htmlspecialchars($layanan) ?>
                            <span class="mx-1 text-slate-200">·</span>
                            <?= $tanggal ?>
                        </p>
                        <?php if ($order['metode_bayar']): ?>
                        <p class="text-[10px] text-slate-400 mt-0.5">
                            <i class="fa-solid <?= $metodeIcon ?> mr-1 text-slate-300"></i>
                            <?= htmlspecialchars($order['metode_bayar']) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <p class="text-xs font-black text-slate-800"><?= $total ?></p>
                        <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full <?= $badge['class'] ?>">
                            <?= $badge['label'] ?>
                        </span>
                    </div>
                    <?php if ($isSelesai): ?>
                    <!-- Tombol Beri Review (hanya untuk order selesai) -->
                    <button onclick="bukaModalReview(<?= $order['id'] ?>)"
                        class="px-3 py-1.5 bg-amber-50 hover:bg-amber-500 hover:text-white text-amber-600 border border-amber-100 rounded-lg text-xs font-bold transition-all duration-200"
                        title="Beri ulasan">
                        <i class="fa-solid fa-star mr-1"></i> Review
                    </button>
                    <?php endif; ?>
                    <button onclick="bukaModal(<?= $order['id'] ?>)"
                        class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-700 rounded-lg text-xs font-bold transition-all duration-200">
                        Lihat Detail
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </main>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- MODAL: Detail Order (TIDAK DIUBAH, hanya ditambahkan section review)     -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div id="modal-overlay"
     class="modal-wrap hidden fixed inset-0 z-50 flex items-center justify-center"
     style="background: rgba(15,23,42,0.45); backdrop-filter: blur(4px);"
     onclick="tutupModal(event)">

    <div id="modal-box"
         class="modal-inner bg-white rounded-3xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden"
         onclick="event.stopPropagation()">

        <div class="flex justify-between items-center px-6 pt-6 pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-sm font-extrabold text-slate-800" id="modal-title">Detail Order</h3>
                <p class="text-[11px] text-slate-400 mt-0.5" id="modal-subtitle">–</p>
            </div>
            <button onclick="tutupModal()" class="w-8 h-8 bg-slate-100 hover:bg-slate-200 rounded-full flex items-center justify-center text-slate-500 text-xs transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div id="modal-loading" class="px-6 py-12 flex flex-col items-center gap-3 text-slate-400">
            <div class="w-8 h-8 border-2 border-blue-200 border-t-blue-500 rounded-full animate-spin"></div>
            <p class="text-xs font-medium">Memuat detail pesanan...</p>
        </div>

        <div id="modal-content" class="hidden">
            <div class="px-6 py-4 space-y-3">
                <div class="flex gap-2" id="modal-badges"></div>
                <div class="grid grid-cols-2 gap-3" id="modal-info-grid"></div>
            </div>

            <div class="px-6 pb-2">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Layanan Dipesan</p>
                <div class="bg-slate-50 rounded-2xl overflow-hidden border border-slate-100">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-slate-100">
                                <th class="text-left px-4 py-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Layanan</th>
                                <th class="text-right px-4 py-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Berat</th>
                                <th class="text-right px-4 py-2.5 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="modal-items-body"></tbody>
                    </table>
                </div>
            </div>

            <div class="px-6 py-4 flex justify-between items-center border-t border-slate-100 mt-2">
                <div id="modal-payment-info" class="text-xs text-slate-500"></div>
                <div class="text-right">
                    <p class="text-[10px] text-slate-400 font-medium">Total Tagihan</p>
                    <p class="text-base font-black text-slate-800" id="modal-total">–</p>
                </div>
            </div>

            <div id="modal-catatan-wrapper" class="hidden px-6 pb-4">
                <div class="bg-amber-50 border border-amber-100 rounded-xl px-4 py-3">
                    <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wider mb-1">Catatan</p>
                    <p class="text-xs text-amber-800" id="modal-catatan"></p>
                </div>
            </div>

            <!-- ── SECTION REVIEW (muncul hanya untuk order selesai) ── -->
            <div id="modal-review-section" class="hidden px-6 pb-4">
                <!-- Sudah direview -->
                <div id="review-existing" class="hidden bg-emerald-50 border border-emerald-100 rounded-xl px-4 py-3">
                    <div class="flex items-center justify-between mb-1">
                        <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider">Ulasan Anda</p>
                        <div id="review-stars-display" class="flex gap-0.5"></div>
                    </div>
                    <p class="text-xs text-emerald-800 italic" id="review-komentar-display">–</p>
                </div>
                <!-- Belum direview -->
                <div id="review-prompt" class="hidden bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-center">
                    <i class="fa-regular fa-star text-amber-400 text-xl block mb-1"></i>
                    <p class="text-xs font-bold text-slate-700">Bagaimana pengalaman Anda?</p>
                    <p class="text-[10px] text-slate-400 mt-0.5 mb-2">Ulasan Anda membantu kami berkembang</p>
                    <button id="btn-buka-review"
                        class="px-4 py-1.5 bg-amber-400 hover:bg-amber-500 text-white text-xs font-bold rounded-lg transition">
                        Beri Ulasan
                    </button>
                </div>
            </div>

            <div class="px-6 pb-6 pt-2">
                <button onclick="tutupModal()"
                    class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                    Tutup
                </button>
            </div>
        </div>

        <div id="modal-error" class="hidden px-6 py-10 flex flex-col items-center gap-2 text-center">
            <div class="w-12 h-12 bg-rose-50 rounded-2xl flex items-center justify-center text-rose-400 text-xl mb-1">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
            <p class="text-sm font-bold text-slate-700">Gagal memuat data</p>
            <p class="text-xs text-slate-400">Coba lagi beberapa saat</p>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════════════════════ -->
<!-- MODAL: Form Review                                                        -->
<!-- ══════════════════════════════════════════════════════════════════════════ -->
<div id="modal-review"
     class="modal-wrap hidden fixed inset-0 z-[60] flex items-center justify-center"
     style="background: rgba(15,23,42,0.55); backdrop-filter: blur(4px);"
     onclick="tutupModalReview(event)">

    <div class="modal-inner bg-white rounded-3xl shadow-2xl w-full max-w-md mx-4 overflow-hidden"
         onclick="event.stopPropagation()">

        <div class="px-6 pt-6 pb-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-800">Beri Ulasan</h3>
                <p class="text-[11px] text-slate-400 mt-0.5" id="review-order-label">–</p>
            </div>
            <button onclick="tutupModalReview()" class="w-8 h-8 bg-slate-100 hover:bg-slate-200 rounded-full flex items-center justify-center text-slate-500 text-xs transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="px-6 py-6 space-y-5">
            <input type="hidden" id="review-order-id">

            <!-- Rating bintang -->
            <div class="text-center">
                <p class="text-xs font-bold text-slate-600 mb-3">Seberapa puas Anda dengan layanan kami?</p>
                <div class="flex justify-center gap-2" id="star-container">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <button type="button" class="star-btn text-3xl" data-value="<?= $i ?>"
                        onclick="setRating(<?= $i ?>)">
                        <i class="fa-solid fa-star" style="color:#e2e8f0"></i>
                    </button>
                    <?php endfor; ?>
                </div>
                <p class="text-[10px] text-slate-400 mt-2" id="rating-label">Pilih rating</p>
            </div>

            <!-- Komentar -->
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                    Komentar <span class="text-slate-300 normal-case font-medium">(opsional)</span>
                </label>
                <textarea id="review-komentar" rows="3" maxlength="500"
                    placeholder="Ceritakan pengalaman Anda dengan layanan Blue Laundry..."
                    class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:border-blue-400 transition resize-none"
                    oninput="document.getElementById('komentar-count').textContent = this.value.length"></textarea>
                <p class="text-[10px] text-slate-400 text-right mt-1">
                    <span id="komentar-count">0</span>/500
                </p>
            </div>

            <p id="review-error" class="hidden text-xs text-rose-500 font-medium text-center"></p>
        </div>

        <div class="px-6 pb-6 flex gap-2">
            <button onclick="tutupModalReview()"
                class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                Batal
            </button>
            <button id="btn-submit-review" onclick="submitReview()"
                class="flex-1 py-2.5 bg-amber-400 hover:bg-amber-500 text-white text-xs font-bold rounded-xl transition">
                <i class="fa-solid fa-paper-plane mr-1"></i> Kirim Ulasan
            </button>
        </div>
    </div>
</div>

<script>
// ── Helpers ───────────────────────────────────────────────────────────────────
function formatRupiah(angka) {
    return 'Rp ' + Number(angka).toLocaleString('id-ID');
}
function formatTanggal(str) {
    if (!str) return '–';
    const bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
                   'Juli','Agustus','September','Oktober','November','Desember'];
    const d = new Date(str);
    return d.getDate() + ' ' + bulan[d.getMonth() + 1] + ' ' + d.getFullYear();
}
function formatOrderId(id) {
    return 'BL-' + String(id).padStart(4, '0');
}
function statusBadgeClass(s) {
    return s === 'selesai' ? 'text-emerald-600 bg-emerald-50' : 'text-rose-600 bg-rose-50';
}
function statusLabel(s) {
    return { selesai:'Selesai', dibatalkan:'Dibatalkan' }[s] || s;
}
function prioritasClass(p) {
    return p?.toLowerCase() === 'express' ? 'text-amber-600 bg-amber-50' : 'text-blue-600 bg-blue-50';
}
function metodeBayarIcon(m) {
    return { QRIS:'fa-qrcode', 'E-Wallet':'fa-mobile-screen-button', Transfer:'fa-building-columns' }[m] || 'fa-money-bill-wave';
}

function showToast(msg, type='success') {
    const t = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    t.className = 'show ' + type;
    setTimeout(() => t.className = '', 3500);
}

// ── Modal Detail ──────────────────────────────────────────────────────────────
function bukaModal(orderId) {
    document.getElementById('modal-overlay').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    muatDetailOrder(orderId);
}

function tutupModal(e) {
    if (e && e.target !== document.getElementById('modal-overlay')) return;
    document.getElementById('modal-overlay').classList.add('hidden');
    document.body.style.overflow = '';
    resetModal();
}

function resetModal() {
    document.getElementById('modal-loading').classList.remove('hidden');
    document.getElementById('modal-content').classList.add('hidden');
    document.getElementById('modal-error').classList.add('hidden');
    document.getElementById('modal-review-section').classList.add('hidden');
}

async function muatDetailOrder(orderId) {
    resetModal();
    try {
        const res  = await fetch(`index.php?page=order_detail&order_id=${orderId}`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message);
        await renderModal(data.order, data.items);
    } catch (err) {
        document.getElementById('modal-loading').classList.add('hidden');
        document.getElementById('modal-error').classList.remove('hidden');
    }
}

async function renderModal(order, items) {
    document.getElementById('modal-loading').classList.add('hidden');

    document.getElementById('modal-title').textContent    = 'Detail Order ' + formatOrderId(order.id);
    document.getElementById('modal-subtitle').textContent = formatTanggal(order.created_at);

    document.getElementById('modal-badges').innerHTML = `
        <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full ${statusBadgeClass(order.status_pesanan)}">
            ${statusLabel(order.status_pesanan)}
        </span>
        <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full ${prioritasClass(order.prioritas)}">
            ${order.prioritas || 'Reguler'}
        </span>
    `;

    document.getElementById('modal-info-grid').innerHTML = [
        { icon:'fa-calendar-days',  label:'Jadwal Pickup',    value: formatTanggal(order.jadwal_pickup) },
        { icon:'fa-calendar-check', label:'Estimasi Selesai', value: formatTanggal(order.estimasi_selesai) },
        { icon:'fa-location-dot',   label:'Alamat Pickup',    value: order.alamat_pengiriman || '–', full: true },
    ].map(item => `
        <div class="${item.full ? 'col-span-2' : ''} bg-slate-50 rounded-xl px-3 py-2.5">
            <p class="text-[9px] text-slate-400 font-semibold uppercase tracking-wider mb-0.5">
                <i class="fa-solid ${item.icon} mr-1"></i>${item.label}
            </p>
            <p class="text-xs font-semibold text-slate-700">${item.value}</p>
        </div>
    `).join('');

    document.getElementById('modal-items-body').innerHTML = items.length
        ? items.map(item => `
            <tr class="border-b border-slate-50 last:border-0">
                <td class="px-4 py-2.5">
                    <p class="font-semibold text-slate-700">${item.nama_layanan}</p>
                    <p class="text-[10px] text-slate-400">${item.kategori || ''}</p>
                </td>
                <td class="px-4 py-2.5 text-right text-slate-600 font-medium">${parseFloat(item.jumlah_berat)} ${item.satuan || 'kg'}</td>
                <td class="px-4 py-2.5 text-right font-bold text-slate-800">${formatRupiah(item.subtotal)}</td>
            </tr>
        `).join('')
        : `<tr><td colspan="3" class="px-4 py-4 text-center text-slate-400 text-xs">Tidak ada item</td></tr>`;

    document.getElementById('modal-total').textContent = formatRupiah(order.total_tagihan);

    if (order.metode_bayar) {
        const iconClass = metodeBayarIcon(order.metode_bayar);
        const statusPay = order.status_pembayaran || 'pending';
        const payColor  = statusPay === 'paid' ? 'text-emerald-600' : statusPay === 'failed' ? 'text-rose-500' : 'text-amber-500';
        document.getElementById('modal-payment-info').innerHTML = `
            <div class="flex items-center gap-1.5 mb-0.5">
                <i class="fa-solid ${iconClass} text-slate-400"></i>
                <span class="font-semibold text-slate-600">${order.metode_bayar}</span>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider ${payColor}">
                ${statusPay === 'paid' ? 'Lunas' : statusPay === 'failed' ? 'Gagal' : 'Belum Lunas'}
            </span>
        `;
    }

    if (order.catatan && order.catatan.trim()) {
        document.getElementById('modal-catatan').textContent = order.catatan;
        document.getElementById('modal-catatan-wrapper').classList.remove('hidden');
    } else {
        document.getElementById('modal-catatan-wrapper').classList.add('hidden');
    }

    // ── Tampilkan section review hanya untuk order selesai ──
    if (order.status_pesanan === 'selesai') {
        const reviewSection = document.getElementById('modal-review-section');
        reviewSection.classList.remove('hidden');

        // Cek apakah sudah direview
        const reviewRes  = await fetch(`index.php?page=get_review_status&order_id=${order.id}`);
        const reviewData = await reviewRes.json();

        if (reviewData.reviewed && reviewData.review) {
            const r = reviewData.review;
            // Tampilkan ulasan yang sudah ada
            document.getElementById('review-existing').classList.remove('hidden');
            document.getElementById('review-prompt').classList.add('hidden');
            document.getElementById('review-stars-display').innerHTML =
                [1,2,3,4,5].map(i =>
                    `<i class="fa-solid fa-star text-sm ${i <= r.rating ? 'text-amber-400' : 'text-slate-200'}"></i>`
                ).join('');
            document.getElementById('review-komentar-display').textContent = r.komentar || '(Tidak ada komentar)';
        } else {
            // Tampilkan prompt beri review
            document.getElementById('review-existing').classList.add('hidden');
            document.getElementById('review-prompt').classList.remove('hidden');
            document.getElementById('btn-buka-review').onclick = () => {
                tutupModal();
                bukaModalReview(order.id);
            };
        }
    }

    document.getElementById('modal-content').classList.remove('hidden');
}

// ── Modal Review ──────────────────────────────────────────────────────────────
let currentRating = 0;
const ratingLabels = ['','Sangat Buruk','Buruk','Cukup','Bagus','Sangat Bagus 🎉'];

function bukaModalReview(orderId) {
    // Reset form
    currentRating = 0;
    document.getElementById('review-order-id').value  = orderId;
    document.getElementById('review-order-label').textContent = 'Order ' + formatOrderId(orderId);
    document.getElementById('review-komentar').value  = '';
    document.getElementById('komentar-count').textContent = '0';
    document.getElementById('review-error').classList.add('hidden');
    setRating(0);

    document.getElementById('modal-review').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function tutupModalReview(e) {
    if (e && e.target !== document.getElementById('modal-review')) return;
    document.getElementById('modal-review').classList.add('hidden');
    document.body.style.overflow = '';
}

function setRating(value) {
    currentRating = value;
    const stars = document.querySelectorAll('.star-btn');
    stars.forEach((btn, i) => {
        const icon = btn.querySelector('i');
        icon.style.color = i < value ? '#f59e0b' : '#e2e8f0';
        // Scale efek pada bintang yang aktif
        btn.style.transform = i < value ? 'scale(1.1)' : 'scale(1)';
    });
    document.getElementById('rating-label').textContent = ratingLabels[value] || 'Pilih rating';
    document.getElementById('review-error').classList.add('hidden');
}

async function submitReview() {
    const orderId  = document.getElementById('review-order-id').value;
    const komentar = document.getElementById('review-komentar').value.trim();
    const errorEl  = document.getElementById('review-error');
    const submitBtn = document.getElementById('btn-submit-review');

    if (!currentRating) {
        errorEl.textContent = 'Pilih rating terlebih dahulu (1–5 bintang)';
        errorEl.classList.remove('hidden');
        return;
    }

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Mengirim...';

    const form = new FormData();
    form.append('order_id', orderId);
    form.append('rating',   currentRating);
    form.append('komentar', komentar);

    try {
        const res  = await fetch('index.php?page=add_review', { method:'POST', body:form });
        const data = await res.json();

        if (data.success) {
            tutupModalReview();
            showToast(data.message, 'success');
            // Reload setelah 1.5 detik supaya tombol Review di baris order hilang/update
            setTimeout(() => location.reload(), 1500);
        } else {
            errorEl.textContent = data.message;
            errorEl.classList.remove('hidden');
        }
    } catch {
        errorEl.textContent = 'Terjadi kesalahan koneksi, coba lagi';
        errorEl.classList.remove('hidden');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane mr-1"></i> Kirim Ulasan';
    }
}

// ── Keyboard ESC ─────────────────────────────────────────────────────────────
document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    if (!document.getElementById('modal-review').classList.contains('hidden')) {
        tutupModalReview();
    } else {
        document.getElementById('modal-overlay').classList.add('hidden');
        document.body.style.overflow = '';
        resetModal();
    }
});
</script>

</body>
</html>