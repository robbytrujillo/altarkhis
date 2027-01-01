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

$words = explode(' ', trim($student['nama_lengkap']));
$initials = count($words) >= 2 ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1)) : (count($words) === 1 ? strtoupper(substr($words[0], 0, 2)) : 'ST');
$barcode = 'SK' . strtoupper(substr(md5(($student['nisn'] ?? '') . $student['id']), 0, 10));
$sekolah_q = $pdo->query("SELECT * FROM sekolah_info LIMIT 1");
$sekolah_info_dash = $sekolah_q ? $sekolah_q->fetch(PDO::FETCH_ASSOC) : null;
$nama_sekolah_dash = $sekolah_info_dash['nama_sekolah'] ?? 'SMP CENDEKIA NUSANTARA';
$ta_q = $pdo->query("SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1");
$ta_aktif_dash = $ta_q ? $ta_q->fetch(PDO::FETCH_ASSOC) : null;
$ta_nama_dash  = $ta_aktif_dash['nama'] ?? '2026/2027';
$qr_data_card  = json_encode(['nisn' => $student['nisn'] ?? '', 'nama' => $student['nama_lengkap'], 'kelas' => $student['nama_kelas'] ?? 'Belum ada kelas']);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link rel="icon" type="image/png"
        href="https://abuhalim.wordpress.com/wp-content/uploads/2014/05/logo-sma-ihbs.png">
    <link rel="manifest" href="../../manifest.json">
    <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f5f3ee;
    }

    .custom-scrollbar::-webkit-scrollbar {
        width: 4px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #e2e8f0;
        border-radius: 10px;
    }

    @media print {
        body * {
            visibility: hidden !important;
        }

        #modalCardPrint,
        #modalCardPrint * {
            visibility: visible !important;
        }

        #modalCardPrint {
            position: fixed;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            box-shadow: none !important;
        }

        .fixed {
            position: static !important;
            background: none !important;
            backdrop-filter: none !important;
        }
    }
    </style>
</head>

