<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blue Laundry - Create Account</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f1f5f9; margin: 0; padding: 0; }
        .page-container {
            width: 1440px; margin: 0 auto; min-height: 100vh;
            background-color: #ffffff; box-shadow: 0 0 50px rgba(0,0,0,0.05);
            position: relative; overflow-x: hidden;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
    </style>
</head>
<body class="bg-slate-900 py-4">
<div class="page-container flex flex-col justify-between">
<div class="flex-1 flex items-center justify-center relative bg-slate-50/50 py-12">

    <!-- Dekorasi kiri -->
    <div class="absolute left-12 top-1/3 flex flex-col gap-8 hidden xl:flex z-0">
        <div class="flex items-start gap-4 w-52 bg-slate-50/80 backdrop-blur p-4 rounded-xl border border-slate-100 shadow-sm">
            <div class="bg-blue-50 p-3 rounded-lg text-blue-600"><i class="fa-solid fa-shirt text-lg"></i></div>
            <div>
                <p class="text-xs font-bold text-slate-700 mb-0.5">Quality Care</p>
                <p class="text-[11px] text-slate-500 leading-tight">Care for every single garment.</p>
            </div>
        </div>
        <div class="flex items-start gap-4 w-52 bg-slate-50/80 backdrop-blur p-4 rounded-xl border border-slate-100 shadow-sm">
            <div class="bg-blue-50 p-3 rounded-lg text-blue-600"><i class="fa-solid fa-clock-rotate-left text-lg"></i></div>
            <div>
                <p class="text-xs font-bold text-slate-700 mb-0.5">Real-time Track</p>
                <p class="text-[11px] text-slate-500 leading-tight">Live order lifecyle tracking.</p>
            </div>
        </div>
    </div>

    <!-- Dekorasi kanan -->
    <div class="absolute right-12 bottom-12 bg-white p-3.5 rounded-xl shadow-xl w-60 rotate-3 border border-slate-100 hidden xl:block z-0">
        <div class="h-44 bg-blue-50 w-full mb-3 rounded-lg border border-blue-100/50 overflow-hidden relative flex flex-col justify-end p-2">
            <div class="w-full flex flex-col gap-1.5 items-center">
                <div class="w-11/12 h-4 bg-white/90 border border-slate-200 rounded shadow-sm"></div>
                <div class="w-11/12 h-4 bg-slate-100/90 border border-slate-200 rounded shadow-sm"></div>
                <div class="w-11/12 h-5 bg-blue-500 text-[10px] text-white flex items-center justify-center font-bold rounded shadow-sm">BLUE LAUNDRY</div>
            </div>
        </div>
        <p class="text-xs font-bold text-slate-800 tracking-wide">SYSTEM READY</p>
        <p class="text-[11px] text-slate-400 font-medium">Efficiency in every single fold</p>
    </div>

    <!-- Card utama -->
    <div class="w-[440px] bg-white rounded-2xl shadow-xl border border-slate-100 p-8 z-10">

        <?php if (isset($success)): ?>
        <!-- ✅ STATE SUKSES: Form disembunyikan, tampilkan konfirmasi + tombol login -->
        <div class="flex flex-col items-center text-center space-y-5">
            <div class="w-16 h-16 bg-emerald-50 rounded-2xl flex items-center justify-center text-emerald-500 text-3xl shadow-sm">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div>
                <h1 class="text-lg font-extrabold text-slate-800 tracking-tight">Akun Berhasil Dibuat!</h1>
                <p class="text-xs text-slate-400 font-medium mt-1">
                    <?= htmlspecialchars($success) ?>
                </p>
            </div>
            <a href="index.php?page=login&role=customer"
               class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-xs transition duration-200 flex items-center justify-center gap-2 shadow-lg shadow-blue-600/10">
                Sign In Sekarang <i class="fa-solid fa-arrow-right"></i>
            </a>
            <p class="text-xs text-slate-400">
                Sudah punya akun lain?
                <a href="index.php?page=login&role=customer" class="text-blue-600 font-bold hover:underline">Kembali ke Login</a>
            </p>
        </div>

        <?php else: ?>
        <!-- STATE NORMAL / ERROR: Tampilkan form register -->
        <div class="flex flex-col items-center mb-6">
            <div class="w-14 h-14 bg-blue-600 text-white rounded-2xl flex items-center justify-center shadow-lg shadow-blue-500/20 mb-3">
                <i class="fa-solid fa-soap text-2xl"></i>
            </div>
            <h1 class="text-xl font-extrabold text-slate-800 tracking-tight">Create Customer Account</h1>
            <p class="text-xs text-slate-400 font-medium mt-1">Register to start tracking your laundry orders</p>
        </div>

        <?php if (isset($error)): ?>
        <div class="bg-rose-50 border border-rose-100 rounded-xl p-3.5 flex items-start gap-3 mb-4 text-rose-600 text-xs">
            <i class="fa-solid fa-circle-exclamation mt-0.5 text-sm"></i>
            <div><span class="font-bold">Gagal.</span> <?= htmlspecialchars($error) ?></div>
        </div>
        <?php endif; ?>

        <form action="index.php?page=register" method="POST" class="space-y-3.5">
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Full Name</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-regular fa-user"></i></span>
                    <input type="text" name="nama" placeholder="Username or fullname" required
                        value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-blue-500 font-medium text-slate-700">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Phone Number</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-solid fa-phone"></i></span>
                    <input type="text" name="no_hp" placeholder="+62812..." required
                        value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>"
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-blue-500 font-medium text-slate-700">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Email Address</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-regular fa-envelope"></i></span>
                    <input type="email" name="email" placeholder="name@email.com" required
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-blue-500 font-medium text-slate-700">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" id="reg-password" placeholder="••••••••" required
                        class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-blue-500 font-medium text-slate-700">
                    <button type="button" onclick="toggleRegPw()"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                        <i id="reg-eye" class="fa-solid fa-eye text-sm"></i>
                    </button>
                </div>
            </div>
            <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-xs transition duration-200 flex items-center justify-center gap-2 mt-4 shadow-lg shadow-blue-600/10">
                Create Account <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

        <div class="mt-4 text-center text-xs text-slate-500">
            Already have an account?
            <a href="index.php?page=login&role=customer" class="text-blue-600 font-bold hover:underline">Sign In</a>
        </div>
        <?php endif; ?>

    </div><!-- end card -->
</div>
</div>

<script>
function toggleRegPw() {
    const input = document.getElementById('reg-password');
    const icon  = document.getElementById('reg-eye');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>