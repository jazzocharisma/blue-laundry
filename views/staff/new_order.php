<?php
// views/staff/new_order.php
// Variabel dari StaffController::newOrder():
//   $services   array   — semua layanan dari DB, dikelompok per kategori
//   $customers  array   — semua customer aktif untuk dropdown
//   $staffName  string  — nama staff login
//   $error      string  — pesan error validasi (opsional)

// ── Helper ───────────────────────────────────────────────────────────
function noInitials(string $name): string {
    $w = explode(' ', trim($name));
    $i = strtoupper(substr($w[0], 0, 1));
    if (isset($w[1])) $i .= strtoupper(substr($w[1], 0, 1));
    return $i;
}

// Kelompokkan services per kategori
$servicesByCategory = [];
foreach ($services as $s) {
    $servicesByCategory[$s['kategori']][] = $s;
}

$todayMin = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order — Blue Laundry Staff</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #e2e8f0; margin: 0; padding: 20px 0; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background: #fff; box-shadow: 0 0 60px rgba(0,0,0,.08); border-radius: 16px; overflow: hidden; }
        ::-webkit-scrollbar { width: 5px; } ::-webkit-scrollbar-track { background: #f1f5f9; } ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; }
        .banner { background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 55%, #3b82f6 100%); }
        .section-card { border-left: 3px solid #e2e8f0; transition: border-color .2s; }
        .section-card:focus-within { border-left-color: #2563eb; }
        .filter-input:focus { outline: none; border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,.12); }
        .service-row { transition: background .12s; }
        .service-row:hover { background: #f8fafc; }
        .service-row.selected { background: #eff6ff; }
        .step-badge { width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 800; flex-shrink: 0; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        #toast { position: fixed; bottom: 28px; left: 50%; transform: translateX(-50%) translateY(60px); opacity: 0; transition: all .35s cubic-bezier(.4,0,.2,1); z-index: 9999; pointer-events: none; }
        #toast.show { transform: translateX(-50%) translateY(0); opacity: 1; }
        .customer-option { display: none; }
        .customer-option.show { display: block; }
        /* Priority card */
        .priority-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: 12px; text-align: center; cursor: pointer; transition: all .15s; }
        .priority-card:hover { border-color: #93c5fd; }
        .priority-card.active { border-color: #2563eb; background: #eff6ff; }
        /* Payment card */
        .pay-card { border: 2px solid #e2e8f0; border-radius: 12px; padding: 14px; text-align: center; cursor: pointer; transition: all .15s; }
        .pay-card:hover { border-color: #93c5fd; }
        .pay-card.active { border-color: #2563eb; background: #eff6ff; }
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
                <a href="#" class="px-4 py-4 text-xs font-bold text-blue-600 border-b-2 border-blue-600">New Order</a>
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
                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center text-xs font-extrabold text-blue-700 border border-blue-200"><?= noInitials($staffName) ?></div>
            </div>
            <a href="index.php?page=logout" class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-slate-400 hover:text-rose-500 hover:bg-rose-50 transition flex items-center gap-1">
                <i class="fa-solid fa-right-from-bracket"></i> Keluar
            </a>
        </div>
    </header>

    <main class="flex-1 bg-slate-50/60 p-8 space-y-5">

        <!-- ═══ BREADCRUMB ═══ -->
        <nav class="flex items-center gap-2 text-[11px] font-semibold text-slate-400">
            <a href="index.php?page=dashboard_staff" class="hover:text-blue-600 transition flex items-center gap-1">
                <i class="fa-solid fa-house text-[10px]"></i> Dashboard
            </a>
            <i class="fa-solid fa-chevron-right text-[9px]"></i>
            <span class="text-slate-600">New Order</span>
        </nav>

        <!-- ═══ BANNER ═══ -->
        <div class="banner rounded-2xl px-7 py-5 flex items-center justify-between">
            <div>
                <p class="text-blue-200 text-[11px] font-semibold mb-1 uppercase tracking-wider">Staff Panel</p>
                <h1 class="text-white font-extrabold text-lg tracking-tight">Buat Order Baru</h1>
                <p class="text-blue-200 text-xs font-medium mt-0.5">Isi semua section di bawah, lalu klik Confirm Order.</p>
            </div>
            <!-- Step indicator -->
            <div class="flex items-center gap-2 bg-white/10 rounded-2xl px-5 py-3 border border-white/20">
                <?php
                $steps = ['Customer','Layanan','Jadwal','Pembayaran'];
                foreach ($steps as $i => $label):
                    $n = $i + 1;
                ?>
                <div class="flex items-center gap-2">
                    <div class="step-badge bg-white/20 text-white" id="stepBadge<?= $n ?>"><?= $n ?></div>
                    <span class="text-white text-[11px] font-semibold"><?= $label ?></span>
                </div>
                <?php if ($n < count($steps)): ?>
                    <i class="fa-solid fa-chevron-right text-white/40 text-[9px] mx-1"></i>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!empty($error)): ?>
        <div class="bg-rose-50 border border-rose-100 rounded-xl px-4 py-3 flex items-center gap-3 text-rose-600 text-xs font-semibold">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <!-- ═══ FORM ═══ -->
        <form action="index.php?page=store_order_staff" method="POST" id="orderForm">
        <div class="grid grid-cols-3 gap-6 items-start">

            <!-- ── LEFT (2/3) ── -->
            <div class="col-span-2 space-y-5">

                <!-- ① CUSTOMER -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden section-card">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="step-badge bg-blue-600 text-white">1</div>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-800">Data Pelanggan</h3>
                            <p class="text-[10px] text-slate-400 font-medium mt-0.5">Pilih customer terdaftar atau isi data walk-in</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-4">
                        <!-- Toggle: Terdaftar vs Walk-in -->
                        <div class="flex bg-slate-100 p-1 rounded-xl w-fit gap-1">
                            <button type="button" id="btnRegistered"
                                onclick="switchCustomerMode('registered')"
                                class="px-4 py-2 text-xs font-bold bg-white text-blue-600 rounded-lg shadow-sm transition">
                                <i class="fa-solid fa-user-check mr-1"></i> Customer Terdaftar
                            </button>
                            <button type="button" id="btnWalkin"
                                onclick="switchCustomerMode('walkin')"
                                class="px-4 py-2 text-xs font-medium text-slate-500 rounded-lg transition hover:text-slate-700">
                                <i class="fa-solid fa-person-walking mr-1"></i> Walk-in Baru
                            </button>
                        </div>

                        <!-- Mode: Customer Terdaftar -->
                        <div id="modeRegistered" class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Cari Customer</label>
                                    <div class="relative">
                                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-xs"></i>
                                        <input type="text" id="customerSearch" placeholder="Ketik nama atau no HP..."
                                            class="filter-input w-full pl-8 pr-4 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-700 transition"
                                            oninput="filterCustomers(this.value)">
                                    </div>
                                    <!-- Dropdown hasil search -->
                                    <div id="customerDropdown" class="hidden mt-1 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden max-h-48 overflow-y-auto z-30 relative">
                                        <?php foreach ($customers as $c): ?>
                                        <div class="customer-option show px-4 py-2.5 hover:bg-blue-50 cursor-pointer transition"
                                             data-id="<?= $c['id'] ?>"
                                             data-name="<?= htmlspecialchars($c['nama']) ?>"
                                             data-hp="<?= htmlspecialchars($c['no_hp']) ?>"
                                             onclick="selectCustomer(this)">
                                            <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($c['nama']) ?></p>
                                            <p class="text-[10px] text-slate-400"><?= htmlspecialchars($c['no_hp']) ?></p>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="customer_id" id="customerIdInput">
                                </div>
                                <!-- Preview customer terpilih -->
                                <div id="customerPreview" class="hidden">
                                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Customer Terpilih</label>
                                    <div class="flex items-center gap-3 p-3 bg-blue-50 border border-blue-100 rounded-xl">
                                        <div class="w-9 h-9 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-black flex-shrink-0" id="custAvatar">—</div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-bold text-slate-800 truncate" id="custName">—</p>
                                            <p class="text-[10px] text-slate-500 mt-0.5" id="custHp">—</p>
                                        </div>
                                        <button type="button" onclick="clearCustomer()" class="text-slate-400 hover:text-rose-500 transition text-xs">
                                            <i class="fa-solid fa-xmark"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mode: Walk-in -->
                        <div id="modeWalkin" class="hidden grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Nama Customer <span class="text-rose-400">*</span></label>
                                <input type="text" name="walkin_nama" placeholder="Nama lengkap customer"
                                    class="filter-input w-full px-3 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-700 transition">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">No. HP <span class="text-rose-400">*</span></label>
                                <input type="text" name="walkin_hp" placeholder="08xx-xxxx-xxxx"
                                    class="filter-input w-full px-3 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-700 transition">
                            </div>
                        </div>

                        <!-- Alamat Penjemputan -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Alamat Penjemputan <span class="text-rose-400">*</span></label>
                            <textarea name="alamat_pengiriman" rows="2" required
                                placeholder="Jl. Contoh No. 1, Kelurahan, Kota..."
                                class="filter-input w-full px-3 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-700 resize-none transition"></textarea>
                        </div>
                    </div>
                </div>

                <!-- ② LAYANAN -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden section-card">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="step-badge bg-blue-600 text-white">2</div>
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-800">Pilih Layanan</h3>
                                <p class="text-[10px] text-slate-400 font-medium mt-0.5">Centang layanan lalu atur jumlah/berat</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 bg-blue-100 text-blue-700 font-bold text-[10px] rounded-full" id="selectedCount">0 dipilih</span>
                    </div>

                    <!-- Header kolom -->
                    <div class="grid grid-cols-12 px-6 py-2.5 bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                        <div class="col-span-6">Layanan</div>
                        <div class="col-span-2 text-center">Satuan</div>
                        <div class="col-span-2 text-center">Jumlah</div>
                        <div class="col-span-2 text-right">Harga</div>
                    </div>

                    <div class="max-h-72 overflow-y-auto custom-scrollbar">
                        <?php foreach ($servicesByCategory as $kategori => $items): ?>
                        <!-- Kategori header -->
                        <div class="px-6 py-2 bg-slate-50/80 border-b border-slate-100 sticky top-0 z-10">
                            <span class="text-[10px] font-extrabold text-slate-500 uppercase tracking-wider"><?= htmlspecialchars($kategori) ?></span>
                        </div>
                        <?php foreach ($items as $s): ?>
                        <div class="service-row grid grid-cols-12 px-6 py-3 border-b border-slate-50 items-center"
                             data-id="<?= $s['id'] ?>" data-price="<?= $s['harga'] ?>" data-name="<?= htmlspecialchars($s['nama_layanan']) ?>">
                            <!-- Checkbox + Nama -->
                            <div class="col-span-6 flex items-center gap-3">
                                <input type="checkbox"
                                    name="items[<?= $s['id'] ?>][selected]" value="1"
                                    class="item-checkbox w-4 h-4 accent-blue-600 cursor-pointer rounded"
                                    data-id="<?= $s['id'] ?>"
                                    data-price="<?= $s['harga'] ?>"
                                    data-name="<?= htmlspecialchars($s['nama_layanan']) ?>">
                                <input type="hidden" name="items[<?= $s['id'] ?>][service_id]" value="<?= $s['id'] ?>">
                                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-500 flex items-center justify-center text-xs flex-shrink-0">
                                    <?php
                                    $icon = match(strtolower($kategori)) {
                                        'kiloan' => 'fa-weight-scale',
                                        'satuan' => 'fa-shirt',
                                        'sepatu' => 'fa-shoe-prints',
                                        default  => 'fa-soap',
                                    };
                                    ?>
                                    <i class="fa-solid <?= $icon ?>"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($s['nama_layanan']) ?></p>
                                    <p class="text-[10px] text-slate-400">Rp <?= number_format($s['harga'], 0, ',', '.') ?> / <?= htmlspecialchars($s['satuan']) ?></p>
                                </div>
                            </div>
                            <!-- Satuan -->
                            <div class="col-span-2 text-center text-[11px] font-medium text-slate-500"><?= htmlspecialchars($s['satuan']) ?></div>
                            <!-- Qty +/- -->
                            <div class="col-span-2 flex justify-center items-center gap-1.5">
                                <button type="button" class="btn-minus w-6 h-6 rounded-lg border border-slate-200 flex items-center justify-center text-slate-400 hover:text-blue-600 hover:border-blue-300 transition">
                                    <i class="fa-solid fa-minus text-[9px]"></i>
                                </button>
                                <input type="number" name="items[<?= $s['id'] ?>][qty]" value="0" min="0"
                                    class="item-qty w-9 text-center text-xs font-extrabold text-slate-800 bg-transparent focus:outline-none">
                                <button type="button" class="btn-plus w-6 h-6 rounded-lg border border-blue-200 bg-blue-50 flex items-center justify-center text-blue-600 hover:bg-blue-100 transition">
                                    <i class="fa-solid fa-plus text-[9px]"></i>
                                </button>
                            </div>
                            <!-- Subtotal row -->
                            <div class="col-span-2 text-right">
                                <p class="text-xs font-extrabold text-slate-800 row-subtotal">—</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ③ JADWAL & PRIORITAS -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden section-card">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="step-badge bg-blue-600 text-white">3</div>
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-800">Jadwal & Prioritas</h3>
                            <p class="text-[10px] text-slate-400 font-medium mt-0.5">Atur jadwal pickup dan kecepatan pengerjaan</p>
                        </div>
                    </div>
                    <div class="p-6 space-y-5">
                        <!-- Prioritas -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-3">Prioritas</label>
                            <div class="grid grid-cols-3 gap-3">
                                <label>
                                    <input type="radio" name="prioritas" value="Normal" class="sr-only priority-radio" data-days="3" data-surcharge="0" checked required>
                                    <div class="priority-card active">
                                        <i class="fa-solid fa-box text-blue-500 text-lg mb-2"></i>
                                        <p class="text-xs font-extrabold text-slate-800">Normal</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">3 Hari Kerja</p>
                                        <p class="text-[10px] text-slate-300 font-medium mt-1">Tanpa biaya tambah</p>
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="prioritas" value="Express" class="sr-only priority-radio" data-days="1" data-surcharge="9000" required>
                                    <div class="priority-card">
                                        <i class="fa-solid fa-bolt text-orange-400 text-lg mb-2"></i>
                                        <p class="text-xs font-extrabold text-slate-800">Express</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">24 Jam Selesai</p>
                                        <p class="text-[10px] text-orange-500 font-bold mt-1">+ Rp 9.000</p>
                                    </div>
                                </label>
                                <label>
                                    <input type="radio" name="prioritas" value="Rush" class="sr-only priority-radio" data-days="0.25" data-surcharge="15000" required>
                                    <div class="priority-card">
                                        <i class="fa-solid fa-fire text-rose-500 text-lg mb-2"></i>
                                        <p class="text-xs font-extrabold text-slate-800">Rush</p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">6 Jam Kilat</p>
                                        <p class="text-[10px] text-rose-500 font-bold mt-1">+ Rp 15.000</p>
                                    </div>
                                </label>
                            </div>
                        </div>
                        <!-- Jadwal -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Tanggal Pickup <span class="text-rose-400">*</span></label>
                                <input type="date" name="pickup_date" id="pickupDate" required min="<?= $todayMin ?>"
                                    class="filter-input w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50 text-slate-700 transition"
                                    onchange="updateEstimasi()">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">Waktu Pickup <span class="text-rose-400">*</span></label>
                                <select name="pickup_time" id="pickupTime" required
                                    class="filter-input w-full px-3 py-2.5 text-xs font-bold border border-slate-200 rounded-xl bg-slate-50 text-slate-700 cursor-pointer transition"
                                    onchange="updateEstimasi()">
                                    <option value="08:00:00">07.00 – 09.00</option>
                                    <option value="12:00:00">11.00 – 13.00</option>
                                    <option value="16:00:00">15.00 – 17.00</option>
                                    <option value="19:00:00">18.00 – 20.00</option>
                                </select>
                            </div>
                        </div>
                        <!-- Estimasi selesai preview -->
                        <div id="estimasiBox" class="hidden bg-emerald-50 border border-emerald-100 rounded-xl px-4 py-3 flex items-center gap-3">
                            <i class="fa-solid fa-calendar-check text-emerald-500"></i>
                            <div>
                                <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Estimasi Selesai</p>
                                <p class="text-xs font-extrabold text-emerald-800 mt-0.5" id="estimasiText">—</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Catatan -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden section-card">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
                        <div class="step-badge bg-slate-200 text-slate-500"><i class="fa-solid fa-pen text-[9px]"></i></div>
                        <h3 class="text-xs font-extrabold text-slate-800">Catatan Khusus <span class="text-slate-400 font-medium">(opsional)</span></h3>
                    </div>
                    <div class="p-6">
                        <textarea name="catatan" rows="3" maxlength="1000"
                            placeholder="Contoh: Gunakan parfum segar, hati-hati bahan halus, pisahkan pakaian putih..."
                            class="filter-input w-full px-3 py-2.5 text-xs font-medium border border-slate-200 rounded-xl bg-slate-50 text-slate-700 resize-none transition"
                            oninput="document.getElementById('catatanCount').textContent = this.value.length"></textarea>
                        <p class="text-[10px] text-slate-400 text-right mt-1"><span id="catatanCount">0</span>/1000</p>
                    </div>
                </div>

            </div>

            <!-- ── SIDEBAR (1/3) ── -->
            <div class="col-span-1 space-y-5 sticky top-24">

                <!-- ④ Metode Pembayaran -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4 section-card">
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        <div class="step-badge bg-blue-600 text-white">4</div>
                        <h3 class="text-xs font-extrabold text-slate-800">Metode Pembayaran</h3>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <label>
                            <input type="radio" name="metode_pembayaran" value="Cash" class="sr-only pay-radio" checked required>
                            <div class="pay-card active">
                                <i class="fa-solid fa-money-bill-1 text-xl text-blue-600 mb-1.5"></i>
                                <p class="text-xs font-bold text-slate-800">Cash</p>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode_pembayaran" value="QRIS" class="sr-only pay-radio" required>
                            <div class="pay-card">
                                <i class="fa-solid fa-qrcode text-xl text-slate-600 mb-1.5"></i>
                                <p class="text-xs font-bold text-slate-800">QRIS</p>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode_pembayaran" value="E-Wallet" class="sr-only pay-radio" required>
                            <div class="pay-card">
                                <i class="fa-solid fa-wallet text-xl text-slate-600 mb-1.5"></i>
                                <p class="text-xs font-bold text-slate-800">E-Wallet</p>
                            </div>
                        </label>
                        <label>
                            <input type="radio" name="metode_pembayaran" value="Transfer" class="sr-only pay-radio" required>
                            <div class="pay-card">
                                <i class="fa-solid fa-building-columns text-xl text-slate-600 mb-1.5"></i>
                                <p class="text-xs font-bold text-slate-800">Transfer</p>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-4">
                    <h3 class="text-xs font-extrabold text-slate-800 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <i class="fa-solid fa-file-invoice text-slate-400"></i> Ringkasan Order
                    </h3>
                    <div id="summaryItems" class="space-y-2 min-h-[40px]">
                        <p class="text-[11px] text-slate-400 italic">Belum ada layanan dipilih.</p>
                    </div>
                    <div class="pt-3 border-t border-slate-100 space-y-1.5">
                        <div class="flex justify-between text-[11px] text-slate-500">
                            <span>Subtotal Layanan</span>
                            <span class="font-bold text-slate-700" id="subtotalDisplay">Rp 0</span>
                        </div>
                        <div id="surchargeRow" class="hidden flex justify-between text-[11px] text-slate-500">
                            <span id="surchargeLabel">Surcharge</span>
                            <span class="font-bold text-orange-500" id="surchargeDisplay">+ Rp 0</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-slate-100">
                            <span class="text-sm font-extrabold text-slate-800">Total</span>
                            <span class="text-xl font-black text-blue-600" id="grandTotal">Rp 0</span>
                        </div>
                        <input type="hidden" name="total_tagihan" id="inputGrandTotal" value="0">
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-col gap-2 pt-1">
                        <a href="index.php?page=dashboard_staff"
                            class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-xmark"></i> Batal
                        </a>
                        <button type="submit"
                            class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shadow-md shadow-blue-600/20">
                            <i class="fa-solid fa-circle-check"></i> Confirm Order
                        </button>
                    </div>
                </div>

            </div>
        </div>
        </form>
    </main>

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
// ── Data services dari PHP ────────────────────────────────────────────
const SERVICES = <?= json_encode(array_values($services)) ?>;

// ── Customer search ───────────────────────────────────────────────────
const CUSTOMERS = <?= json_encode(array_values($customers)) ?>;

function filterCustomers(q) {
    const dropdown = document.getElementById('customerDropdown');
    const options  = dropdown.querySelectorAll('.customer-option');
    q = q.toLowerCase().trim();
    let visible = 0;
    options.forEach(opt => {
        const match = opt.dataset.name?.toLowerCase().includes(q) ||
                      opt.dataset.hp?.toLowerCase().includes(q);
        opt.classList.toggle('show', match || q === '');
        if (match || q === '') visible++;
    });
    dropdown.classList.toggle('hidden', q === '' && visible === 0 || visible === 0);
    if (q.length > 0) dropdown.classList.remove('hidden');
}

document.getElementById('customerSearch').addEventListener('focus', function() {
    document.getElementById('customerDropdown').classList.remove('hidden');
});
document.addEventListener('click', function(e) {
    if (!e.target.closest('#customerSearch') && !e.target.closest('#customerDropdown')) {
        document.getElementById('customerDropdown').classList.add('hidden');
    }
});

function selectCustomer(el) {
    document.getElementById('customerIdInput').value = el.dataset.id;
    document.getElementById('customerSearch').value  = el.dataset.name;
    document.getElementById('custName').textContent   = el.dataset.name;
    document.getElementById('custHp').textContent     = el.dataset.hp;
    document.getElementById('custAvatar').textContent = el.dataset.name.substring(0,2).toUpperCase();
    document.getElementById('customerPreview').classList.remove('hidden');
    document.getElementById('customerDropdown').classList.add('hidden');
}

function clearCustomer() {
    document.getElementById('customerIdInput').value = '';
    document.getElementById('customerSearch').value  = '';
    document.getElementById('customerPreview').classList.add('hidden');
}

// ── Toggle customer mode ──────────────────────────────────────────────
function switchCustomerMode(mode) {
    const isRegistered = mode === 'registered';
    document.getElementById('modeRegistered').classList.toggle('hidden', !isRegistered);
    document.getElementById('modeWalkin').classList.toggle('hidden', isRegistered);
    document.getElementById('btnRegistered').className = isRegistered
        ? 'px-4 py-2 text-xs font-bold bg-white text-blue-600 rounded-lg shadow-sm transition'
        : 'px-4 py-2 text-xs font-medium text-slate-500 rounded-lg transition hover:text-slate-700';
    document.getElementById('btnWalkin').className = !isRegistered
        ? 'px-4 py-2 text-xs font-bold bg-white text-blue-600 rounded-lg shadow-sm transition'
        : 'px-4 py-2 text-xs font-medium text-slate-500 rounded-lg transition hover:text-slate-700';
    // Toggle required
    document.querySelector('input[name="walkin_nama"]').required = !isRegistered;
    document.querySelector('input[name="walkin_hp"]').required   = !isRegistered;
    document.getElementById('customerIdInput').required = isRegistered;
}

// ── Kalkulasi total ───────────────────────────────────────────────────
function formatRp(n) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
}

function getSurcharge() {
    const checked = document.querySelector('input[name="prioritas"]:checked');
    return checked ? parseInt(checked.dataset.surcharge || 0) : 0;
}

function getSurchargeName() {
    const checked = document.querySelector('input[name="prioritas"]:checked');
    return checked ? checked.value : '';
}

function refreshCardStyles(radioClass, cardClass) {
    document.querySelectorAll('.' + radioClass).forEach(r => {
        const card = r.closest('label').querySelector('.' + cardClass);
        if (card) card.classList.toggle('active', r.checked);
    });
}

function calculateTotal() {
    let subtotal = 0;
    let count    = 0;
    let summaryHTML = '';

    document.querySelectorAll('.item-checkbox').forEach(cb => {
        const row    = cb.closest('.service-row');
        const qty    = parseInt(row.querySelector('.item-qty').value) || 0;
        const price  = parseFloat(cb.dataset.price);
        const sub    = qty * price;
        const subEl  = row.querySelector('.row-subtotal');

        if (cb.checked && qty > 0) {
            count++;
            subtotal += sub;
            subEl.textContent = formatRp(sub);
            row.classList.add('selected');
            summaryHTML += `
                <div class="flex justify-between text-[11px]">
                    <span class="text-slate-600 truncate mr-2">${cb.dataset.name} (${qty}x)</span>
                    <span class="font-bold text-slate-800 flex-shrink-0">${formatRp(sub)}</span>
                </div>`;
        } else {
            subEl.textContent = '—';
            row.classList.remove('selected');
        }
    });

    // Surcharge dinamis dari data-surcharge
    const surcharge     = (subtotal > 0) ? getSurcharge() : 0;
    const surchargeName = getSurchargeName();
    const grand         = subtotal + surcharge;

    // Update DOM
    document.getElementById('selectedCount').textContent = `${count} dipilih`;
    document.getElementById('summaryItems').innerHTML = count > 0
        ? summaryHTML
        : '<p class="text-[11px] text-slate-400 italic">Belum ada layanan dipilih.</p>';
    document.getElementById('subtotalDisplay').textContent = formatRp(subtotal);
    document.getElementById('grandTotal').textContent      = formatRp(grand);
    document.getElementById('inputGrandTotal').value       = grand;

    const surRow  = document.getElementById('surchargeRow');
    const surText = document.getElementById('surchargeDisplay');
    if (surcharge > 0) {
        surRow.classList.remove('hidden');
        surText.textContent = `+ ${formatRp(surcharge)}`;
        document.getElementById('surchargeLabel').textContent = surchargeName + ' Surcharge';
    } else {
        surRow.classList.add('hidden');
    }
}

// ── Tombol +/- ────────────────────────────────────────────────────────
document.querySelectorAll('.btn-plus').forEach(btn => {
    btn.addEventListener('click', () => {
        const row   = btn.closest('.service-row');
        const input = row.querySelector('.item-qty');
        const cb    = row.querySelector('.item-checkbox');
        input.value = parseInt(input.value || 0) + 1;
        cb.checked  = true;
        calculateTotal();
    });
});
document.querySelectorAll('.btn-minus').forEach(btn => {
    btn.addEventListener('click', () => {
        const row   = btn.closest('.service-row');
        const input = row.querySelector('.item-qty');
        const cb    = row.querySelector('.item-checkbox');
        let val = parseInt(input.value || 0);
        if (val > 1) {
            input.value = val - 1;
        } else {
            input.value = 0;
            cb.checked  = false;
        }
        calculateTotal();
    });
});
document.querySelectorAll('.item-checkbox').forEach(cb => cb.addEventListener('change', () => {
    const row = cb.closest('.service-row');
    const qty = row.querySelector('.item-qty');
    if (cb.checked && parseInt(qty.value) === 0) qty.value = 1;
    if (!cb.checked) qty.value = 0;
    calculateTotal();
}));
document.querySelectorAll('.priority-radio').forEach(r => r.addEventListener('change', () => {
    refreshCardStyles('priority-radio', 'priority-card');
    calculateTotal();
    updateEstimasi();
}));
document.querySelectorAll('.pay-radio').forEach(r => r.addEventListener('change', () => {
    refreshCardStyles('pay-radio', 'pay-card');
}));

// ── Estimasi selesai ──────────────────────────────────────────────────
function updateEstimasi() {
    const dateVal = document.getElementById('pickupDate').value;
    const timeVal = document.getElementById('pickupTime').value;
    if (!dateVal) { document.getElementById('estimasiBox').classList.add('hidden'); return; }

    const days    = document.querySelector('.priority-radio:checked')?.dataset.days || 3;
    const pickup  = new Date(`${dateVal}T${timeVal}`);
    const selesai = new Date(pickup.getTime() + parseInt(days) * 24 * 60 * 60 * 1000);

    const hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const label = `${hari[selesai.getDay()]}, ${selesai.getDate()} ${bulan[selesai.getMonth()]} ${selesai.getFullYear()} pukul ${String(selesai.getHours()).padStart(2,'0')}.${String(selesai.getMinutes()).padStart(2,'0')}`;

    document.getElementById('estimasiText').textContent = label;
    document.getElementById('estimasiBox').classList.remove('hidden');
}

// ── Validasi submit ───────────────────────────────────────────────────
document.getElementById('orderForm').addEventListener('submit', function(e) {
    const grand = parseInt(document.getElementById('inputGrandTotal').value);
    if (grand === 0) {
        e.preventDefault();
        showToast('Pilih minimal satu layanan terlebih dahulu.', 'error');
        return;
    }
    const mode = document.getElementById('modeWalkin').classList.contains('hidden') ? 'registered' : 'walkin';
    if (mode === 'registered' && !document.getElementById('customerIdInput').value) {
        e.preventDefault();
        showToast('Pilih customer terlebih dahulu.', 'error');
        return;
    }
});

// ── Toast ────────────────────────────────────────────────────────────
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

<?php if (!empty($_SESSION['flash_message'])): ?>
showToast(<?= json_encode($_SESSION['flash_message']) ?>, <?= json_encode($_SESSION['flash_type'] ?? 'success') ?>);
<?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
<?php endif; ?>

// Init
calculateTotal();
refreshCardStyles('priority-radio', 'priority-card');
refreshCardStyles('pay-radio', 'pay-card');
</script>
</body>
</html>