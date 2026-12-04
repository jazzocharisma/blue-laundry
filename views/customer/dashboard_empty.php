<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; margin: 0; padding: 0; }
        .page-container { width: 1440px; margin: 0 auto; min-height: 100vh; background-color: #ffffff; box-shadow: 0 0 50px rgba(0,0,0,0.05); position: relative; overflow-x: hidden; }
    </style>
</head>
<body class="bg-slate-900 py-4">
    <div class="page-container flex flex-col justify-between">

        <header class="bg-white border-b border-slate-100 px-8 py-4 flex justify-between items-center z-10">
            <div class="flex items-center gap-6 cursor-pointer" onclick="window.location.href='index.php?page=dashboard_customer'">
                <div class="w-9 h-9 bg-blue-600 text-white rounded-xl flex items-center justify-center font-black text-base shadow-md shadow-blue-500/20">B</div>
                <span class="font-black text-sm tracking-tight text-slate-800">Blue Laundry</span>
            </div>
            <nav class="flex gap-1">
                <a href="index.php?page=dashboard_customer" class="px-3.5 py-2 text-xs transition bg-blue-600 text-white font-bold rounded-lg">Track Order</a>
                <a href="index.php?page=new_order"          class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">New Order</a>
                <a href="index.php?page=history"            class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">History</a>
                <a href="index.php?page=profile"            class="px-3.5 py-2 text-xs transition text-slate-600 hover:text-slate-800 font-medium">My Profile</a>
            </nav>
            <div class="flex items-center gap-3">
                <button class="w-9 h-9 bg-slate-50 hover:bg-slate-100 rounded-full flex items-center justify-center text-slate-500 relative transition">
                    <i class="fa-regular fa-bell"></i>
                    <span class="absolute top-2.5 right-2.5 w-2 h-2 bg-rose-500 rounded-full"></span>
                </button>
                <div class="w-8 h-8 bg-blue-50 text-blue-600 border border-blue-100 font-black text-xs rounded-full flex items-center justify-center">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?>
                </div>
            </div>
        </header>

        <main class="flex-1 bg-slate-50/60 flex items-center justify-center p-12">
            <div class="w-[400px] bg-white rounded-2xl border border-slate-100 p-8 text-center shadow-xl space-y-4">
                <div class="w-14 h-14 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center text-xl mx-auto shadow-sm">
                    <i class="fa-regular fa-folder-open"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-800">Belum Ada Pesanan Aktif</h3>
                    <p class="text-xs text-slate-400 font-medium mt-1 leading-relaxed">
                        Mulai buat pesanan pertama Anda atau ajukan penjadwalan kurir pickup baju kotor sekarang.
                    </p>
                </div>
                <a href="index.php?page=new_order"
                   class="inline-block px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-md transition">
                    Buat Pesanan Pertama
                </a>
            </div>
        </main>

    </div>
</body>
</html>