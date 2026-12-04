<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Track Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; margin: 0; padding: 0; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background-color: #ffffff; box-shadow: 0 0 50px rgba(0,0,0,0.05); position: relative; overflow-x: hidden; }
        .order-panel { display: none; }
        .order-panel.active { display: contents; }
    </style>
</head>
<?php
    // Nomor WhatsApp Concierge — ganti dengan nomor asli Blue Laundry
    $waConciergeNumber = '6281234567890';
?>
<body class="bg-slate-900 py-4">
    <div class="page-container flex flex-col justify-between">

        <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center z-10">
            <div class="flex items-center gap-6 cursor-pointer">
                <div class="w-9 h-9 bg-blue-600 text-white rounded-xl flex items-center justify-center font-black text-base shadow-md shadow-blue-500/20">B</div>
                <span class="font-black text-sm tracking-tight text-slate-800">Blue Laundry</span>
            </div>
            <nav class="flex gap-1">
                <a href="index.php?page=dashboard_customer" class="px-3.5 py-2 text-xs transition bg-blue-600 text-white font-bold rounded-lg">Track Order</a>
                <a href="index.php?page=new_order" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">New Order</a>
                <a href="index.php?page=history" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">History</a>
                <a href="index.php?page=profile" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">My Profile</a>
            </nav>
            <div class="flex items-center gap-3">
                <a href="#" class="w-9 h-9 bg-slate-50 hover:bg-slate-100 rounded-full flex items-center justify-center text-slate-500 relative transition">
                    <i class="fa-regular fa-bell"></i>
                    <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-rose-500 rounded-full"></span>
                </a>
                <div class="w-8 h-8 bg-blue-50 text-blue-600 border border-blue-100 font-black text-xs rounded-full flex items-center justify-center">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?>
                </div>
            </div>
        </header>
        
        <main class="flex-1 bg-slate-50/50 p-8 space-y-6">

            <!-- Page Header -->
            <div class="flex justify-between items-end">
                <div>
                    <h2 class="text-base font-extrabold text-slate-800 tracking-tight">Track Your Active Orders</h2>
                    <p class="text-xs text-slate-400 font-medium mt-0.5">
                        <?= count($activeOrders) ?> order sedang berjalan
                    </p>
                </div>
            </div>

            <!-- Order Tabs (hanya tampil jika lebih dari 1 order) -->
            <?php if (count($activeOrders) > 1): ?>
            <div class="flex gap-2 overflow-x-auto pb-1">
                <?php foreach ($activeOrders as $i => $o): ?>
                    <?php
                        $tabStatus = strtolower($o['status_pesanan']);
                        $tabColor  = match(true) {
                            in_array($tabStatus, ['dijemput', 'menunggu']) => 'text-amber-600 bg-amber-50 border-amber-200',
                            $tabStatus === 'diproses'                      => 'text-blue-600 bg-blue-50 border-blue-200',
                            $tabStatus === 'selesai'                       => 'text-emerald-600 bg-emerald-50 border-emerald-200',
                            default                                        => 'text-slate-600 bg-slate-50 border-slate-200',
                        };
                    ?>
                    <button
                        onclick="switchTab(<?= $i ?>)"
                        id="tab-btn-<?= $i ?>"
                        class="tab-btn flex-shrink-0 px-4 py-2 rounded-xl border text-xs font-bold transition
                               <?= $i === 0 ? 'bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-500/20' : 'bg-white text-slate-600 border-slate-200 hover:border-blue-300' ?>">
                        <i class="fa-solid fa-bag-shopping mr-1.5 opacity-70"></i>
                        Order #BL-<?= htmlspecialchars($o['id']) ?>
                        <span class="ml-1.5 px-1.5 py-0.5 rounded-md text-[10px] font-black <?= $i === 0 ? 'bg-blue-500 text-white' : $tabColor ?>">
                            <?= ucfirst($o['status_pesanan']) ?>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Order Panels -->
            <?php foreach ($activeOrders as $i => $activeOrder):
                $orderItems = $allOrderItems[$activeOrder['id']];
            ?>
            <div id="order-panel-<?= $i ?>" class="order-panel <?= $i === 0 ? 'active' : '' ?>">

                <div class="grid grid-cols-3 gap-6">
                    <div class="col-span-2 space-y-6">

                        <!-- Status & Estimasi -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm flex justify-between items-center">
                            <div>
                                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Estimasi Selesai</p>
                                <?php 
                                    $waktuEstimasi = strtotime($activeOrder['estimasi_selesai']);
                                    $jam    = date('h:i', $waktuEstimasi);
                                    $ampm   = date('A', $waktuEstimasi);
                                    $tanggal = date('d M Y', $waktuEstimasi);
                                ?>
                                <p class="text-3xl font-black text-slate-800 mt-1"><?= $jam ?> <span class="text-sm font-bold text-slate-400 uppercase"><?= $ampm ?></span></p>
                                <p class="text-[11px] text-slate-400 font-medium mt-1"><?= $tanggal ?></p>
                            </div>
                            <div>
                                <p class="text-[10px] text-slate-400 font-medium mb-1 text-right">Order ID</p>
                                <p class="text-xs font-black text-slate-700 mb-2 text-right">#BL-<?= htmlspecialchars($activeOrder['id']) ?></p>
                                <div class="px-4 py-2 bg-amber-50 border border-amber-100 text-amber-700 font-bold text-xs rounded-xl flex items-center gap-2">
                                    <i class="fa-solid fa-spinner fa-spin"></i> <?= ucfirst($activeOrder['status_pesanan']) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Order Lifecycle -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm space-y-4">
                            <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider border-b border-slate-50 pb-2">Order Lifecycle</h3>
                            
                            <?php
                                $statusLevel = 0;
                                $currentStatus = strtolower($activeOrder['status_pesanan']);
                                if (in_array($currentStatus, ['menunggu', 'dijemput', 'pickup'])) {
                                    $statusLevel = 1;
                                } elseif ($currentStatus == 'diproses') {
                                    $statusLevel = 2;
                                } elseif ($currentStatus == 'selesai') {
                                    $statusLevel = 3;
                                } elseif (in_array($currentStatus, ['dikirim', 'pengiriman'])) {
                                    $statusLevel = 4;
                                }
                            ?>

                            <div class="grid grid-cols-4 relative pt-2">
                                <div class="absolute top-5 left-1/8 right-1/8 h-0.5 bg-slate-100 z-0"></div>
                                
                                <?php
                                    $steps = [
                                        ['label' => 'Dijemput',   'level' => 1],
                                        ['label' => 'Diproses',   'level' => 2],
                                        ['label' => 'Selesai',    'level' => 3],
                                        ['label' => 'Pengiriman', 'level' => 4],
                                    ];
                                    foreach ($steps as $idx => $step):
                                        $done    = $statusLevel > $step['level'];
                                        $active  = $statusLevel >= $step['level'];
                                        $circleClass = $active ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-400';
                                        $labelClass  = $active ? 'text-blue-600' : 'text-slate-400';
                                ?>
                                <div class="text-center z-10">
                                    <div class="w-7 h-7 rounded-full <?= $circleClass ?> flex items-center justify-center text-xs font-bold mx-auto">
                                        <?= $done ? '<i class="fa-solid fa-check"></i>' : ($idx + 1) ?>
                                    </div>
                                    <p class="text-[11px] font-bold <?= $labelClass ?> mt-2"><?= $step['label'] ?></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Order Details -->
                        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm space-y-4">
                            <div class="flex justify-between items-center border-b border-slate-50 pb-2">
                                <h3 class="text-xs font-extrabold text-slate-800 uppercase tracking-wider">Order Details</h3>
                                <a href="#" class="text-xs text-blue-600 font-bold hover:underline">View Receipt</a>
                            </div>
                            <div class="space-y-2 text-xs font-medium text-slate-600">
                                
                                <?php foreach ($orderItems as $item): ?>
                                    <div class="flex justify-between items-center bg-slate-50 p-3 rounded-xl">
                                        <div>
                                            <p class="font-bold text-slate-800"><?= htmlspecialchars($item['nama_layanan']) ?></p>
                                            <p class="text-[10px] text-slate-400">Qty: <?= htmlspecialchars($item['jumlah_berat']) ?></p>
                                        </div>
                                        <span class="font-black text-slate-800">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                                    </div>
                                <?php endforeach; ?>

                                <?php 
                                    $surcharge = 0;
                                    $prioritas = $activeOrder['prioritas'] ?? 'Reguler';
                                    if (strtolower($prioritas) == 'express') $surcharge = 9000;
                                    elseif (strtolower($prioritas) == 'rush') $surcharge = 15000;
                                ?>
                                
                                <?php if ($surcharge > 0): ?>
                                    <div class="flex justify-between items-center bg-rose-50/50 p-3 rounded-xl border border-rose-100">
                                        <div>
                                            <p class="font-bold text-rose-600"><i class="fa-solid fa-bolt mr-1"></i> Surcharge (<?= htmlspecialchars($prioritas) ?>)</p>
                                            <p class="text-[10px] text-rose-400">Biaya tambahan prioritas waktu</p>
                                        </div>
                                        <span class="font-black text-rose-600">+ Rp <?= number_format($surcharge, 0, ',', '.') ?></span>
                                    </div>
                                <?php endif; ?>

                                <div class="flex justify-between text-blue-600 font-black text-sm pt-2 border-t border-slate-50">
                                    <span>Total Tagihan:</span>
                                    <span>Rp <?= number_format($activeOrder['total_tagihan'], 0, ',', '.') ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm space-y-4">
                            <h3 class="text-xs font-extrabold text-slate-800 border-b border-slate-50 pb-2"><i class="fa-solid fa-location-dot text-blue-500 mr-1"></i> Delivery Address</h3>
                            <div class="h-28 bg-slate-100 rounded-xl overflow-hidden relative border border-slate-200/50">
                                <div class="absolute inset-0 bg-blue-50/50 flex items-center justify-center text-slate-400 font-bold text-[11px] uppercase tracking-wider">Simulated Map View Grid</div>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($_SESSION['nama'] ?? 'Pelanggan') ?></p>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed" data-alamat-display="<?= (int)$activeOrder['id'] ?>"><?= htmlspecialchars($activeOrder['alamat_pengiriman'] ?? 'Alamat tidak tersedia.') ?></p>
                            </div>
                            <button type="button" class="edit-address-btn w-full py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 font-bold rounded-xl text-xs transition" data-order-id="<?= (int)$activeOrder['id'] ?>" data-alamat="<?= htmlspecialchars($activeOrder['alamat_pengiriman'] ?? '', ENT_QUOTES) ?>">Edit Address</button>
                        </div>

                        <div class="bg-blue-50 border border-blue-100 p-5 rounded-2xl space-y-3">
                            <p class="text-xs font-extrabold text-blue-900 flex items-center gap-1.5"><i class="fa-solid fa-circle-question text-blue-500 text-sm"></i> Need Help?</p>
                            <p class="text-[11px] text-blue-700 leading-relaxed font-medium">Have questions about your active laundry process or delivery schedule? Contact our concierge counter.</p>
                            <a href="https://wa.me/<?= $waConciergeNumber ?>?text=<?= rawurlencode('Halo Blue Laundry, saya mau tanya tentang order #BL-' . $activeOrder['id']) ?>" target="_blank" rel="noopener" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl transition shadow-md shadow-blue-600/10 uppercase tracking-wider text-center block">Contact Concierge</a>
                        </div>
                    </div>
                </div>

            </div><!-- end order-panel -->
            <?php endforeach; ?>

        </main>
    </div>

    <!-- Edit Address Modal (shared, dipakai untuk semua order panel) -->
    <div id="editAddressModal" class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 hidden items-center justify-center">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md mx-4 p-6 space-y-4">
            <div class="flex justify-between items-center">
                <h3 class="text-sm font-extrabold text-slate-800">Edit Alamat Pengiriman</h3>
                <button type="button" onclick="closeEditAddressModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="editAddressForm" class="space-y-3">
                <input type="hidden" id="editAddressOrderId" name="order_id">
                <textarea id="editAddressInput" name="alamat_baru" rows="4"
                    class="w-full px-3 py-2.5 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-200 resize-none"
                    placeholder="Masukkan alamat lengkap..."></textarea>
                <p id="editAddressError" class="text-[11px] text-rose-500 font-medium hidden"></p>
                <div class="flex gap-2 pt-1">
                    <button type="button" onclick="closeEditAddressModal()" class="flex-1 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 font-bold rounded-xl text-xs transition">Batal</button>
                    <button type="submit" id="editAddressSubmitBtn" class="flex-1 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function switchTab(index) {
            // Sembunyikan semua panel
            document.querySelectorAll('.order-panel').forEach(p => p.classList.remove('active'));
            // Reset semua tombol tab
            document.querySelectorAll('.tab-btn').forEach((btn, i) => {
                btn.className = btn.className
                    .replace('bg-blue-600 text-white border-blue-600 shadow-md shadow-blue-500/20', '')
                    .trim();
                btn.classList.add('bg-white', 'text-slate-600', 'border-slate-200', 'hover:border-blue-300');
                // Reset badge warna
                const badge = btn.querySelector('span');
                if (badge) {
                    badge.classList.remove('bg-blue-500', 'text-white');
                }
            });

            // Aktifkan panel & tab yang dipilih
            document.getElementById('order-panel-' + index).classList.add('active');
            const activeBtn = document.getElementById('tab-btn-' + index);
            activeBtn.classList.remove('bg-white', 'text-slate-600', 'border-slate-200', 'hover:border-blue-300');
            activeBtn.classList.add('bg-blue-600', 'text-white', 'border-blue-600', 'shadow-md', 'shadow-blue-500/20');
            // Aktifkan badge
            const activeBadge = activeBtn.querySelector('span');
            if (activeBadge) {
                activeBadge.classList.add('bg-blue-500', 'text-white');
            }
        }
    </script>

    <script>
        // ---- Edit Address Modal ----
        function openEditAddressModal(orderId, alamat) {
            document.getElementById('editAddressOrderId').value = orderId;
            document.getElementById('editAddressInput').value = alamat;
            document.getElementById('editAddressError').classList.add('hidden');
            const modal = document.getElementById('editAddressModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditAddressModal() {
            const modal = document.getElementById('editAddressModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.querySelectorAll('.edit-address-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openEditAddressModal(btn.dataset.orderId, btn.dataset.alamat);
            });
        });

        document.getElementById('editAddressForm').addEventListener('submit', function (e) {
            e.preventDefault();

            const orderId      = document.getElementById('editAddressOrderId').value;
            const alamatBaru   = document.getElementById('editAddressInput').value.trim();
            const errorEl      = document.getElementById('editAddressError');
            const submitBtn    = document.getElementById('editAddressSubmitBtn');
            errorEl.classList.add('hidden');

            if (!alamatBaru) {
                errorEl.textContent = 'Alamat tidak boleh kosong';
                errorEl.classList.remove('hidden');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            fetch('index.php?page=update_address', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'order_id=' + encodeURIComponent(orderId) + '&alamat_baru=' + encodeURIComponent(alamatBaru)
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Simpan';

                if (data.success) {
                    document.querySelectorAll('[data-alamat-display="' + orderId + '"]').forEach(function (el) {
                        el.textContent = data.alamat;
                    });
                    document.querySelectorAll('.edit-address-btn[data-order-id="' + orderId + '"]').forEach(function (btn) {
                        btn.dataset.alamat = data.alamat;
                    });
                    closeEditAddressModal();
                } else {
                    errorEl.textContent = data.message || 'Gagal memperbarui alamat';
                    errorEl.classList.remove('hidden');
                }
            })
            .catch(function () {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Simpan';
                errorEl.textContent = 'Terjadi kesalahan koneksi';
                errorEl.classList.remove('hidden');
            });
        });
    </script>
</body>
</html>