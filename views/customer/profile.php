<?php
// views/customer/profile.php
// Variabel dari controller: $user, $stats, $flash

function formatTanggalIndo($datetime) {
    if (!$datetime) return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int)date('m', $ts)] . ' ' . date('Y', $ts);
}

function formatRupiahProfile($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

$nama     = htmlspecialchars($user['nama']  ?? '');
$email    = htmlspecialchars($user['email'] ?? '');
$no_hp    = htmlspecialchars($user['no_hp'] ?? '');
$inisial  = strtoupper(mb_substr($user['nama'] ?? 'U', 0, 2));
$bergabung = formatTanggalIndo($user['created_at'] ?? null);

$total_order       = (int)($stats['total_order']      ?? 0);
$total_pengeluaran = formatRupiahProfile($stats['total_pengeluaran'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry — My Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; }
        .page-container {
            width: 1440px; margin: 0 auto; min-height: 100vh;
            background: #fff; box-shadow: 0 0 50px rgba(0,0,0,0.05);
            overflow-x: hidden;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

        /* Panel slide transition */
        .panel { display: none; }
        .panel.active { display: block; animation: panelIn 0.2s ease; }
        @keyframes panelIn {
            from { opacity: 0; transform: translateY(6px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Toast */
        #toast {
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            transform: translateY(100px);
            opacity: 0;
        }
        #toast.show { transform: translateY(0); opacity: 1; }

        /* Input focus ring */
        .input-field {
            width: 100%; padding: 0.5rem 0.75rem; font-size: 0.75rem;
            border: 1px solid #e2e8f0; border-radius: 0.75rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 500; color: #1e293b; background: #f8fafc;
            transition: border-color 0.15s, box-shadow 0.15s;
            outline: none;
        }
        .input-field:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); background: #fff; }
        .input-field.error  { border-color: #f43f5e; box-shadow: 0 0 0 3px rgba(244,63,94,0.1); }

        /* Password strength bar */
        .strength-bar { height: 3px; border-radius: 999px; transition: width 0.3s, background 0.3s; }

        /* Menu item aktif */
        .menu-item.active { color: #2563eb; background: #eff6ff; border-radius: 0.75rem; }
        .menu-item { transition: all 0.15s; border-radius: 0.75rem; }
        .menu-item:hover { background: #f8fafc; }
    </style>
</head>
<body class="bg-slate-900 py-4">
<div class="page-container flex flex-col">

    <!-- ══ HEADER ══════════════════════════════════════════════════════════ -->
    <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center z-10">
        <div class="flex items-center gap-6 cursor-pointer" onclick="location.href='index.php?page=dashboard_customer'">
            <div class="w-9 h-9 bg-blue-600 text-white rounded-xl flex items-center justify-center font-black text-base shadow-md shadow-blue-500/20">B</div>
            <span class="font-black text-sm tracking-tight text-slate-800">Blue Laundry</span>
        </div>
        <nav class="flex gap-1">
            <a href="index.php?page=dashboard_customer" class="px-3.5 py-2 text-xs text-slate-600 hover:text-slate-800 font-medium transition">Track Order</a>
            <a href="index.php?page=new_order"          class="px-3.5 py-2 text-xs text-slate-600 hover:text-slate-800 font-medium transition">New Order</a>
            <a href="index.php?page=history"            class="px-3.5 py-2 text-xs text-slate-600 hover:text-slate-800 font-medium transition">History</a>
            <a href="index.php?page=profile"            class="px-3.5 py-2 text-xs bg-blue-600 text-white font-bold rounded-lg">My Profile</a>
        </nav>
        <div class="flex items-center gap-3">
            <button class="w-9 h-9 bg-slate-50 hover:bg-slate-100 rounded-full flex items-center justify-center text-slate-500 relative transition">
                <i class="fa-regular fa-bell"></i>
                <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full"></span>
            </button>
            <div class="w-8 h-8 bg-blue-50 text-blue-600 border border-blue-100 font-black text-xs rounded-full flex items-center justify-center" id="header-avatar">
                <?= strtoupper(mb_substr($user['nama'] ?? 'U', 0, 1)) ?>
            </div>
        </div>
    </header>

    <!-- ══ MAIN ════════════════════════════════════════════════════════════ -->
    <main class="flex-1 bg-slate-50/50 p-8">
        <div class="grid grid-cols-3 gap-6 items-start">

            <!-- ── Sidebar kiri ────────────────────────────────────────── -->
            <div class="space-y-4">

                <!-- Kartu profil -->
                <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm text-center space-y-4">
                    <!-- Avatar -->
                    <div class="w-16 h-16 bg-blue-600 text-white font-black text-xl rounded-full flex items-center justify-center mx-auto shadow-md shadow-blue-500/20" id="sidebar-avatar">
                        <?= $inisial ?>
                    </div>
                    <!-- Nama & status -->
                    <div>
                        <h3 class="text-sm font-bold text-slate-800" id="sidebar-nama"><?= $nama ?></h3>
                        <p class="text-xs text-slate-400 font-medium mt-0.5">
                            <i class="fa-solid fa-calendar-days mr-1 text-slate-300"></i>
                            Bergabung <?= $bergabung ?>
                        </p>
                    </div>
                    <!-- Statistik -->
                    <div class="grid grid-cols-2 gap-2 border-t border-slate-50 pt-3">
                        <div class="text-center p-2 bg-slate-50 rounded-xl">
                            <strong class="text-sm text-slate-800"><?= $total_order ?></strong>
                            <p class="text-[10px] text-slate-400 mt-0.5 font-medium">Order Selesai</p>
                        </div>
                        <div class="text-center p-2 bg-slate-50 rounded-xl">
                            <strong class="text-sm text-slate-800"><?= $total_pengeluaran ?></strong>
                            <p class="text-[10px] text-slate-400 mt-0.5 font-medium">Total Belanja</p>
                        </div>
                    </div>
                </div>

                <!-- Menu navigasi -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-3 space-y-0.5">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider px-3 pt-1 pb-2">Pengaturan Akun</p>

                    <button onclick="bukaPanel('panel-profil')"
                        class="menu-item active w-full text-left px-3 py-2.5 text-xs font-semibold text-blue-600 flex items-center gap-3"
                        id="menu-profil">
                        <i class="fa-solid fa-user w-4 text-center"></i> Edit Profil
                    </button>

                    <button onclick="bukaPanel('panel-password')"
                        class="menu-item w-full text-left px-3 py-2.5 text-xs font-semibold text-slate-600 flex items-center gap-3"
                        id="menu-password">
                        <i class="fa-solid fa-lock w-4 text-center"></i> Ganti Password
                    </button>

                    <div class="border-t border-slate-50 mt-1 pt-1">
                        <button onclick="konfirmasiLogout()"
                            class="menu-item w-full text-left px-3 py-2.5 text-xs font-bold text-rose-500 flex items-center gap-3">
                            <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i> Keluar
                        </button>
                    </div>
                </div>

            </div><!-- end sidebar -->

            <!-- ── Panel kanan ─────────────────────────────────────────── -->
            <div class="col-span-2 space-y-4">

                <!-- ══ Panel: Edit Profil ══════════════════════════════════ -->
                <div class="panel active bg-white rounded-2xl border border-slate-100 shadow-sm p-6" id="panel-profil">
                    <div class="flex justify-between items-center border-b border-slate-50 pb-4 mb-5">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-800">Informasi Pribadi</h3>
                            <p class="text-xs text-slate-400 font-medium mt-0.5">Perbarui data profil akun Anda</p>
                        </div>
                        <!-- Toggle view/edit mode -->
                        <button onclick="toggleEditProfil()" id="btn-toggle-edit"
                            class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-600 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                            <i class="fa-solid fa-pen-to-square text-[10px]"></i> Edit
                        </button>
                    </div>

                    <!-- View mode (default) -->
                    <div id="view-mode" class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="bg-slate-50 rounded-xl px-4 py-3">
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Nama Lengkap</p>
                                <p class="text-xs font-bold text-slate-800" id="view-nama"><?= $nama ?></p>
                            </div>
                            <div class="bg-slate-50 rounded-xl px-4 py-3">
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Nomor HP</p>
                                <p class="text-xs font-bold text-slate-800" id="view-nohp"><?= $no_hp ?: '—' ?></p>
                            </div>
                            <div class="bg-slate-50 rounded-xl px-4 py-3 col-span-2">
                                <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider mb-1">Email</p>
                                <p class="text-xs font-bold text-slate-800" id="view-email"><?= $email ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Edit mode (tersembunyi) -->
                    <div id="edit-mode" class="hidden space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Nama Lengkap</label>
                                <input type="text" id="input-nama" class="input-field" value="<?= $nama ?>" placeholder="Nama lengkap">
                                <p class="text-[10px] text-rose-500 hidden" id="err-nama"></p>
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Nomor HP</label>
                                <input type="text" id="input-nohp" class="input-field" value="<?= $no_hp ?>" placeholder="08xxxxxxxxxx">
                                <p class="text-[10px] text-rose-500 hidden" id="err-nohp"></p>
                            </div>
                            <div class="col-span-2 space-y-1.5">
                                <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Email</label>
                                <input type="email" id="input-email" class="input-field" value="<?= $email ?>" placeholder="email@contoh.com">
                                <p class="text-[10px] text-rose-500 hidden" id="err-email"></p>
                            </div>
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button onclick="simpanProfil()" id="btn-simpan-profil"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                            </button>
                            <button onclick="batalEdit()"
                                class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold rounded-xl transition">
                                Batal
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ══ Panel: Ganti Password ═══════════════════════════════ -->
                <div class="panel bg-white rounded-2xl border border-slate-100 shadow-sm p-6" id="panel-password">
                    <div class="border-b border-slate-50 pb-4 mb-5">
                        <h3 class="text-sm font-extrabold text-slate-800">Ganti Password</h3>
                        <p class="text-xs text-slate-400 font-medium mt-0.5">Pastikan password baru minimal 8 karakter</p>
                    </div>

                    <div class="space-y-4 max-w-md">
                        <!-- Password lama -->
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Password Saat Ini</label>
                            <div class="relative">
                                <input type="password" id="pw-lama" class="input-field pr-9" placeholder="Masukkan password saat ini">
                                <button type="button" onclick="togglePw('pw-lama', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs transition">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <p class="text-[10px] text-rose-500 hidden" id="err-pw-lama"></p>
                        </div>

                        <!-- Password baru -->
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Password Baru</label>
                            <div class="relative">
                                <input type="password" id="pw-baru" class="input-field pr-9" placeholder="Minimal 8 karakter" oninput="cekKekuatanPassword(this.value)">
                                <button type="button" onclick="togglePw('pw-baru', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs transition">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <!-- Strength bar -->
                            <div class="flex gap-1 mt-1">
                                <div class="flex-1 h-1 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="strength-bar h-full w-0" id="bar1"></div>
                                </div>
                                <div class="flex-1 h-1 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="strength-bar h-full w-0" id="bar2"></div>
                                </div>
                                <div class="flex-1 h-1 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="strength-bar h-full w-0" id="bar3"></div>
                                </div>
                            </div>
                            <p class="text-[10px] text-slate-400" id="strength-label"></p>
                            <p class="text-[10px] text-rose-500 hidden" id="err-pw-baru"></p>
                        </div>

                        <!-- Konfirmasi password baru -->
                        <div class="space-y-1.5">
                            <label class="text-[10px] font-bold text-slate-500 uppercase tracking-wider">Konfirmasi Password Baru</label>
                            <div class="relative">
                                <input type="password" id="pw-konfirmasi" class="input-field pr-9" placeholder="Ulangi password baru">
                                <button type="button" onclick="togglePw('pw-konfirmasi', this)" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs transition">
                                    <i class="fa-solid fa-eye"></i>
                                </button>
                            </div>
                            <p class="text-[10px] text-rose-500 hidden" id="err-pw-konfirmasi"></p>
                        </div>

                        <button onclick="simpanPassword()" id="btn-simpan-pw"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                            <i class="fa-solid fa-shield-halved"></i> Ubah Password
                        </button>
                    </div>
                </div>

            </div><!-- end panel kanan -->
        </div>
    </main>
</div><!-- end .page-container -->


<!-- ══ MODAL KONFIRMASI LOGOUT ═══════════════════════════════════════════════ -->
<div id="logout-overlay"
     class="hidden fixed inset-0 z-50 flex items-center justify-center"
     style="background: rgba(15,23,42,0.45); backdrop-filter: blur(4px);">
    <div class="bg-white rounded-3xl shadow-2xl w-80 p-6 text-center space-y-4">
        <div class="w-12 h-12 bg-rose-50 rounded-2xl flex items-center justify-center text-rose-500 text-xl mx-auto">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
        </div>
        <div>
            <h3 class="text-sm font-extrabold text-slate-800">Keluar dari Aplikasi?</h3>
            <p class="text-xs text-slate-400 mt-1">Anda perlu login kembali untuk mengakses akun</p>
        </div>
        <div class="flex gap-2">
            <button onclick="tutupLogout()"
                class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                Batal
            </button>
            <a href="index.php?page=logout"
                class="flex-1 py-2.5 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold rounded-xl transition text-center">
                Ya, Keluar
            </a>
        </div>
    </div>
</div>


<!-- ══ TOAST NOTIFIKASI ══════════════════════════════════════════════════════ -->
<div id="toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 flex items-center gap-3 px-5 py-3 rounded-2xl shadow-xl text-xs font-bold text-white min-w-[240px]">
    <i class="fa-solid fa-circle-check text-base" id="toast-icon"></i>
    <span id="toast-msg"></span>
</div>


<!-- ══ JAVASCRIPT ════════════════════════════════════════════════════════════ -->
<script>
// ── Panel switching ──────────────────────────────────────────────────────────
function bukaPanel(panelId) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.menu-item').forEach(m => {
        m.classList.remove('active', 'text-blue-600');
        m.classList.add('text-slate-600');
    });

    document.getElementById(panelId).classList.add('active');

    const menuMap = { 'panel-profil': 'menu-profil', 'panel-password': 'menu-password' };
    const menuEl  = document.getElementById(menuMap[panelId]);
    if (menuEl) {
        menuEl.classList.add('active', 'text-blue-600');
        menuEl.classList.remove('text-slate-600');
    }
}

// ── Toggle edit/view mode profil ─────────────────────────────────────────────
function toggleEditProfil() {
    const viewMode = document.getElementById('view-mode');
    const editMode = document.getElementById('edit-mode');
    const btnToggle = document.getElementById('btn-toggle-edit');

    const isEditing = !editMode.classList.contains('hidden');
    if (isEditing) {
        batalEdit();
    } else {
        viewMode.classList.add('hidden');
        editMode.classList.remove('hidden');
        btnToggle.innerHTML = '<i class="fa-solid fa-xmark text-[10px]"></i> Batal';
        btnToggle.classList.replace('bg-slate-100', 'bg-red-50');
        btnToggle.classList.replace('text-slate-600', 'text-rose-500');
        btnToggle.classList.replace('hover:bg-blue-600', 'hover:bg-red-100');
        btnToggle.classList.remove('hover:text-white');
    }
}

function batalEdit() {
    document.getElementById('view-mode').classList.remove('hidden');
    document.getElementById('edit-mode').classList.add('hidden');
    const btn = document.getElementById('btn-toggle-edit');
    btn.innerHTML = '<i class="fa-solid fa-pen-to-square text-[10px]"></i> Edit';
    btn.className = 'px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-600 rounded-lg text-xs font-bold transition flex items-center gap-1.5';
    bersihkanError(['err-nama', 'err-email', 'err-nohp']);
}

// ── Toggle show/hide password ─────────────────────────────────────────────────
function togglePw(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// ── Password strength ─────────────────────────────────────────────────────────
function cekKekuatanPassword(val) {
    let score = 0;
    if (val.length >= 8)                        score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score++;

    const bars   = ['bar1','bar2','bar3'];
    const colors = ['#f43f5e','#f59e0b','#10b981'];
    const labels = ['','Lemah','Sedang','Kuat'];

    bars.forEach((id, i) => {
        const bar = document.getElementById(id);
        bar.style.width  = i < score ? '100%' : '0%';
        bar.style.background = colors[score - 1] || '#f43f5e';
    });
    document.getElementById('strength-label').textContent = val.length > 0 ? labels[score] : '';
}

// ── Bersihkan error messages ──────────────────────────────────────────────────
function bersihkanError(ids) {
    ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) { el.classList.add('hidden'); el.textContent = ''; }
    });
}
function tampilError(id, pesan) {
    const el = document.getElementById(id);
    if (el) { el.textContent = pesan; el.classList.remove('hidden'); }
    // Tandai input error
    const inputMap = { 'err-nama': 'input-nama', 'err-email': 'input-email', 'err-nohp': 'input-nohp',
                       'err-pw-lama': 'pw-lama', 'err-pw-baru': 'pw-baru', 'err-pw-konfirmasi': 'pw-konfirmasi' };
    const inputEl = document.getElementById(inputMap[id]);
    if (inputEl) inputEl.classList.add('error');
}

// ── Toast ─────────────────────────────────────────────────────────────────────
let toastTimer;
function tampilToast(pesan, sukses = true) {
    const toast = document.getElementById('toast');
    const msg   = document.getElementById('toast-msg');
    const icon  = document.getElementById('toast-icon');

    msg.textContent = pesan;
    toast.style.background = sukses ? '#10b981' : '#f43f5e';
    icon.className = sukses ? 'fa-solid fa-circle-check text-base' : 'fa-solid fa-circle-xmark text-base';

    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 3000);
}

// ── Simpan profil (AJAX) ──────────────────────────────────────────────────────
async function simpanProfil() {
    bersihkanError(['err-nama', 'err-email', 'err-nohp']);
    document.querySelectorAll('#edit-mode .input-field').forEach(el => el.classList.remove('error'));

    const nama  = document.getElementById('input-nama').value.trim();
    const email = document.getElementById('input-email').value.trim();
    const no_hp = document.getElementById('input-nohp').value.trim();

    // Validasi client-side
    let valid = true;
    if (!nama)  { tampilError('err-nama', 'Nama tidak boleh kosong'); valid = false; }
    if (!email) { tampilError('err-email', 'Email tidak boleh kosong'); valid = false; }
    if (!no_hp) { tampilError('err-nohp', 'Nomor HP tidak boleh kosong'); valid = false; }
    if (!valid) return;

    const btn = document.getElementById('btn-simpan-profil');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

    try {
        const fd = new FormData();
        fd.append('nama', nama);
        fd.append('email', email);
        fd.append('no_hp', no_hp);

        const res  = await fetch('index.php?page=update_profile', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            // Update tampilan view mode
            document.getElementById('view-nama').textContent  = nama;
            document.getElementById('view-email').textContent = email;
            document.getElementById('view-nohp').textContent  = no_hp || '—';
            // Update sidebar & header
            document.getElementById('sidebar-nama').textContent = nama;
            document.getElementById('header-avatar').textContent = nama.charAt(0).toUpperCase();
            const av = document.getElementById('sidebar-avatar');
            av.textContent = nama.substring(0, 2).toUpperCase();

            batalEdit();
            tampilToast(data.message, true);
        } else {
            if (data.message.toLowerCase().includes('email')) {
                tampilError('err-email', data.message);
            } else {
                tampilToast(data.message, false);
            }
        }
    } catch (e) {
        tampilToast('Terjadi kesalahan koneksi', false);
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan';
    }
}

// ── Simpan password (AJAX) ────────────────────────────────────────────────────
async function simpanPassword() {
    bersihkanError(['err-pw-lama', 'err-pw-baru', 'err-pw-konfirmasi']);
    document.querySelectorAll('#panel-password .input-field').forEach(el => el.classList.remove('error'));

    const lama       = document.getElementById('pw-lama').value;
    const baru       = document.getElementById('pw-baru').value;
    const konfirmasi = document.getElementById('pw-konfirmasi').value;

    // Validasi client-side
    let valid = true;
    if (!lama) { tampilError('err-pw-lama', 'Password lama wajib diisi'); valid = false; }
    if (!baru) { tampilError('err-pw-baru', 'Password baru wajib diisi'); valid = false; }
    else if (baru.length < 8) { tampilError('err-pw-baru', 'Minimal 8 karakter'); valid = false; }
    if (baru && konfirmasi && baru !== konfirmasi) {
        tampilError('err-pw-konfirmasi', 'Konfirmasi password tidak cocok'); valid = false;
    }
    if (!valid) return;

    const btn = document.getElementById('btn-simpan-pw');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';

    try {
        const fd = new FormData();
        fd.append('password_lama', lama);
        fd.append('password_baru', baru);
        fd.append('password_konfirmasi', konfirmasi);

        const res  = await fetch('index.php?page=update_password', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
            // Reset form
            ['pw-lama','pw-baru','pw-konfirmasi'].forEach(id => document.getElementById(id).value = '');
            cekKekuatanPassword('');
            tampilToast(data.message, true);
        } else {
            if (data.message.toLowerCase().includes('lama')) {
                tampilError('err-pw-lama', data.message);
            } else if (data.message.toLowerCase().includes('cocok')) {
                tampilError('err-pw-konfirmasi', data.message);
            } else {
                tampilToast(data.message, false);
            }
        }
    } catch (e) {
        tampilToast('Terjadi kesalahan koneksi', false);
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-shield-halved"></i> Ubah Password';
    }
}

// ── Logout modal ──────────────────────────────────────────────────────────────
function konfirmasiLogout() {
    document.getElementById('logout-overlay').classList.remove('hidden');
}
function tutupLogout() {
    document.getElementById('logout-overlay').classList.add('hidden');
}
document.getElementById('logout-overlay').addEventListener('click', function(e) {
    if (e.target === this) tutupLogout();
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') tutupLogout();
});

<?php if ($flash): ?>
// Flash message dari redirect
window.addEventListener('load', () => {
    tampilToast(<?= json_encode($flash['message']) ?>, <?= $flash['success'] ? 'true' : 'false' ?>);
});
<?php endif; ?>
</script>
</body>
</html>