<body class="min-h-screen py-0 md:py-8 flex justify-center text-slate-800">
    <div
        class="w-full max-w-md bg-white md:rounded-[32px] md:shadow-2xl md:border border-slate-200/60 h-screen md:h-[88vh] flex flex-col relative overflow-hidden">
        <header
            class="shrink-0 z-30 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 py-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-full overflow-hidden border-2 border-white shadow-sm bg-white flex items-center justify-center">
                    <img src="https://abuhalim.wordpress.com/wp-content/uploads/2014/05/logo-sma-ihbs.png"
                        alt="Logo IHBS" class="w-full h-full object-cover">
                </div>
                <div>
                    <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Altarkhis IHBS</span>
                    <h1 class="text-base font-bold text-slate-900">Portal Ortu / Santri</h1>
                </div>
            </div>
            <a href="../auth/login.php"
                class="w-10 h-10 rounded-[30px] bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition">
                <i data-lucide="log-out" class="w-5 h-5"></i>
            </a>
        </header>

        <main class="p-5 space-y-4 flex-1 overflow-y-auto custom-scrollbar pb-8">
            <div class="p-5 bg-white rounded-[28px] border border-slate-200/60 shadow-sm relative">
                <div class="flex items-center gap-4">
                    <div
                        class="w-14 h-14 rounded-[24px] bg-gradient-to-tr from-slate-900 to-zinc-800 text-white flex items-center justify-center shadow-md">
                        <i data-lucide="graduation-cap" class="w-7 h-7"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            <?php echo htmlspecialchars($student['nama_lengkap']); ?></h2>
                        <p class="text-xs text-slate-500">NISN: <?php echo htmlspecialchars($student['nisn']); ?></p>
                        <div
                            class="mt-1.5 inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 rounded-[30px] text-[11px] font-semibold border border-emerald-100">
                            <i data-lucide="award" class="w-3.5 h-3.5"></i> Kelas:
                            <?php echo htmlspecialchars($student['nama_kelas'] ?? 'Belum ada kelas'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 bg-white rounded-[28px] border border-slate-200/60 shadow-sm text-center">
                <span
                    class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-4 py-1.5 rounded-[30px] inline-flex items-center gap-1.5">
                    <i data-lucide="qr-code" class="w-3.5 h-3.5"></i> Tiket QR Perpulangan
                </span>
                <p class="text-xs text-slate-500 mt-2">Tunjukkan QR Code ini ke Petugas Piket / Satpam.</p>
                <div class="my-4 flex justify-center">
                    <div id="qrcode" class="p-4 bg-white rounded-[24px] shadow-sm border border-slate-200 inline-block">
                    </div>
                </div>
                <div class="text-[11px] text-slate-400">Data disinkronkan dari database Raportku</div>
            </div>

            <div
                class="p-4 bg-white rounded-[28px] border border-slate-200/60 shadow-sm flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div
                        class="w-12 h-12 rounded-[20px] bg-indigo-50 text-indigo-700 flex items-center justify-center font-bold">
                        <i data-lucide="id-card" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 text-xs uppercase tracking-wider">ID Card Presensi</h3>
                        <p class="text-[11px] text-slate-500">Cetak PDF / Unduh PNG & JPG</p>
                    </div>
                </div>
                <button type="button" onclick="openIdCardModal()"
                    class="px-3.5 py-2 bg-indigo-900 text-white rounded-[20px] text-xs font-bold hover:bg-indigo-800 transition flex items-center gap-1.5">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak ID Card
                </button>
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

        <nav
            class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-200/60 py-3 px-6 flex justify-around items-center z-40 rounded-t-[30px] shadow-lg">
            <a href="dashboard.php" class="flex flex-col items-center text-slate-900 text-xs font-bold gap-0.5">
                <i data-lucide="home" class="w-5 h-5"></i> Beranda
            </a>
            <a href="../auth/login.php"
                class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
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

    let modalQrInitialized = false;

    function openIdCardModal() {
        document.getElementById('idCardModal').classList.remove('hidden');
        if (!modalQrInitialized) {
            new QRCode(document.getElementById("modalQrcode"), {
                text: <?php echo $qr_data_card; ?>,
                width: 80,
                height: 80,
                colorDark: "#0f172a",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
            modalQrInitialized = true;
        }
    }

    function closeIdCardModal() {
        document.getElementById('idCardModal').classList.add('hidden');
    }

    function printModalCard() {
        window.print();
    }

    function downloadModalImage(format) {
        html2canvas(document.getElementById('modalCardPrint'), {
            scale: 3,
            useCORS: true
        }).then(canvas => {
            const link = document.createElement('a');
            link.download = 'IDCard_Siswa.' + format;
            link.href = canvas.toDataURL('image/' + (format === 'jpg' ? 'jpeg' : 'png'));
            link.click();
        });
    }
    </script>

    <!-- Modal ID Card Presensi -->
    <div id="idCardModal"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-[28px] max-w-sm w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-4 relative">
            <div class="flex justify-between items-center border-b border-slate-100 pb-3">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm">ID Card Presensi Siswa</h3>
                    <p class="text-[11px] text-slate-500">Pratinjau kartu identitas</p>
                </div>
                <button onclick="closeIdCardModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-slate-500 hover:bg-slate-200 font-bold">✕</button>
            </div>

            <div class="mx-auto" id="modalCardPrint"
                style="width: 100%; max-width: 340px; box-sizing: border-box; background: #ffffff; border-radius: 20px; border: 1.5px solid #cbd5e1; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                <div
                    class="bg-slate-900 text-white px-4 py-3 flex justify-between items-center border-b border-slate-800">
                    <div>
                        <div class="text-[9px] font-bold tracking-widest text-sky-400 uppercase">
                            <?= e($nama_sekolah_dash) ?></div>
                        <div class="text-xs font-bold tracking-wide">KARTU PRESENSI SISWA</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[9px] text-slate-400">Tahun Ajaran</div>
                        <div class="text-xs font-bold text-slate-200"><?= e($ta_nama_dash) ?></div>
                    </div>
                </div>
                <div class="p-4 flex items-center justify-between gap-3">
                    <div
                        class="w-16 h-16 rounded-[20px] bg-sky-100 border border-sky-200 text-sky-800 font-bold text-xl flex items-center justify-center shrink-0 shadow-inner">
                        <?= e($initials) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h2 class="text-sm font-bold text-slate-900 truncate"><?= e($student['nama_lengkap']) ?></h2>
                        <p class="text-xs text-slate-600 mt-0.5">Siswa &middot;
                            <?= e($student['nama_kelas'] ?? 'Belum ada kelas') ?></p>
                        <p class="text-xs font-semibold text-slate-700 mt-0.5">NISN <?= e($student['nisn']) ?></p>
                    </div>
                    <div
                        class="p-2 bg-white rounded-[20px] border border-slate-200 shadow-sm shrink-0 flex items-center justify-center">
                        <div id="modalQrcode" class="w-20 h-20"></div>
                    </div>
                </div>
                <div class="px-4 pb-4 pt-1 flex flex-col items-center border-t border-slate-100 bg-slate-50/50">
                    <div class="tracking-widest font-mono text-xs text-slate-800 font-bold my-1"><?= e($barcode) ?>
                    </div>
                    <div class="w-full flex justify-between items-center text-[10px] text-slate-400">
                        <span>Scan presensi / perpulangan</span>
                        <span class="font-semibold text-slate-500">Cetakan ke-1</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100 justify-between">
                <button onclick="printModalCard()"
                    class="flex-1 py-2 bg-indigo-900 text-white rounded-xl text-xs font-bold hover:bg-indigo-800 transition">🖨️
                    Cetak PDF</button>
                <button onclick="downloadModalImage('png')"
                    class="px-3 py-2 bg-emerald-700 text-white rounded-xl text-xs font-bold hover:bg-emerald-600 transition">📥
                    PNG</button>
                <button onclick="downloadModalImage('jpg')"
                    class="px-3 py-2 bg-sky-700 text-white rounded-xl text-xs font-bold hover:bg-sky-600 transition">📥
                    JPG</button>
            </div>
        </div>
    </div>
</body>

</html>