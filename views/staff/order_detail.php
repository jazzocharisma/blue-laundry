<?php
// views/staff/order_detail.php
// Variabel dari StaffController::orderDetail():
//   $order      array   — data order lengkap (+ customer, staff, payment)
//   $items      array   — baris order_items + nama layanan
//   $staffName  string  — nama staff login

// ── Helpers ──────────────────────────────────────────────────────────
function detailInitials(string $name): string {
    $words = explode(' ', trim($name));
    $i = strtoupper(substr($words[0], 0, 1));
    if (isset($words[1])) $i .= strtoupper(substr($words[1], 0, 1));
    return $i;
}

function detailRupiah(float $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function detailStatusCfg(string $s): array {
    return match($s) {
        'dijemput'     => ['label'=>'Dijemput',   'color'=>'text-purple-600', 'dot'=>'bg-purple-400', 'border'=>'border-purple-100'],
        'dicuci'       => ['label'=>'Dicuci',     'color'=>'text-amber-600',  'dot'=>'bg-amber-400',  'border'=>'border-amber-100'],
        'disetrika'    => ['label'=>'Disetrika',  'color'=>'text-orange-600', 'dot'=>'bg-orange-400', 'border'=>'border-orange-100'],
        'siap_diambil' => ['label'=>'Siap Ambil', 'color'=>'text-blue-600',   'dot'=>'bg-blue-400',   'border'=>'border-blue-100'],
        'selesai'      => ['label'=>'Selesai',    'color'=>'text-emerald-600','dot'=>'bg-emerald-400','border'=>'border-emerald-100'],
        'dibatalkan'   => ['label'=>'Dibatalkan', 'color'=>'text-slate-400',  'dot'=>'bg-slate-300',  'border'=>'border-slate-100'],
        default        => ['label'=>ucfirst($s),  'color'=>'text-slate-500',  'dot'=>'bg-slate-300',  'border'=>'border-slate-100'],
    };
}

// ── Stepper: urutan step dan index status aktif ───────────────────────
$steps = [
    ['key'=>'dijemput',     'label'=>'Dijemput',  'icon'=>'fa-box'],
    ['key'=>'dicuci',       'label'=>'Dicuci',    'icon'=>'fa-droplet'],
    ['key'=>'disetrika',    'label'=>'Disetrika', 'icon'=>'fa-wind'],
    ['key'=>'siap_diambil', 'label'=>'Siap Ambil','icon'=>'fa-circle-check'],
    ['key'=>'selesai',      'label'=>'Selesai',   'icon'=>'fa-flag-checkered'],
];
$currentStatus = $order['status_pesanan'];
$currentStep   = array_search($currentStatus, array_column($steps, 'key'));
if ($currentStep === false) $currentStep = -1; // dibatalkan

// ── Next status yang valid ─────────────────────────────────────────────
$nextStatus = null;
if ($currentStep !== false && $currentStep < count($steps) - 1) {
    $nextStatus = $steps[$currentStep + 1];
}

// ── Status lain yang bisa dipilih (skip step) ─────────────────────────
$skipOptions = [];
if ($currentStep !== false) {
    for ($i = $currentStep + 2; $i < count($steps); $i++) {
        $skipOptions[] = $steps[$i];
    }
}

// ── Hitung total dari items ────────────────────────────────────────────
$subtotal = array_sum(array_column($items, 'subtotal'));

// ── Apakah order sudah tidak bisa diubah ─────────────────────────────
$isFinal = in_array($currentStatus, ['selesai', 'dibatalkan']);

// ── Cek keterlambatan ─────────────────────────────────────────────────
$isLate = !$isFinal && strtotime($order['estimasi_selesai']) < time();

// ── Format order ID ───────────────────────────────────────────────────
$orderId = 'BL-' . str_pad($order['id'], 4, '0', STR_PAD_LEFT);

// ── Inisial & avatar customer ─────────────────────────────────────────
$custInitials = detailInitials($order['nama_customer']);
$sc = detailStatusCfg($currentStatus);

// ── Timestamps log (dari data order) ─────────────────────────────────
$logItems = [
    ['label'=>'Pesanan Dibuat',       'time'=> date('d M Y, H:i', strtotime($order['created_at'])),        'color'=>'bg-emerald-500', 'active'=>true],
    ['label'=>'Dijemput / Diterima',  'time'=> $currentStep >= 0 ? date('d M Y, H:i', strtotime($order['jadwal_pickup'] ?? $order['created_at'])) : null, 'color'=>'bg-blue-500',    'active'=> $currentStep >= 0],
    ['label'=>'Proses Pencucian',     'time'=> $currentStep >= 1 ? '—' : null, 'color'=>'bg-amber-500',   'active'=> $currentStep >= 1],
    ['label'=>'Penyetrikaan',         'time'=> $currentStep >= 2 ? '—' : null, 'color'=>'bg-orange-500',  'active'=> $currentStep >= 2],
    ['label'=>'Siap Diambil',         'time'=> $currentStep >= 3 ? '—' : null, 'color'=>'bg-blue-600',    'active'=> $currentStep >= 3],
    ['label'=>'Selesai',              'time'=> $currentStep >= 4 ? date('d M Y, H:i', strtotime($order['estimasi_selesai'])) : null, 'color'=>'bg-emerald-600', 'active'=> $currentStep >= 4],
];
if ($currentStatus === 'dibatalkan') {
    $logItems[] = ['label'=>'Order Dibatalkan', 'time'=>'—', 'color'=>'bg-rose-500', 'active'=>true];
}
$logItems = array_filter($logItems, fn($l) => $l['active']);

// ── Fill stepper line width ───────────────────────────────────────────
$fillPct = $currentStep <= 0 ? 0 : round(($currentStep / (count($steps) - 1)) * 100);

$todayLabel = (function() {
    $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('j') . ' ' . $months[(int)date('n')] . ' ' . date('Y');
})();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $orderId ?> — Detail Order Staff</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #e2e8f0; margin: 0; padding: 20px 0; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background: #fff; box-shadow: 0 0 60px rgba(0,0,0,.08); border-radius: 16px; overflow: hidden; }
        ::-webkit-scrollbar { width: 5px; } ::-webkit-scrollbar-track { background: #f1f5f9; } ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .banner { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%); }
        .stat-card { transition: box-shadow .2s, transform .2s; }
        .stat-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.07); transform: translateY(-1px); }
        .step-node { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 800; flex-shrink: 0; position: relative; z-index: 1; transition: all .2s; }
        .step-done   { background: #2563eb; color: #fff; }
        .step-active { background: #fff; color: #2563eb; border: 2.5px solid #2563eb; box-shadow: 0 0 0 4px rgba(37,99,235,.12); }
        .step-todo   { background: #f1f5f9; color: #94a3b8; }
        .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(15,23,42,.5); z-index: 100; align-items: center; justify-content: center; }
        .modal-backdrop.open { display: flex; }
        #toast { position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(60px); opacity: 0; transition: all .35s cubic-bezier(.4,0,.2,1); z-index: 9999; pointer-events: none; }
        #toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
        .filter-input:focus { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
        .pay-method-label { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 12px; border: 2px solid #e2e8f0; cursor: pointer; transition: all .15s; }
        .pay-method-label:hover { border-color: #93c5fd; }
        .pay-method-label.active { border-color: #2563eb; background: #eff6ff; }
        @media print { header, footer, .no-print { display: none !important; } body { background: white; } .page-container { box-shadow: none; border-radius: 0; } }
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
                <a href="index.php?page=dashboard_staff" class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 border-b-2 border-transparent hover:border-slate-200 transition">Dashboard</a>
                <a href="index.php?page=new_order_staff" class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 border-b-2 border-transparent transition">New Order</a>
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
                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-xs font-extrabold text-blue-700 border border-blue-200"><?= detailInitials($staffName) ?></div>
            </div>
            <a href="index.php?page=logout" class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition flex items-center gap-1">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="flex-1 bg-slate-50/60 p-8 space-y-5">

        <!-- ═══ BREADCRUMB ═══ -->
        <nav class="flex items-center gap-2 text-[11px] font-semibold text-slate-400 no-print">
            <a href="index.php?page=dashboard_staff" class="hover:text-blue-600 transition flex items-center gap-1">
                <i class="fa-solid fa-house text-[10px]"></i> Dashboard
            </a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="text-slate-600">Detail Order <?= $orderId ?></span>
        </nav>

        <!-- ═══ BANNER ═══ -->
        <!-- POIN 2: tombol "Lanjut ke X" dihapus dari sini, hanya ada di card Lifecycle -->
        <div class="banner rounded-2xl p-6 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-white/20 flex items-center justify-center font-black text-white text-base border border-white/30">
                    <?= $custInitials ?>
                </div>
                <div>
                    <div class="flex items-center gap-2 text-[11px] font-bold text-blue-200 uppercase tracking-wider mb-1">
                        <span>Order <?= $orderId ?></span>
                        <span class="w-1 h-1 bg-blue-300 rounded-full"></span>
                        <span><?= date('d M Y', strtotime($order['created_at'])) ?></span>
                        <span class="w-1 h-1 bg-blue-300 rounded-full"></span>
                        <?php if ($order['prioritas'] === 'Express'): ?>
                            <span class="bg-orange-400 text-white px-2 py-0.5 rounded-md text-[9px] font-black uppercase">⚡ Express</span>
                        <?php else: ?>
                            <span class="bg-white/20 text-white px-2 py-0.5 rounded-md text-[9px] font-bold uppercase">Normal</span>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-xl font-black text-white tracking-tight leading-tight">
                        <?= htmlspecialchars($order['nama_customer']) ?>
                    </h2>
                    <p class="text-blue-200 text-xs font-medium mt-0.5">
                        <?= htmlspecialchars($order['no_hp_customer']) ?>
                        <?php if (!empty($order['email_customer'])): ?>
                            · <?= htmlspecialchars($order['email_customer']) ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2 no-print">
                <button onclick="window.print()"
                    class="px-4 py-2.5 bg-white/15 hover:bg-white/25 text-white font-bold rounded-xl text-xs transition flex items-center gap-2 border border-white/20">
                    <i class="fa-solid fa-print"></i> Cetak
                </button>
                <?php if (!$isFinal): ?>
                <button onclick="document.getElementById('cancelModal').classList.add('open')"
                    class="px-4 py-2.5 bg-rose-500/20 hover:bg-rose-500/30 text-rose-200 font-bold rounded-xl text-xs transition flex items-center gap-2 border border-rose-400/30">
                    <i class="fa-solid fa-xmark"></i> Batalkan
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══ MAIN GRID ═══ -->
        <div class="grid grid-cols-3 gap-6">

            <!-- ── LEFT (2/3) ── -->
            <div class="col-span-2 space-y-5">

                <!-- Status Mini Cards -->
                <div class="grid grid-cols-4 gap-3">
                    <div class="stat-card bg-white p-4 rounded-xl border <?= $sc['border'] ?> shadow-sm">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</p>
                        <p class="text-xs font-black <?= $sc['color'] ?> mt-1.5 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full <?= $sc['dot'] ?> inline-block <?= !$isFinal ? 'animate-pulse' : '' ?>"></span>
                            <?= $sc['label'] ?>
                        </p>
                    </div>
                    <div class="stat-card bg-white p-4 rounded-xl border border-slate-100 shadow-sm">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Prioritas</p>
                        <p class="text-xs font-black mt-1.5 <?= $order['prioritas'] === 'Express' ? 'text-orange-500' : 'text-slate-600' ?>">
                            <?= $order['prioritas'] === 'Express' ? '⚡ Express' : 'Normal' ?>
                        </p>
                    </div>
                    <div class="stat-card bg-white p-4 rounded-xl border <?= $isLate ? 'border-rose-100' : 'border-slate-100' ?> shadow-sm">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Est. Selesai</p>
                        <p class="text-xs font-bold <?= $isLate ? 'text-rose-500' : 'text-slate-700' ?> mt-1.5">
                            <?= date('d M, H:i', strtotime($order['estimasi_selesai'])) ?>
                        </p>
                        <?php if ($isLate): ?>
                            <p class="text-[9px] text-rose-500 font-bold mt-0.5">● Terlambat</p>
                        <?php endif; ?>
                    </div>
                    <div class="stat-card bg-white p-4 rounded-xl border border-blue-100 shadow-sm">
                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Tagihan</p>
                        <p class="text-xs font-black text-blue-600 mt-1.5"><?= detailRupiah((float)$order['total_tagihan']) ?></p>
                    </div>
                </div>

                <!-- ── LIFECYCLE STEPPER ── -->
                <?php if ($currentStatus !== 'dibatalkan'): ?>
                <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                    <div class="flex justify-between items-center mb-6">
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-800">Workflow Lifecycle</h3>
                            <p class="text-[10px] text-slate-400 font-medium mt-0.5">
                                Step aktif: <span class="<?= $sc['color'] ?> font-bold"><?= $sc['label'] ?></span>
                            </p>
                        </div>
                        <?php if (!$isFinal && $nextStatus): ?>
                        <button onclick="openUpdateModal()"
                            class="no-print px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl transition flex items-center gap-1.5 shadow-sm shadow-blue-600/20">
                            <i class="fa-solid fa-arrow-right"></i> Lanjut ke <?= $nextStatus['label'] ?>
                        </button>
                        <?php endif; ?>
                    </div>
                    <!-- Steps -->
                    <div class="relative">
                        <div class="absolute top-4 h-0.5 bg-slate-100 z-0" style="left:10%;right:10%">
                            <div class="h-full bg-blue-500 transition-all duration-500" style="width:<?= $fillPct ?>%"></div>
                        </div>
                        <div class="grid grid-cols-5 relative z-10">
                            <?php foreach ($steps as $idx => $step):
                                $isDone   = $idx < $currentStep;
                                $isActive = $idx === $currentStep;
                                $nodeClass = $isDone ? 'step-done' : ($isActive ? 'step-active' : 'step-todo');
                                $labelClass = ($isDone || $isActive) ? 'text-blue-600 font-bold' : 'text-slate-400 font-semibold';
                            ?>
                            <div class="flex flex-col items-center gap-2">
                                <div class="step-node <?= $nodeClass ?>">
                                    <?php if ($isDone): ?>
                                        <i class="fa-solid fa-check text-[10px]"></i>
                                    <?php else: ?>
                                        <i class="fa-solid <?= $step['icon'] ?> text-[10px]"></i>
                                    <?php endif; ?>
                                </div>
                                <p class="text-[11px] <?= $labelClass ?> text-center"><?= $step['label'] ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <!-- Dibatalkan banner -->
                <div class="bg-rose-50 border border-rose-100 rounded-2xl p-5 flex items-center gap-4">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 flex items-center justify-center text-rose-500 text-base flex-shrink-0">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-rose-600">Order Dibatalkan</p>
                        <p class="text-xs text-rose-400 font-medium mt-0.5">Order ini sudah dibatalkan dan tidak dapat diproses lebih lanjut.</p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- ── RINCIAN ITEM ── -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
                    <h3 class="text-xs font-extrabold text-slate-800 tracking-tight border-b border-slate-50 pb-3">
                        Rincian Pesanan Item
                        <span class="ml-2 px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold"><?= count($items) ?> item</span>
                    </h3>

                    <?php if (empty($items)): ?>
                        <p class="text-xs text-slate-400 font-medium text-center py-4">Tidak ada item ditemukan.</p>
                    <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($items as $item):
                            $icon = match($item['kategori'] ?? '') {
                                'Kiloan'  => 'fa-weight-scale',
                                'Satuan'  => 'fa-shirt',
                                'Sepatu'  => 'fa-shoe-prints',
                                default   => 'fa-soap',
                            };
                        ?>
                        <div class="flex justify-between items-center bg-slate-50 px-4 py-3 rounded-xl border border-slate-100/60">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center text-sm flex-shrink-0">
                                    <i class="fa-solid <?= $icon ?>"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($item['nama_layanan']) ?></p>
                                    <p class="text-[10px] text-slate-400"><?= htmlspecialchars($item['kategori'] ?? 'Layanan') ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] text-slate-400 font-semibold">
                                    <?= number_format((float)$item['jumlah_berat'], 1) ?> <?= htmlspecialchars($item['satuan']) ?>
                                </p>
                                <p class="text-xs font-black text-slate-800"><?= detailRupiah((float)$item['subtotal']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Summary -->
                    <div class="pt-3 border-t border-slate-100 space-y-1.5 w-5/12 ml-auto">
                        <div class="flex justify-between text-[11px] text-slate-500 font-medium">
                            <span>Subtotal</span>
                            <span class="font-bold text-slate-700"><?= detailRupiah($subtotal) ?></span>
                        </div>
                        <?php $tax = max(0, (float)$order['total_tagihan'] - $subtotal); ?>
                        <?php if ($tax > 0): ?>
                        <div class="flex justify-between text-[11px] text-slate-500 font-medium">
                            <span>Pajak / Biaya Lain</span>
                            <span class="font-bold text-slate-700"><?= detailRupiah($tax) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="flex justify-between text-sm text-blue-600 font-extrabold pt-2 border-t border-slate-100">
                            <span>Total Bayar</span>
                            <span><?= detailRupiah((float)$order['total_tagihan']) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Catatan order -->
                <?php if (!empty($order['catatan'])): ?>
                <div class="bg-amber-50 border border-amber-100 rounded-xl px-4 py-3 flex gap-3">
                    <i class="fa-solid fa-note-sticky text-amber-400 mt-0.5"></i>
                    <div>
                        <p class="text-[10px] font-bold text-amber-700 uppercase tracking-wider mb-0.5">Catatan Customer</p>
                        <p class="text-xs text-amber-800 font-medium"><?= nl2br(htmlspecialchars($order['catatan'])) ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- ── SIDEBAR (1/3) ── -->
            <div class="space-y-5">

                <!-- 1. PEMBAYARAN -->
                <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm space-y-4">
                    <h3 class="text-xs font-extrabold text-slate-800 border-b border-slate-50 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-credit-card text-slate-400"></i> Pembayaran
                    </h3>
                    <div class="space-y-2">
                        <div class="flex justify-between text-[11px]">
                            <span class="text-slate-400 font-medium">Metode</span>
                            <span class="font-bold text-slate-700"><?= htmlspecialchars($order['metode_bayar'] ?? '-') ?></span>
                        </div>
                        <div class="flex justify-between text-[11px] items-center">
                            <span class="text-slate-400 font-medium">Status</span>
                            <?php $paid = ($order['status_pembayaran'] ?? '') === 'paid'; ?>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider
                                <?= $paid ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' ?>">
                                <?= $paid ? 'Lunas' : 'Pending' ?>
                            </span>
                        </div>
                        <?php if ($paid && !empty($order['waktu_bayar'])): ?>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-slate-400 font-medium">Waktu Bayar</span>
                            <span class="font-semibold text-slate-600"><?= date('d M, H:i', strtotime($order['waktu_bayar'])) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="flex justify-between text-[11px]">
                            <span class="text-slate-400 font-medium">Jumlah</span>
                            <span class="font-extrabold text-blue-600"><?= detailRupiah((float)$order['total_tagihan']) ?></span>
                        </div>
                    </div>
                    <?php if (!$paid): ?>
                    <button onclick="document.getElementById('payModal').classList.add('open')"
                        id="btnConfirmPay"
                        class="no-print w-full py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-2 shadow-sm shadow-emerald-600/20">
                        <i class="fa-solid fa-circle-check"></i> Konfirmasi Pembayaran
                    </button>
                    <?php else: ?>
                    <div class="flex items-center justify-center gap-2 py-2 text-emerald-600 text-xs font-bold">
                        <i class="fa-solid fa-circle-check"></i> Pembayaran sudah lunas
                    </div>
                    <?php endif; ?>
                </div>

                <!-- 2. INFO PENGIRIMAN -->
                <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm space-y-3">
                    <h3 class="text-xs font-extrabold text-slate-800 border-b border-slate-50 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-location-dot text-slate-400"></i> Informasi Pengiriman
                    </h3>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-[10px] font-black flex-shrink-0">
                            <?= $custInitials ?>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($order['nama_customer']) ?></p>
                            <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                <?= !empty($order['alamat_pengiriman']) ? nl2br(htmlspecialchars($order['alamat_pengiriman'])) : '<span class="text-slate-300">Tidak ada alamat</span>' ?>
                            </p>
                        </div>
                    </div>
                    <div class="flex gap-2 pt-1">
                        <?php if (!empty($order['no_hp_customer'])): ?>
                        <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $order['no_hp_customer']) ?>" target="_blank"
                            class="no-print flex-1 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 rounded-xl text-[11px] font-bold text-emerald-700 transition text-center">
                            <i class="fa-brands fa-whatsapp mr-1"></i> WA Customer
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 3. LOG AKTIVITAS -->
                <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm space-y-4">
                    <h3 class="text-xs font-extrabold text-slate-800 border-b border-slate-50 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-slate-400"></i> Log Aktivitas
                    </h3>
                    <div class="space-y-3.5 relative pl-5">
                        <div class="absolute top-1.5 bottom-1.5 left-1.5 w-0.5 bg-slate-100"></div>
                        <?php foreach (array_values($logItems) as $idx => $log): ?>
                        <div class="relative flex gap-3">
                            <div class="w-2.5 h-2.5 rounded-full <?= $log['color'] ?> ring-4 ring-white absolute -left-4 mt-0.5 flex-shrink-0"></div>
                            <div class="pl-1">
                                <p class="text-xs font-bold <?= $idx === count($logItems)-1 ? 'text-blue-600' : 'text-slate-800' ?>">
                                    <?= $log['label'] ?>
                                </p>
                                <?php if (!empty($log['time'])): ?>
                                <p class="text-[10px] text-slate-400 mt-0.5"><?= $log['time'] ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 4. STAFF HANDLER -->
                <?php if (!empty($order['nama_staff'])): ?>
                <div class="bg-blue-50 border border-blue-100 p-4 rounded-xl flex gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-[10px] font-black flex-shrink-0">
                        <?= detailInitials($order['nama_staff']) ?>
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-blue-400 uppercase tracking-wider">Ditangani Oleh</p>
                        <p class="text-xs font-bold text-blue-800 mt-0.5"><?= htmlspecialchars($order['nama_staff']) ?></p>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

    <footer class="px-8 py-4 border-t border-slate-100 flex items-center justify-between">
        <p class="text-[11px] text-slate-300 font-medium">© <?= date('Y') ?> Blue Laundry</p>
        <p class="text-[11px] text-slate-300 font-medium">Staff Panel v1.0</p>
    </footer>
</div>

<!-- ═══ MODAL: UPDATE STATUS ═══ -->
<div id="updateModal" class="modal-backdrop no-print" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="bg-white rounded-2xl shadow-2xl w-[460px] p-6 space-y-5">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-800">Update Status Order</h3>
                <p class="text-[11px] text-slate-400 font-medium mt-0.5"><?= $orderId ?> · <?= htmlspecialchars($order['nama_customer']) ?></p>
            </div>
            <button onclick="document.getElementById('updateModal').classList.remove('open')"
                class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 text-xs transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="bg-amber-50 border border-amber-100 rounded-xl px-4 py-3 text-xs font-semibold text-amber-700 flex items-center gap-2">
            <i class="fa-solid fa-circle-info"></i>
            Status saat ini: <span class="font-extrabold"><?= $sc['label'] ?></span>
        </div>

        <!-- Pilihan status -->
        <div class="space-y-2" id="statusOptions">
            <?php if ($nextStatus): ?>
            <label class="flex items-center gap-3 p-3 rounded-xl border-2 border-blue-500 bg-blue-50 cursor-pointer status-option">
                <input type="radio" name="new_status" value="<?= $nextStatus['key'] ?>" checked class="accent-blue-600">
                <div>
                    <p class="text-xs font-bold text-slate-800"><?= $nextStatus['label'] ?></p>
                    <p class="text-[10px] text-slate-400">Lanjut ke step berikutnya</p>
                </div>
            </label>
            <?php endif; ?>
            <?php foreach ($skipOptions as $skip): ?>
            <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:border-slate-300 cursor-pointer transition status-option">
                <input type="radio" name="new_status" value="<?= $skip['key'] ?>" class="accent-blue-600">
                <div>
                    <p class="text-xs font-bold text-slate-800"><?= $skip['label'] ?></p>
                    <p class="text-[10px] text-slate-400">Lewati beberapa step</p>
                </div>
            </label>
            <?php endforeach; ?>
        </div>

        <div class="flex gap-2 pt-1">
            <button onclick="document.getElementById('updateModal').classList.remove('open')"
                class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">
                Batal
            </button>
            <button onclick="submitUpdateStatus()"
                class="flex-1 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-1.5 shadow-sm shadow-blue-600/20">
                <i class="fa-solid fa-check"></i> Simpan Perubahan
            </button>
        </div>
    </div>
</div>

<!-- ═══ MODAL: KONFIRMASI PEMBAYARAN ═══ -->
<!-- POIN 1: ditambahkan selector metode pembayaran agar bisa diubah saat konfirmasi -->
<div id="payModal" class="modal-backdrop no-print" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="bg-white rounded-2xl shadow-2xl w-[420px] p-6 space-y-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-800">Konfirmasi Pembayaran</h3>
            <button onclick="document.getElementById('payModal').classList.remove('open')"
                class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 text-xs transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Ringkasan order -->
        <div class="bg-slate-50 rounded-xl p-4 space-y-2.5 border border-slate-100">
            <div class="flex justify-between text-xs"><span class="text-slate-500 font-medium">Order</span><span class="font-bold text-slate-800"><?= $orderId ?></span></div>
            <div class="flex justify-between text-xs"><span class="text-slate-500 font-medium">Customer</span><span class="font-bold text-slate-800"><?= htmlspecialchars($order['nama_customer']) ?></span></div>
            <div class="flex justify-between text-xs border-t border-slate-200 pt-2.5">
                <span class="text-slate-500 font-medium">Total</span>
                <span class="font-extrabold text-blue-600 text-sm"><?= detailRupiah((float)$order['total_tagihan']) ?></span>
            </div>
        </div>

        <!-- Selector metode pembayaran -->
        <div class="space-y-2">
            <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Metode Pembayaran</p>
            <div class="grid grid-cols-2 gap-2">
                <?php foreach (['Cash','QRIS','E-Wallet','Transfer'] as $m):
                    $isSelected = ($order['metode_bayar'] ?? 'Cash') === $m;
                ?>
                <label class="pay-method-label <?= $isSelected ? 'active' : '' ?>">
                    <input type="radio" name="modal_metode" value="<?= $m ?>"
                        class="accent-blue-600 pay-method-radio"
                        <?= $isSelected ? 'checked' : '' ?>>
                    <span class="text-xs font-bold text-slate-700"><?= $m ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="text-[11px] text-slate-400 font-medium text-center">Pastikan pembayaran sudah diterima sebelum mengkonfirmasi.</p>
        <div class="flex gap-2">
            <button onclick="document.getElementById('payModal').classList.remove('open')"
                class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">Batal</button>
            <button onclick="submitConfirmPayment()"
                class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-circle-check"></i> Konfirmasi
            </button>
        </div>
    </div>
</div>

<!-- ═══ MODAL: BATALKAN ORDER ═══ -->
<div id="cancelModal" class="modal-backdrop no-print" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="bg-white rounded-2xl shadow-2xl w-[400px] p-6 space-y-5">
        <div class="w-12 h-12 rounded-2xl bg-rose-50 flex items-center justify-center mx-auto">
            <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg"></i>
        </div>
        <div class="text-center">
            <h3 class="text-sm font-extrabold text-slate-800">Batalkan Order Ini?</h3>
            <p class="text-xs text-slate-400 font-medium mt-1">
                <?= $orderId ?> · <?= htmlspecialchars($order['nama_customer']) ?> tidak dapat dikembalikan setelah dibatalkan.
            </p>
        </div>
        <div class="flex gap-2">
            <button onclick="document.getElementById('cancelModal').classList.remove('open')"
                class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">Kembali</button>
            <button onclick="submitCancelOrder()"
                class="flex-1 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-xmark"></i> Ya, Batalkan
            </button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toast">
    <div class="flex items-center gap-3 bg-slate-800 text-white px-5 py-3 rounded-2xl shadow-xl text-xs font-semibold">
        <i id="toastIcon" class="fa-solid fa-circle-check text-emerald-400"></i>
        <span id="toastMsg">Berhasil!</span>
    </div>
</div>

<script>
const ORDER_ID = <?= (int)$order['id'] ?>;

// ── Toast ─────────────────────────────────────────────────────────────
let toastTimer;
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = msg;
    document.getElementById('toastIcon').className = type === 'success'
        ? 'fa-solid fa-circle-check text-emerald-400'
        : 'fa-solid fa-circle-xmark text-rose-400';
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
}

// ── Flash session dari PHP ────────────────────────────────────────────
<?php if (!empty($_SESSION['flash_message'])): ?>
showToast(<?= json_encode($_SESSION['flash_message']) ?>, <?= json_encode($_SESSION['flash_type'] ?? 'success') ?>);
<?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

// ── Highlight radio saat dipilih (status) ────────────────────────────
function refreshRadioStyles() {
    document.querySelectorAll('input[name="new_status"]').forEach(r => {
        r.closest('label').className = r.checked
            ? 'flex items-center gap-3 p-3 rounded-xl border-2 border-blue-500 bg-blue-50 cursor-pointer status-option'
            : 'flex items-center gap-3 p-3 rounded-xl border border-slate-200 hover:border-slate-300 cursor-pointer transition status-option';
    });
}
document.querySelectorAll('input[name="new_status"]').forEach(r => {
    r.addEventListener('change', refreshRadioStyles);
});

// ── Highlight radio saat dipilih (metode bayar) ──────────────────────
document.querySelectorAll('.pay-method-radio').forEach(r => {
    r.addEventListener('change', () => {
        document.querySelectorAll('.pay-method-label').forEach(l => l.classList.remove('active'));
        r.closest('.pay-method-label').classList.add('active');
    });
});

function openUpdateModal() {
    document.getElementById('updateModal').classList.add('open');
}

// ── AJAX helper ───────────────────────────────────────────────────────
async function postAjax(page, body) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(body)) fd.append(k, v);
    const res = await fetch(`index.php?page=${page}`, { method: 'POST', body: fd });
    return res.json();
}

// ── Update Status ─────────────────────────────────────────────────────
async function submitUpdateStatus() {
    const sel = document.querySelector('input[name="new_status"]:checked');
    if (!sel) { showToast('Pilih status terlebih dahulu.', 'error'); return; }

    const data = await postAjax('update_status_staff', {
        order_id: ORDER_ID,
        new_status: sel.value,
    });

    document.getElementById('updateModal').classList.remove('open');
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1200);
}

// ── Konfirmasi Pembayaran (dengan metode yang bisa diubah) ────────────
async function submitConfirmPayment() {
    const metode = document.querySelector('input[name="modal_metode"]:checked')?.value ?? '';
    const data = await postAjax('confirm_payment_staff', {
        order_id: ORDER_ID,
        metode_bayar: metode,
    });
    document.getElementById('payModal').classList.remove('open');
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1200);
}

// ── Batalkan Order ────────────────────────────────────────────────────
async function submitCancelOrder() {
    const data = await postAjax('cancel_order_staff', { order_id: ORDER_ID });
    document.getElementById('cancelModal').classList.remove('open');
    showToast(data.message, data.success ? 'success' : 'error');
    if (data.success) setTimeout(() => location.reload(), 1500);
}
</script>
</body>
</html>