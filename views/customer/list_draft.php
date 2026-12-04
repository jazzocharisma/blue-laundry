<?php
/**
 * views/customer/list_draft.php
 * Variabel dari CustomerController::listDraft():
 *   $drafts - array draft milik customer (dari Order::getDraftOrders())
 */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Draft Pesanan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family:'Plus Jakarta Sans',sans-serif; background:#f1f5f9; margin:0; padding:0; }
        .page-container { width:1440px; margin:0 auto; min-height:100vh; background:#fff; box-shadow:0 0 50px rgba(0,0,0,0.05); position:relative; overflow-x:hidden; }
        #toast { position:fixed; bottom:24px; left:50%; transform:translateX(-50%) translateY(80px); background:#1e293b; color:#fff; padding:12px 20px; border-radius:12px; font-size:13px; font-weight:600; z-index:9999; opacity:0; transition:all .3s ease; display:flex; align-items:center; gap:8px; pointer-events:none; }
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
            <a href="index.php?page=new_order" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">New Order</a>
            <a href="index.php?page=history" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">History</a>
            <a href="index.php?page=profile" class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">My Profile</a>
        </nav>
        <a href="index.php?page=list_draft" class="px-4 py-2 border border-blue-600 bg-blue-600 text-white font-bold text-xs rounded-lg transition">
            <i class="fa-regular fa-floppy-disk mr-1"></i> Draft (<?= count($drafts) ?>)
        </a>
    </header>

    <main class="flex-1 bg-slate-50 p-8">
        <div class="mb-6">
            <h2 class="text-base font-extrabold text-slate-800">Draft Pesanan Saya</h2>
            <p class="text-xs text-slate-400 font-medium mt-0.5">Pesanan yang belum dikonfirmasi, bisa dilanjutkan atau dihapus kapan saja</p>
        </div>

        <?php if (empty($drafts)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-12 text-center">
            <i class="fa-regular fa-folder-open text-3xl text-slate-300 block mb-3"></i>
            <p class="text-sm font-bold text-slate-500">Belum ada draft pesanan</p>
            <p class="text-xs text-slate-400 mt-1 mb-4">Draft akan muncul di sini saat Anda menyimpan pesanan yang belum selesai</p>
            <a href="index.php?page=new_order" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl transition">
                <i class="fa-solid fa-plus"></i> Buat Pesanan Baru
            </a>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-2 gap-4">
            <?php foreach ($drafts as $draft):
                $layananList = $draft['nama_layanan_list'] ?: 'Belum ada layanan dipilih';
                $tanggal     = date('d M Y, H:i', strtotime($draft['created_at']));
            ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3" data-draft-id="<?= $draft['id'] ?>">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="px-2 py-0.5 bg-amber-50 text-amber-600 text-[9px] font-bold rounded-full uppercase tracking-wider">Draft</span>
                        <p class="text-xs font-bold text-slate-800 mt-2"><?= htmlspecialchars($layananList) ?></p>
                        <p class="text-[10px] text-slate-400 mt-1">Dibuat <?= $tanggal ?></p>
                    </div>
                    <p class="text-base font-black text-blue-600">Rp <?= number_format($draft['total_tagihan'], 0, ',', '.') ?></p>
                </div>
                <?php if ($draft['catatan']): ?>
                <p class="text-[11px] text-slate-500 bg-slate-50 rounded-lg p-2.5 italic">"<?= htmlspecialchars($draft['catatan']) ?>"</p>
                <?php endif; ?>
                <div class="flex gap-2 pt-2">
                    <button onclick="lanjutkanDraft(<?= $draft['id'] ?>)"
                        class="flex-1 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl transition">
                        <i class="fa-solid fa-arrow-right mr-1"></i> Lanjutkan Pesanan
                    </button>
                    <button onclick="hapusDraft(<?= $draft['id'] ?>)"
                        class="px-4 py-2 bg-rose-50 hover:bg-rose-500 hover:text-white text-rose-500 font-bold text-xs rounded-xl transition">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

<script>
function showToast(msg, type='success') {
    const t = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    t.className = 'show ' + type;
    setTimeout(() => t.className = '', 3000);
}

async function lanjutkanDraft(orderId) {
    if (!confirm('Lanjutkan draft ini sebagai pesanan resmi?')) return;
    const form = new FormData();
    form.append('order_id', orderId);
    const res = await fetch('index.php?page=continue_draft', { method:'POST', body:form });
    const data = await res.json();
    if (data.success) {
        sessionStorage.setItem('flash', JSON.stringify({msg:data.message, type:'success'}));
        window.location.href = 'index.php?page=dashboard_customer';
    } else {
        showToast(data.message, 'error');
    }
}

async function hapusDraft(orderId) {
    if (!confirm('Hapus draft ini? Aksi tidak bisa dibatalkan.')) return;
    const form = new FormData();
    form.append('order_id', orderId);
    const res = await fetch('index.php?page=delete_draft', { method:'POST', body:form });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        document.querySelector(`[data-draft-id="${orderId}"]`).remove();
    } else {
        showToast(data.message, 'error');
    }
}

<?php if ($flash): ?>
showToast(<?= json_encode($flash['msg']) ?>, <?= json_encode($flash['type']) ?>);
<?php endif; ?>
</script>

</body>
</html>