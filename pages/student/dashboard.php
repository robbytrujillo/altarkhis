<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

// Jika belum login atau bukan role siswa, redirect ke halaman login
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'siswa') {
    header('Location: ../auth/login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$pdo = AltarkhisDB::getInstance();

$stmt = $pdo->prepare("
    SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn 
    FROM siswa s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN kelas c ON s.kelas_id = c.id 
    WHERE s.user_id = ?
");
$stmt->execute([$user_id]);
$student = $stmt->fetch();

if (!$student) {
    // Jika user siswa tapi belum ada data santri terkait
    session_destroy();
    header('Location: ../auth/login.php?error=not_found');
    exit;
}

$timestamp = time();
$qr_string = json_encode([
    'nisn' => $student['nisn'],
    'nama' => $student['nama_lengkap'],
    'kelas' => $student['nama_kelas'] ?? 'Belum ada kelas',
    'timestamp' => $timestamp
]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Santri - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <link rel="icon" type="image/png" href="https://abuhalim.wordpress.com/wp-content/uploads/2014/05/logo-sma-ihbs.png">
    <link rel="manifest" href="../../manifest.json">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
        body { font-family: 'Poppins', sans-serif; background-color: #f5f3ee; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="min-h-screen py-0 md:py-8 flex justify-center text-slate-800">
    <div class="w-full max-w-md bg-white md:rounded-[32px] md:shadow-2xl md:border border-slate-200/60 h-screen md:h-[88vh] flex flex-col relative overflow-hidden">
        <header class="shrink-0 z-30 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-white shadow-sm bg-white flex items-center justify-center">
                    <img src="https://abuhalim.wordpress.com/wp-content/uploads/2014/05/logo-sma-ihbs.png" alt="Logo IHBS" class="w-full h-full object-cover">
                </div>
                <div>
                    <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Altarkhis IHBS</span>
                    <h1 class="text-base font-bold text-slate-900">Portal Santri</h1>
                </div>
            </div>
            <a href="../auth/login.php" class="w-10 h-10 rounded-[30px] bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </header>

        <main class="p-5 space-y-4 flex-1 overflow-y-auto custom-scrollbar pb-8">
            <div class="p-5 bg-white rounded-[28px] border border-slate-200/60 shadow-sm relative">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-[24px] bg-gradient-to-tr from-slate-900 to-zinc-800 text-white flex items-center justify-center shadow-md">
                        <i data-lucide="graduation-cap" class="w-7 h-7"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($student['nama_lengkap']); ?></h2>
                        <p class="text-xs text-slate-500">NISN: <?php echo htmlspecialchars($student['nisn']); ?></p>
                        <div class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 rounded-[30px] text-[11px] font-semibold border border-emerald-100">
                            <i data-lucide="award" class="w-3.5 h-3.5"></i> Kelas: <?php echo htmlspecialchars($student['nama_kelas'] ?? 'Belum ada kelas'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 bg-white rounded-[28px] border border-slate-200/60 shadow-sm text-center">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-4 py-1.5 rounded-[30px] inline-flex items-center gap-1.5">
                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i> Tiket QR Perpulangan
                </span>
                <p class="text-xs text-slate-500 mt-2">Tunjukkan QR Code ini ke Petugas Piket / Satpam.</p>
                <div class="my-4 flex justify-center">
                    <div id="qrcode" class="p-4 bg-white rounded-[24px] shadow-sm border border-slate-200 inline-block"></div>
                </div>
                <div class="text-[11px] text-slate-400">Data disinkronkan dari database Raportku</div>
            </div>

            <div class="p-5 bg-white rounded-[28px] border border-slate-200/60 shadow-sm space-y-2.5">
                <h3 class="font-bold text-slate-900 text-xs uppercase tracking-wider flex items-center gap-1.5">
                    <i data-lucide="calendar" class="w-4 h-4 text-slate-700"></i> Ketentuan Jadwal
                </h3>
                <div class="space-y-2 text-xs text-slate-600">
                    <div class="p-3 bg-amber-50/80 border border-amber-100 rounded-[20px]">
                        <strong class="text-amber-900 block mb-0.5">Penjengukan Bulanan:</strong>
                        Keluar <strong>Sabtu</strong>, kembali <strong>Minggu</strong> sore.
                    </div>
                </div>
            </div>
        </main>

        <nav class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-200/60 py-3 px-6 flex justify-around items-center z-40 rounded-t-[30px] shadow-lg">
            <a href="dashboard.php" class="flex flex-col items-center text-slate-900 text-xs font-bold gap-0.5">
                <i data-lucide="home" class="w-5 h-5"></i> Beranda
            </a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="log-out" class="w-5 h-5"></i> Keluar
            </a>
        </nav>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();
        new QRCode(document.getElementById("qrcode"), {
            text: <?php echo json_encode($qr_string); ?>,
            width: 160,
            height: 160,
            colorDark: "#0f172a",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    </script>
</body>
</html>
