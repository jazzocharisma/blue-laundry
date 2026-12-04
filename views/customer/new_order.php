<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - New Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; margin: 0; padding: 0; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background-color: #ffffff; box-shadow: 0 0 50px rgba(0,0,0,0.05); position: relative; overflow-x: hidden; }

        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background-color: #cbd5e1; border-radius: 20px; }

        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }

        #toast {
            position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(80px);
            background:#1e293b; color:#fff; padding:12px 20px; border-radius:12px;
            font-size:13px; font-weight:600; z-index:9999; opacity:0;
            transition:all .3s ease; display:flex; align-items:center; gap:8px; pointer-events:none;
        }
        #toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
        #toast.success { background:#15803d; }
        #toast.error { background:#be123c; }
    </style>
</head>
<body class="bg-slate-900 py-4">
<div id="toast"><i class="fa-solid fa-circle-check"></i><span id="toast-msg"></span></div>

<div class="page-container flex flex-col justify-between">

    <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center z-10 sticky top-0">
        <div class="flex items-center gap-6 cursor-pointer" onclick="window.location.href='index.php?page=dashboard_customer'">
            <div class="w-9 h-9 bg-blue-600 text-white rounded-xl flex items-center justify-center font-black text-base shadow-md shadow-blue-500/20">B</div>
            <span class="font-black text-sm tracking-tight text-slate-800">Blue Laundry</span>
        </div>
        <nav class="flex gap-1">
            <a href="index.php?page=dashboard_customer" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">Track Order</a>
            <a href="index.php?page=new_order" class="px-3.5 py-2 text-xs transition bg-blue-600 text-white font-bold rounded-lg border border-blue-600">New Order</a>
            <a href="index.php?page=history" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">History</a>
            <a href="index.php?page=profile" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">My Profile</a>
        </nav>
        <a href="index.php?page=list_draft" class="px-4 py-2 border border-blue-200 text-blue-600 font-bold text-xs rounded-lg hover:bg-blue-50 transition">
            <i class="fa-regular fa-floppy-disk mr-1"></i> Draft
        </a>
    </header>

    <main class="flex-1 bg-slate-50 p-8">
        <form action="index.php?page=store_order" method="POST" id="orderForm">

            <div class="grid grid-cols-3 gap-6 items-start">

                <div class="col-span-2 space-y-6">

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 bg-slate-50/50 border-b border-slate-200 flex items-center gap-2">
                            <i class="fa-solid fa-circle-user text-blue-600"></i>
                            <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Customer</h3>
                        </div>
                        <div class="p-5 flex items-center justify-between border-b border-slate-100">
                            <div class="flex items-center gap-4">
                                <div class="w-10 h-10 bg-slate-800 text-white rounded-full flex items-center justify-center font-bold text-sm">
                                    <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800"><?= htmlspecialchars($_SESSION['nama'] ?? 'Nama Pelanggan') ?></p>
                                    <p class="text-[11px] text-slate-400 mt-0.5">Member Laundry</p>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-slate-300 text-sm"></i>
                        </div>
                        <div class="p-5 flex items-center justify-between cursor-pointer hover:bg-slate-50 transition group">
                            <div class="flex items-center gap-4 w-full">
                                <div class="w-10 h-10 bg-slate-100 text-blue-600 rounded-full flex items-center justify-center text-sm"><i class="fa-solid fa-location-dot"></i></div>
                                <div class="flex-1">
                                    <p class="text-xs font-bold text-slate-800 mb-1">Alamat Penjemputan</p>
                                    <textarea name="alamat_pengiriman" rows="1" required placeholder="Ketik detail alamat Anda di sini..." class="w-full bg-transparent text-sm font-medium text-slate-600 focus:outline-none resize-none"></textarea>
                                </div>
                            </div>
                            <i class="fa-solid fa-chevron-right text-slate-300 text-sm group-hover:text-blue-500 transition"></i>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 bg-slate-50/50 border-b border-slate-200 flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-basket-shopping text-blue-600"></i>
                                <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Service</h3>
                            </div>
                            <span class="px-2.5 py-1 bg-blue-100 text-blue-700 font-bold text-[10px] rounded-full" id="selectedCount">0 dipilih</span>
                        </div>

                        <div class="grid grid-cols-12 gap-4 px-5 py-3 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                            <div class="col-span-6">Item</div>
                            <div class="col-span-2 text-center">Unit</div>
                            <div class="col-span-2 text-center">Qty</div>
                            <div class="col-span-2 text-right">Price</div>
                        </div>

                        <div class="max-h-64 overflow-y-auto custom-scrollbar" id="serviceListContainer">
                            <?php if (!empty($services)): ?>
                                <?php foreach ($services as $service): ?>
                                    <div class="grid grid-cols-12 gap-4 px-5 py-3 border-b border-slate-50 items-center hover:bg-slate-50/50 transition service-row">

                                        <div class="col-span-6 flex items-center gap-3">
                                            <input type="checkbox" name="items[<?= $service['id'] ?>][selected]" value="1" class="item-checkbox w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500 cursor-pointer"
                                                   data-id="<?= $service['id'] ?>"
                                                   data-name="<?= htmlspecialchars($service['nama_layanan']) ?>"
                                                   data-price="<?= $service['harga'] ?>">

                                            <input type="hidden" name="items[<?= $service['id'] ?>][service_id]" value="<?= $service['id'] ?>">

                                            <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                                                <i class="fa-solid <?= strtolower($service['kategori']) === 'satuan' ? 'fa-shoe-prints' : 'fa-shirt' ?>"></i>
                                            </div>
                                            <div>
                                                <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($service['nama_layanan']) ?></p>
                                                <p class="text-[10px] text-slate-400">Per <?= htmlspecialchars($service['satuan']) ?> | <?= htmlspecialchars($service['kategori']) ?></p>
                                            </div>
                                        </div>

                                        <div class="col-span-2 text-center text-xs font-medium text-slate-500"><?= htmlspecialchars($service['satuan']) ?></div>

                                        <div class="col-span-2 flex justify-center items-center gap-2">
                                            <button type="button" class="btn-minus w-6 h-6 rounded border border-slate-200 flex items-center justify-center text-slate-400 hover:text-blue-600 hover:border-blue-300 transition"><i class="fa-solid fa-minus text-[10px]"></i></button>
                                            <input type="number" name="items[<?= $service['id'] ?>][qty]" value="0" min="0" class="item-qty w-8 text-center text-xs font-bold text-slate-800 bg-transparent focus:outline-none">
                                            <button type="button" class="btn-plus w-6 h-6 rounded border border-blue-200 bg-blue-50 flex items-center justify-center text-blue-600 hover:bg-blue-100 transition"><i class="fa-solid fa-plus text-[10px]"></i></button>
                                        </div>

                                        <div class="col-span-2 text-right text-xs font-bold text-slate-800">
                                            Rp <?= number_format($service['harga'], 0, ',', '.') ?><span class="text-[10px] font-medium text-slate-400">/<?= $service['satuan'] ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-5 space-y-4">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-clock text-blue-600"></i>
                            <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Priority</h3>
                        </div>
                        <div class="grid grid-cols-3 gap-4">
                            <label class="cursor-pointer">
                                <input type="radio" name="prioritas" value="Reguler" class="peer sr-only priority-radio" data-surcharge="0" checked required>
                                <div class="px-2 py-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <p class="text-xs font-bold text-slate-800 mb-0.5 peer-checked:text-blue-600">Reguler</p>
                                    <p class="text-[10px] text-slate-400">1 day</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="prioritas" value="Express" class="peer sr-only priority-radio" data-surcharge="9000" required>
                                <div class="px-2 py-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <p class="text-xs font-bold text-slate-800 mb-0.5 peer-checked:text-blue-600">Express</p>
                                    <p class="text-[10px] text-slate-400">12 hours</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="prioritas" value="Rush" class="peer sr-only priority-radio" data-surcharge="15000" required>
                                <div class="px-2 py-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <p class="text-xs font-bold text-slate-800 mb-0.5 peer-checked:text-blue-600">Rush</p>
                                    <p class="text-[10px] text-slate-400">6 hours</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-5 space-y-3">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-calendar-days text-blue-600"></i>
                            <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Schedule</h3>
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-slate-100">
                            <div class="flex items-center gap-3 text-slate-700"><i class="fa-regular fa-calendar text-slate-400 w-4"></i><span class="text-xs font-bold">Pickup date</span></div>
                            <input type="date" name="pickup_date" required min="<?= date('Y-m-d') ?>" class="text-xs font-bold text-slate-800 bg-transparent text-right focus:outline-none">
                        </div>
                        <div class="flex items-center justify-between py-2 border-b border-slate-100">
                            <div class="flex items-center gap-3 text-slate-700"><i class="fa-regular fa-clock text-slate-400 w-4"></i><span class="text-xs font-bold">Pickup time</span></div>
                            <select name="pickup_time" required class="text-xs font-bold text-slate-800 bg-transparent text-right focus:outline-none cursor-pointer">
                                <option value="09:00:00">07.00 - 08.00</option>
                                <option value="13:00:00">12.00 - 14.00</option>
                                <option value="16:00:00">16.00 - 18.00</option>
                            </select>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-5 space-y-3">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-pen-to-square text-blue-600"></i>
                            <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Special instructions</h3>
                        </div>
                        <textarea name="catatan" rows="3" placeholder="e.g. use fresh fragrance, handle delicates with care..." class="w-full p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-700 focus:outline-none focus:border-blue-400 transition resize-none" maxlength="1000" oninput="document.getElementById('charCount').textContent = this.value.length"></textarea>
                        <p class="text-[10px] text-slate-400 text-right"><span id="charCount">0</span>/1000</p>
                    </div>

                </div>

                <div class="col-span-1 space-y-6 sticky top-24">

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-money-check-dollar text-blue-600"></i>
                            <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Payment method</h3>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="Cash" class="peer sr-only payment-radio" checked required>
                                <div class="p-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <i class="fa-solid fa-money-bill-1 text-2xl text-slate-700 peer-checked:text-blue-600 payment-icon mb-2"></i>
                                    <p class="text-xs font-bold text-slate-800 payment-label">Cash</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="QRIS" class="peer sr-only payment-radio" required>
                                <div class="p-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <i class="fa-solid fa-qrcode text-2xl text-slate-700 payment-icon mb-2"></i>
                                    <p class="text-xs font-bold text-slate-800 payment-label">QRIS</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="E-Wallet" class="peer sr-only payment-radio" required>
                                <div class="p-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <i class="fa-solid fa-wallet text-2xl text-slate-700 payment-icon mb-2"></i>
                                    <p class="text-xs font-bold text-slate-800 payment-label">E-Wallet</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="metode_pembayaran" value="Transfer" class="peer sr-only payment-radio" required>
                                <div class="p-4 border border-slate-200 rounded-xl text-center transition peer-checked:border-blue-600 peer-checked:bg-blue-50/50 hover:border-blue-400">
                                    <i class="fa-solid fa-building-columns text-2xl text-slate-700 payment-icon mb-2"></i>
                                    <p class="text-xs font-bold text-slate-800 payment-label">Transfer</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-file-invoice text-blue-600"></i>
                            <h3 class="text-xs font-extrabold text-slate-800 tracking-wider">Order Summary</h3>
                        </div>

                        <div id="summaryItems" class="space-y-2 pb-4 border-b border-slate-100 text-xs font-medium text-slate-600">
                            <p class="text-slate-400 italic">Belum ada item terpilih.</p>
                        </div>

                        <div class="flex justify-between items-center pt-2">
                            <span class="text-base font-extrabold text-slate-800">Total</span>
                            <span class="text-2xl font-black text-blue-600" id="grandTotal">Rp 0</span>
                            <input type="hidden" name="total_tagihan" id="inputGrandTotal" value="0">
                        </div>

                        <button type="button" id="btnSaveDraft" class="w-full py-3 bg-white border border-blue-200 text-blue-600 font-bold text-sm rounded-xl hover:bg-blue-50 transition mt-4 flex items-center justify-center gap-2">
                            <i class="fa-regular fa-floppy-disk"></i> Save draft
                        </button>
                        <button type="submit" class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-xl transition shadow-lg shadow-blue-600/30 flex items-center justify-center gap-2">
                            <i class="fa-solid fa-circle-check"></i> Confirm Order
                        </button>
                    </div>

                </div>
            </div>
        </form>
    </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const serviceListContainer = document.getElementById('serviceListContainer');
            const priorityRadios = document.querySelectorAll('.priority-radio');

            const selectedCountEl = document.getElementById('selectedCount');
            const summaryItemsEl = document.getElementById('summaryItems');
            const grandTotalEl = document.getElementById('grandTotal');
            const inputGrandTotal = document.getElementById('inputGrandTotal');

            const formatRupiah = (number) => {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
            };

            const calculateTotal = () => {
                const checkboxes = document.querySelectorAll('.item-checkbox');
                let itemTotal = 0;
                let countSelected = 0;
                let summaryHTML = '';

                checkboxes.forEach((cb) => {
                    const row = cb.closest('.service-row');
                    const qtyInput = row.querySelector('.item-qty');

                    if (cb.checked) {
                        countSelected++;
                        let qty = parseInt(qtyInput.value) || 0;

                        if (qty === 0) {
                            qty = 1;
                            qtyInput.value = 1;
                        }

                        const price = parseFloat(cb.dataset.price);
                        const subtotal = qty * price;
                        itemTotal += subtotal;

                        summaryHTML += `
                            <div class="flex justify-between items-start">
                                <span>${cb.dataset.name} (${qty}x)</span>
                                <span class="font-bold text-slate-800">${formatRupiah(subtotal)}</span>
                            </div>
                        `;
                    } else {
                        qtyInput.value = 0;
                    }
                });

                let surcharge = 0;
                let priorityName = '';
                priorityRadios.forEach(radio => {
                    if (radio.checked) {
                        surcharge = parseFloat(radio.dataset.surcharge);
                        priorityName = radio.value;
                    }
                });

                if (surcharge > 0 && itemTotal > 0) {
                    summaryHTML += `
                        <div class="flex justify-between items-start pt-2">
                            <span>${priorityName} Surcharge</span>
                            <span class="font-bold text-rose-500">+${formatRupiah(surcharge)}</span>
                        </div>
                    `;
                }

                if (countSelected === 0) {
                    summaryHTML = '<p class="text-slate-400 italic">Belum ada item terpilih.</p>';
                }

                const grandTotal = itemTotal > 0 ? itemTotal + surcharge : 0;

                selectedCountEl.textContent = `${countSelected} dipilih`;
                summaryItemsEl.innerHTML = summaryHTML;
                grandTotalEl.textContent = formatRupiah(grandTotal);
                inputGrandTotal.value = grandTotal;
            };

            serviceListContainer.addEventListener('change', (e) => {
                if (e.target.classList.contains('item-checkbox')) calculateTotal();
            });
            priorityRadios.forEach(radio => radio.addEventListener('change', calculateTotal));

            serviceListContainer.addEventListener('click', (e) => {
                const plusBtn  = e.target.closest('.btn-plus');
                const minusBtn = e.target.closest('.btn-minus');

                if (plusBtn) {
                    const row = plusBtn.closest('.service-row');
                    const input = row.querySelector('.item-qty');
                    const checkbox = row.querySelector('.item-checkbox');
                    input.value = parseInt(input.value || 0) + 1;
                    checkbox.checked = true;
                    calculateTotal();
                }

                if (minusBtn) {
                    const row = minusBtn.closest('.service-row');
                    const input = row.querySelector('.item-qty');
                    const checkbox = row.querySelector('.item-checkbox');
                    let val = parseInt(input.value || 0);
                    if (val > 1) {
                        input.value = val - 1;
                    } else {
                        input.value = 0;
                        checkbox.checked = false;
                    }
                    calculateTotal();
                }
            });

            document.getElementById('orderForm').addEventListener('submit', (e) => {
                if (parseInt(inputGrandTotal.value) === 0) {
                    e.preventDefault();
                    alert('Harap pilih minimal satu layanan sebelum menyimpan pesanan.');
                }
            });

            window.calculateTotal = calculateTotal;
        });

        function showToast(msg, type='success') {
            const t = document.getElementById('toast');
            document.getElementById('toast-msg').textContent = msg;
            t.className = 'show ' + type;
            setTimeout(() => t.className = '', 3000);
        }

        document.getElementById('btnSaveDraft').addEventListener('click', () => {
            const form = document.getElementById('orderForm');
            form.action = 'index.php?page=store_draft';
            form.submit();
        });
    </script>
</body>
</html>