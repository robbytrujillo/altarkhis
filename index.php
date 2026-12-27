<?php
session_start();
$page_title = 'Portal Santri - Altarkhis';
$target = isset($_SESSION['user_id']) ? 'pages/student/dashboard.php' : 'pages/auth/login.php';
require_once __DIR__ . '/includes/header.php';
?>
<div class="max-w-md mx-auto w-full px-4 py-6 flex-1 flex flex-col gap-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-white shadow-sm">
                <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80" alt="Avatar" class="w-full h-full object-cover">
            </div>
            <div>
                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Altarkhis IHBS</span>
                <h1 class="text-base font-bold text-slate-900">Portal Santri</h1>
            </div>
        </div>
        <a href="<?= $target ?>" class="w-10 h-10 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-700 hover:bg-slate-50 transition" title="Masuk">
            <i data-lucide="bell" class="w-5 h-5"></i>
        </a>
    </div>

    <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-zinc-950 text-white rounded-[32px] p-6 shadow-xl relative overflow-hidden">
        <div class="flex justify-between items-start mb-6">
            <div>
                <span class="text-xs text-slate-400 font-medium">Status Perizinan</span>
                <h2 class="text-xl font-bold mt-1">Perpulangan Bulanan</h2>
            </div>
            <span class="px-3 py-1 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 rounded-[30px] text-xs font-semibold flex items-center gap-1.5">
                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Disetujui
            </span>
        </div>
        <div class="flex items-center justify-between pt-4 border-t border-slate-700/60 text-sm">
            <div><span class="text-xs text-slate-400 block">Periode</span><span class="font-semibold text-slate-200">Oktober 2026</span></div>
            <div class="text-right"><span class="text-xs text-slate-400 block">Tiket QR</span><span class="font-mono font-bold text-emerald-400">#QR_88291</span></div>
        </div>
    </div>

    <div class="grid grid-cols-4 gap-3 text-center">
        <a href="<?= $target ?>" class="flex flex-col items-center gap-2 group">
            <div class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="file-text" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Ajukan</span>
        </a>
        <a href="<?= $target ?>" class="flex flex-col items-center gap-2 group">
            <div class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="qr-code" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Tiket QR</span>
        </a>
        <a href="pages/officer/history.php" class="flex flex-col items-center gap-2 group">
            <div class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="history" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Riwayat</span>
        </a>
        <a href="pages/auth/login.php" class="flex flex-col items-center gap-2 group">
            <div class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="user" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Profil</span>
        </a>
    </div>

    <div class="bg-white rounded-[28px] p-5 shadow-sm border border-slate-200/60">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-sm">Riwayat Aktivitas</h3>
            <a href="pages/officer/history.php" class="text-xs font-semibold text-emerald-600 hover:underline">Terbaru</a>
        </div>
        <div class="space-y-3">
            <div class="flex items-center justify-between p-3 rounded-[20px] bg-slate-50 border border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-800">Keluar Gerbang</h4>
                        <span class="text-[10px] text-slate-500">24 Okt 2026, 08:30 WIB</span>
                    </div>
                </div>
                <span class="text-xs font-bold text-emerald-600">Sukses</span>
            </div>
        </div>
    </div>

    <a href="<?= $target ?>" class="w-full py-4 px-6 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-[30px] shadow-lg flex items-center justify-center gap-2 transition">
        <i data-lucide="plus-circle" class="w-5 h-5"></i> Ajukan Perizinan Baru
    </a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
