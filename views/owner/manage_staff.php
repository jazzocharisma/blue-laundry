<?php
/**
 * views/owner/manage_staff.php
 * Variabel dari OwnerController::manageStaff():
 *   $staffList     - array semua staff (hasil getAllStaff)
 *   $staffAktif    - int jumlah staff aktif
 *   $staffNonAktif - int jumlah staff nonaktif
 *   $ownerName     - string nama owner dari session
 */

function inisialStaff($nama) {
    $parts = explode(' ', trim($nama));
    if (count($parts) >= 2) return strtoupper(substr($parts[0],0,1).substr($parts[1],0,1));
    return strtoupper(substr($nama, 0, 2));
}

$ownerName = $_SESSION['nama'] ?? 'Owner';
$totalStaff = count($staffList);

$avatarColors = ['#2563eb','#7c3aed','#059669','#d97706','#dc2626','#0891b2','#db2777','#0d9488'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Manage Staff</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #0f172a;
            margin: 0; padding: 20px 0;
        }
        .page-container {
            width: 1440px; margin: 0 auto; min-height: 100vh;
            background: #fff;
            box-shadow: 0 0 80px rgba(0,0,0,0.25);
            border-radius: 16px; overflow-x: hidden;
        }
        ::-webkit-scrollbar { width:6px; height:6px; }
        ::-webkit-scrollbar-track { background:#f1f5f9; }
        ::-webkit-scrollbar-thumb { background:#cbd5e1; border-radius:4px; }

        /* Modal */
        .modal-overlay {
            position:fixed; inset:0; background:rgba(15,23,42,0.55);
            display:flex; align-items:center; justify-content:center;
            z-index:50; opacity:0; pointer-events:none;
            transition: opacity .2s ease;
        }
        .modal-overlay.open { opacity:1; pointer-events:all; }
        .modal-box {
            background:#fff; border-radius:20px; width:480px;
            box-shadow:0 25px 60px rgba(0,0,0,0.2);
            transform: translateY(16px) scale(0.98);
            transition: transform .25s ease;
            overflow: hidden;
        }
        .modal-overlay.open .modal-box { transform: translateY(0) scale(1); }

        /* Input */
        .form-input {
            width:100%; border:1.5px solid #e2e8f0; border-radius:10px;
            padding:9px 12px; font-size:12px; font-family:'Plus Jakarta Sans',sans-serif;
            font-weight:500; color:#1e293b; outline:none; transition:border-color .15s;
        }
        .form-input:focus { border-color:#2563eb; }
        .form-label {
            display:block; font-size:10px; font-weight:700;
            color:#64748b; text-transform:uppercase; letter-spacing:.06em; margin-bottom:5px;
        }

        /* Toast */
        #toast {
            position:fixed; bottom:24px; left:50%;
            transform:translateX(-50%) translateY(80px);
            background:#1e293b; color:#fff;
            padding:12px 20px; border-radius:12px;
            font-size:13px; font-weight:600; z-index:9999;
            opacity:0; transition:all .3s ease;
            display:flex; align-items:center; gap:8px; pointer-events:none;
        }
        #toast.show { opacity:1; transform:translateX(-50%) translateY(0); }
        #toast.success { background:#15803d; }
        #toast.error   { background:#be123c; }

        tbody tr:hover { background:#f8fafc; }
        .stat-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0; }
    </style>
</head>
<body>

<div id="toast"><i class="fa-solid fa-circle-check"></i><span id="toast-msg"></span></div>

<!-- ══════════════════════════════════════════════════════ -->
<!-- MODAL: Tambah Staff                                   -->
<!-- ══════════════════════════════════════════════════════ -->
<div id="modal-tambah" class="modal-overlay" onclick="closeModal('modal-tambah',event)">
    <div class="modal-box">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-800">Tambah Staff Baru</h3>
                <p class="text-[10px] text-slate-400 font-medium mt-0.5">Isi data lengkap untuk membuat akun staff</p>
            </div>
            <button onclick="closeModal('modal-tambah')" class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <div>
                <label class="form-label">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" id="add-nama" class="form-input" placeholder="contoh: Andi Nugroho">
            </div>
            <div>
                <label class="form-label">Email <span class="text-rose-500">*</span></label>
                <input type="email" id="add-email" class="form-input" placeholder="contoh: andi@bluelaundry.com">
            </div>
            <div>
                <label class="form-label">No. HP</label>
                <input type="text" id="add-nohp" class="form-input" placeholder="contoh: 08123456789">
            </div>
            <div>
                <label class="form-label">Password <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <input type="password" id="add-password" class="form-input pr-10" placeholder="Minimal 6 karakter">
                    <button type="button" onclick="togglePw('add-password',this)"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="fa-regular fa-eye text-xs"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
            <button onclick="closeModal('modal-tambah')"
                class="px-4 py-2 text-xs font-bold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                Batal
            </button>
            <button onclick="submitTambahStaff()"
                class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition shadow-sm">
                <i class="fa-solid fa-plus mr-1"></i> Tambah Staff
            </button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════ -->
<!-- MODAL: Edit Staff                                     -->
<!-- ══════════════════════════════════════════════════════ -->
<div id="modal-edit" class="modal-overlay" onclick="closeModal('modal-edit',event)">
    <div class="modal-box">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold text-slate-800">Edit Data Staff</h3>
                <p class="text-[10px] text-slate-400 font-medium mt-0.5">Kosongkan password jika tidak ingin menggantinya</p>
            </div>
            <button onclick="closeModal('modal-edit')" class="w-7 h-7 flex items-center justify-center rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-staff-id">
            <div>
                <label class="form-label">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input type="text" id="edit-nama" class="form-input" placeholder="Nama lengkap staff">
            </div>
            <div>
                <label class="form-label">Email <span class="text-rose-500">*</span></label>
                <input type="email" id="edit-email" class="form-input" placeholder="Email staff">
            </div>
            <div>
                <label class="form-label">No. HP</label>
                <input type="text" id="edit-nohp" class="form-input" placeholder="Nomor HP staff">
            </div>
            <div>
                <label class="form-label">Password Baru <span class="text-slate-400 normal-case font-medium">(opsional)</span></label>
                <div class="relative">
                    <input type="password" id="edit-password" class="form-input pr-10" placeholder="Kosongkan jika tidak diganti">
                    <button type="button" onclick="togglePw('edit-password',this)"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="fa-regular fa-eye text-xs"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
            <button onclick="closeModal('modal-edit')"
                class="px-4 py-2 text-xs font-bold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                Batal
            </button>
            <button onclick="submitEditStaff()"
                class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl transition shadow-sm">
                <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Perubahan
            </button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════ -->
<!-- MODAL: Konfirmasi Hapus                               -->
<!-- ══════════════════════════════════════════════════════ -->
<div id="modal-hapus" class="modal-overlay" onclick="closeModal('modal-hapus',event)">
    <div class="modal-box" style="width:400px">
        <div class="px-6 py-6 text-center">
            <div class="w-12 h-12 bg-rose-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-triangle-exclamation text-rose-500 text-lg"></i>
            </div>
            <h3 class="text-sm font-extrabold text-slate-800 mb-1">Nonaktifkan Staff?</h3>
            <p class="text-xs text-slate-500 font-medium">
                Staff <span id="hapus-nama" class="font-bold text-slate-700"></span> akan dinonaktifkan
                dan tidak bisa login. Aksi ini bisa dibatalkan dengan mengaktifkan kembali.
            </p>
            <input type="hidden" id="hapus-staff-id">
        </div>
        <div class="px-6 pb-5 flex gap-2 justify-center">
            <button onclick="closeModal('modal-hapus')"
                class="px-5 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                Batal
            </button>
            <button onclick="submitHapusStaff()"
                class="px-5 py-2 text-xs font-bold text-white bg-rose-500 hover:bg-rose-600 rounded-xl transition">
                Ya, Nonaktifkan
            </button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════ -->
<!-- PAGE CONTAINER                                        -->
<!-- ══════════════════════════════════════════════════════ -->
<div class="page-container flex flex-col">

    <!-- HEADER -->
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
                   class="px-4 py-4 text-xs font-bold text-blue-600 border-b-2 border-blue-600 transition">Manage Staff</a>
                <a href="index.php?page=reports_management_owner"
                   class="px-4 py-4 text-xs font-medium text-slate-500 hover:text-slate-800 transition">Reports</a>
            </nav>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <p class="text-xs font-bold text-slate-800 leading-none"><?= htmlspecialchars($ownerName) ?></p>
                <p class="text-[10px] text-slate-400 font-medium mt-0.5">Owner · HQ Administrator</p>
            </div>
            <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-black">
                <?= inisialStaff($ownerName) ?>
            </div>
            <a href="index.php?page=logout"
               class="flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
               onclick="return confirm('Yakin ingin keluar?')">
                <i class="fa-solid fa-right-from-bracket text-xs"></i> Keluar
            </a>
        </div>
    </header>

    <main class="flex-1 bg-slate-50/60 p-8 space-y-6">

        <!-- Page Title + CTA -->
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-base font-extrabold text-slate-800">Manajemen Akun Staff Toko</h2>
                <p class="text-xs text-slate-400 font-medium mt-0.5">
                    Tambah, edit, atau nonaktifkan hak akses operasional staf laundry Anda
                </p>
            </div>
            <button onclick="openModal('modal-tambah')"
                class="flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition shadow-md shadow-blue-600/20">
                <i class="fa-solid fa-plus-circle"></i> Tambah Staff Baru
            </button>
        </div>

        <!-- Stat Cards -->
        <div class="grid grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="stat-icon bg-blue-50 text-blue-600">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Total Staff</p>
                    <p class="text-2xl font-black text-slate-800 leading-none mt-1"><?= $totalStaff ?></p>
                </div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="stat-icon bg-emerald-50 text-emerald-600">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Staff Aktif</p>
                    <p class="text-2xl font-black text-emerald-600 leading-none mt-1"><?= $staffAktif ?></p>
                </div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="stat-icon bg-slate-100 text-slate-400">
                    <i class="fa-solid fa-circle-xmark"></i>
                </div>
                <div>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wider">Non-Aktif</p>
                    <p class="text-2xl font-black text-slate-500 leading-none mt-1"><?= $staffNonAktif ?></p>
                </div>
            </div>
        </div>

        <!-- Search + Filter + Table -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

            <!-- Toolbar -->
            <div class="px-6 py-4 border-b border-slate-50 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 flex-1">
                    <!-- Search -->
                    <div class="relative flex-1 max-w-xs">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" id="search-input" placeholder="Cari nama atau email..."
                            class="w-full pl-8 pr-4 py-2 text-xs font-medium border border-slate-200 rounded-xl focus:outline-none focus:border-blue-400 transition"
                            oninput="filterTable()">
                    </div>
                    <!-- Filter Status -->
                    <div class="flex items-center gap-1.5 bg-slate-50 rounded-xl p-1 border border-slate-100">
                        <button onclick="setFilter('semua',this)"
                            class="filter-btn active px-3 py-1.5 text-[10px] font-bold rounded-lg transition">
                            Semua
                        </button>
                        <button onclick="setFilter('aktif',this)"
                            class="filter-btn px-3 py-1.5 text-[10px] font-bold rounded-lg transition text-slate-500">
                            Aktif
                        </button>
                        <button onclick="setFilter('nonaktif',this)"
                            class="filter-btn px-3 py-1.5 text-[10px] font-bold rounded-lg transition text-slate-500">
                            Non-Aktif
                        </button>
                    </div>
                </div>
                <p class="text-[10px] text-slate-400 font-medium" id="row-count">
                    Menampilkan <?= $totalStaff ?> staff
                </p>
            </div>

            <!-- Table -->
            <table class="w-full text-left text-xs font-medium text-slate-600 border-collapse" id="staff-table">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100">
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Staff</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">No. HP</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Bergabung</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-[9px] font-bold text-slate-400 uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50" id="staff-tbody">
                    <?php if (empty($staffList)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-slate-400 text-xs">
                            <i class="fa-regular fa-user text-2xl block mb-2"></i>
                            Belum ada staff terdaftar. Klik "Tambah Staff Baru" untuk memulai.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($staffList as $i => $staff):
                        $isAktif  = (int)$staff['status_aktif'] === 1;
                        $ini      = inisialStaff($staff['nama']);
                        $bgColor  = $avatarColors[$i % count($avatarColors)];
                        $tglGabung = date('d M Y', strtotime($staff['created_at']));
                        $noHp     = $staff['no_hp'] ?: '-';
                    ?>
                    <tr class="hover:bg-slate-50/70 transition staff-row"
                        data-nama="<?= strtolower(htmlspecialchars($staff['nama'])) ?>"
                        data-email="<?= strtolower(htmlspecialchars($staff['email'])) ?>"
                        data-status="<?= $isAktif ? 'aktif' : 'nonaktif' ?>">

                        <!-- Staff -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full text-white flex items-center justify-center text-[10px] font-black flex-shrink-0"
                                     style="background:<?= $bgColor ?>">
                                    <?= $ini ?>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800 leading-none"><?= htmlspecialchars($staff['nama']) ?></p>
                                    <p class="text-[9px] text-slate-400 mt-0.5">Staff Outlet</p>
                                </div>
                            </div>
                        </td>

                        <!-- Email -->
                        <td class="px-6 py-4 text-slate-500"><?= htmlspecialchars($staff['email']) ?></td>

                        <!-- No HP -->
                        <td class="px-6 py-4 text-slate-500"><?= htmlspecialchars($noHp) ?></td>

                        <!-- Bergabung -->
                        <td class="px-6 py-4 text-slate-500"><?= $tglGabung ?></td>

                        <!-- Status -->
                        <td class="px-6 py-4">
                            <?php if ($isAktif): ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-600 text-[9px] font-bold rounded-full uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> Aktif
                            </span>
                            <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-500 text-[9px] font-bold rounded-full uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 bg-slate-400 rounded-full"></span> Non-Aktif
                            </span>
                            <?php endif; ?>
                        </td>

                        <!-- Aksi -->
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <!-- Edit -->
                                <button
                                    onclick="openEdit(<?= $staff['id'] ?>,'<?= htmlspecialchars(addslashes($staff['nama'])) ?>','<?= htmlspecialchars(addslashes($staff['email'])) ?>','<?= htmlspecialchars(addslashes($noHp === '-' ? '' : $noHp)) ?>')"
                                    class="px-3 py-1.5 bg-slate-100 hover:bg-blue-600 hover:text-white text-slate-600 rounded-lg text-[10px] font-bold transition">
                                    <i class="fa-solid fa-pen text-[9px] mr-0.5"></i> Edit
                                </button>
                                <!-- Toggle Status -->
                                <button
                                    onclick="toggleStatus(<?= $staff['id'] ?>,'<?= htmlspecialchars(addslashes($staff['nama'])) ?>',<?= $isAktif ? 1 : 0 ?>)"
                                    class="px-3 py-1.5 rounded-lg text-[10px] font-bold transition
                                        <?= $isAktif
                                            ? 'bg-amber-50 text-amber-600 hover:bg-amber-500 hover:text-white'
                                            : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-500 hover:text-white' ?>">
                                    <?= $isAktif ? '<i class="fa-solid fa-ban text-[9px] mr-0.5"></i> Nonaktifkan' : '<i class="fa-solid fa-circle-check text-[9px] mr-0.5"></i> Aktifkan' ?>
                                </button>
                                <!-- Hapus -->
                                <button
                                    onclick="openHapus(<?= $staff['id'] ?>,'<?= htmlspecialchars(addslashes($staff['nama'])) ?>')"
                                    class="px-3 py-1.5 bg-rose-50 hover:bg-rose-500 hover:text-white text-rose-500 rounded-lg text-[10px] font-bold transition">
                                    <i class="fa-solid fa-trash text-[9px] mr-0.5"></i> Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-100 px-8 py-4 flex items-center justify-between">
        <p class="text-[10px] text-slate-400 font-medium">© <?= date('Y') ?> Blue Laundry · Owner Dashboard</p>
        <a href="index.php?page=dashboard_owner" class="text-[10px] text-blue-600 font-bold hover:underline">
            ← Kembali ke Dashboard
        </a>
    </footer>

</div><!-- end page-container -->

<style>
    .filter-btn.active {
        background: #2563eb;
        color: #fff;
    }
</style>

<script>
// ── Filter & Search (client-side, cepat) ─────────────────────────────────────
let currentFilter = 'semua';

function setFilter(filter, btn) {
    currentFilter = filter;
    document.querySelectorAll('.filter-btn').forEach(b => {
        b.classList.remove('active');
        b.classList.add('text-slate-500');
    });
    btn.classList.add('active');
    btn.classList.remove('text-slate-500');
    filterTable();
}

function filterTable() {
    const search = document.getElementById('search-input').value.toLowerCase();
    const rows   = document.querySelectorAll('.staff-row');
    let visible  = 0;

    rows.forEach(row => {
        const nama   = row.dataset.nama;
        const email  = row.dataset.email;
        const status = row.dataset.status;

        const matchSearch = nama.includes(search) || email.includes(search);
        const matchFilter = currentFilter === 'semua' || status === currentFilter;

        if (matchSearch && matchFilter) {
            row.style.display = '';
            visible++;
        } else {
            row.style.display = 'none';
        }
    });

    document.getElementById('row-count').textContent =
        `Menampilkan ${visible} staff`;
}

// ── Modal Helpers ─────────────────────────────────────────────────────────────
function openModal(id) {
    document.getElementById(id).classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal(id, event) {
    if (event && event.target !== document.getElementById(id)) return;
    document.getElementById(id).classList.remove('open');
    document.body.style.overflow = '';
}

function openEdit(id, nama, email, nohp) {
    document.getElementById('edit-staff-id').value  = id;
    document.getElementById('edit-nama').value      = nama;
    document.getElementById('edit-email').value     = email;
    document.getElementById('edit-nohp').value      = nohp;
    document.getElementById('edit-password').value  = '';
    openModal('modal-edit');
}

function openHapus(id, nama) {
    document.getElementById('hapus-staff-id').value  = id;
    document.getElementById('hapus-nama').textContent = nama;
    openModal('modal-hapus');
}

// ── Toggle password visibility ────────────────────────────────────────────────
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

// ── Toast ─────────────────────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    t.className = 'show ' + type;
    setTimeout(() => t.className = '', 3000);
}

// ── AJAX Helper ───────────────────────────────────────────────────────────────
async function ownerApi(body) {
    const form = new FormData();
    for (const [k, v] of Object.entries(body)) form.append(k, v);
    const res  = await fetch('index.php?page=owner_api', { method:'POST', body:form });
    return res.json();
}

// ── Submit: Tambah Staff ──────────────────────────────────────────────────────
async function submitTambahStaff() {
    const nama     = document.getElementById('add-nama').value.trim();
    const email    = document.getElementById('add-email').value.trim();
    const nohp     = document.getElementById('add-nohp').value.trim();
    const password = document.getElementById('add-password').value;

    if (!nama || !email || !password) {
        showToast('Nama, email, dan password wajib diisi', 'error'); return;
    }
    if (password.length < 6) {
        showToast('Password minimal 6 karakter', 'error'); return;
    }

    const data = await ownerApi({ action:'add_staff', nama, email, no_hp:nohp, password });

    if (data.success) {
        showToast(data.message, 'success');
        closeModal('modal-tambah');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(data.message, 'error');
    }
}

// ── Submit: Edit Staff ────────────────────────────────────────────────────────
async function submitEditStaff() {
    const staffId  = document.getElementById('edit-staff-id').value;
    const nama     = document.getElementById('edit-nama').value.trim();
    const email    = document.getElementById('edit-email').value.trim();
    const nohp     = document.getElementById('edit-nohp').value.trim();
    const password = document.getElementById('edit-password').value;

    if (!nama || !email) {
        showToast('Nama dan email wajib diisi', 'error'); return;
    }

    const payload = { action:'edit_staff', staff_id:staffId, nama, email, no_hp:nohp };
    if (password) payload.password = password;

    const data = await ownerApi(payload);

    if (data.success) {
        showToast(data.message, 'success');
        closeModal('modal-edit');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(data.message, 'error');
    }
}

// ── Submit: Hapus (soft delete) ───────────────────────────────────────────────
async function submitHapusStaff() {
    const staffId = document.getElementById('hapus-staff-id').value;
    const data    = await ownerApi({ action:'delete_staff', staff_id:staffId });

    if (data.success) {
        showToast(data.message, 'success');
        closeModal('modal-hapus');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(data.message, 'error');
        closeModal('modal-hapus');
    }
}

// ── Toggle Status (aktif ↔ nonaktif) ─────────────────────────────────────────
async function toggleStatus(staffId, nama, currentStatus) {
    const aksi   = currentStatus ? 'menonaktifkan' : 'mengaktifkan';
    if (!confirm(`Yakin ingin ${aksi} staff ${nama}?`)) return;

    const data = await ownerApi({ action:'toggle_staff_status', staff_id:staffId });

    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => location.reload(), 1000);
    } else {
        showToast(data.message, 'error');
    }
}

// Cek flash message dari halaman lain
const flash = sessionStorage.getItem('flash');
if (flash) {
    const f = JSON.parse(flash);
    showToast(f.msg, f.type);
    sessionStorage.removeItem('flash');
}
</script>

</body>
</html>