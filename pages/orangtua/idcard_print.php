<?php
/**
 * pages/orangtua/idcard_print.php
 * Cetak ID Card Presensi Siswa — border-radius 20px untuk foto, qrcode card, dan kartu utama.
 */
session_start();
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'] ?? 'siswa';
$pdo  = AltarkhisDB::getInstance();

$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Info sekolah
$sekolah_stmt = $pdo->query("SELECT * FROM sekolah_info LIMIT 1");
$sekolah = $sekolah_stmt ? $sekolah_stmt->fetch(PDO::FETCH_ASSOC) : null;
$nama_sekolah = $sekolah['nama_sekolah'] ?? 'SMP CENDEKIA NUSANTARA';

// Tahun ajaran aktif
$ta_stmt = $pdo->query("SELECT * FROM tahun_ajaran WHERE is_aktif = 1 LIMIT 1");
$ta_aktif = $ta_stmt ? $ta_stmt->fetch(PDO::FETCH_ASSOC) : null;
$ta_nama = $ta_aktif['nama'] ?? '2026/2027';

$siswa_id  = isset($_GET['siswa_id']) ? (int)$_GET['siswa_id'] : 0;
$kelas_id  = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$students = [];

if ($role === 'siswa') {
    $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE s.user_id = ?");
    $stmt->execute([$user_id]);
    $st = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($st) $students[] = $st;
} elseif ($role === 'wali_kelas') {
    $mk_stmt = $pdo->prepare("SELECT id FROM kelas WHERE wali_kelas_id = ?");
    $mk_stmt->execute([$user_id]);
    $my_kelas = $mk_stmt->fetchAll(PDO::FETCH_ASSOC);
    $my_kelas_ids = array_column($my_kelas, 'id');

    if ($siswa_id) {
        $in_ids = empty($my_kelas_ids) ? '0' : implode(',', $my_kelas_ids);
        $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE s.user_id = ? AND s.kelas_id IN ($in_ids)");
        $stmt->execute([$siswa_id]);
        $st = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($st) $students[] = $st;
    } elseif ($kelas_id && in_array($kelas_id, $my_kelas_ids)) {
        $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE s.kelas_id = ? AND u.is_active = 1 ORDER BY u.nama_lengkap");
        $stmt->execute([$kelas_id]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        if (!empty($my_kelas_ids)) {
            $in_str = implode(',', $my_kelas_ids);
            $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE s.kelas_id IN ($in_str) AND u.is_active = 1 ORDER BY c.nama_kelas, u.nama_lengkap");
            $stmt->execute();
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
} elseif (in_array($role, ['admin', 'super_admin', 'kesiswaan'])) {
    if ($siswa_id) {
        $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE s.user_id = ?");
        $stmt->execute([$siswa_id]);
        $st = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($st) $students[] = $st;
    } elseif ($kelas_id) {
        $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE s.kelas_id = ? AND u.is_active = 1 ORDER BY u.nama_lengkap");
        $stmt->execute([$kelas_id]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT s.*, c.nama_kelas, u.nama_lengkap, u.username as nisn FROM siswa s JOIN users u ON s.user_id = u.id LEFT JOIN kelas c ON s.kelas_id = c.id WHERE u.is_active = 1 ORDER BY c.nama_kelas, u.nama_lengkap");
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function get_initials($name) {
    $words = explode(' ', trim($name));
    if (count($words) >= 2) return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    elseif (count($words) === 1) return strtoupper(substr($words[0], 0, 2));
    return 'ST';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak ID Card Presensi - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f1f5f9; color: #1e293b; margin: 0; padding: 20px; }
        .no-print { display: flex; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; }
            .id-card { box-shadow: none !important; margin: 0 auto 20px auto !important; page-break-inside: avoid; }
        }
        .id-card {
            width: 100%; max-width: 380px; box-sizing: border-box; background: #ffffff; border-radius: 20px; border: 1.5px solid #cbd5e1;
            overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.08); margin: 15px auto; position: relative;
        }
    </style>
</head>
<body>
    <div class="no-print max-w-2xl mx-auto mb-6 bg-white p-4 rounded-2xl shadow-sm border border-slate-200 justify-between items-center flex-wrap gap-3">
        <div>
            <h1 class="font-bold text-slate-900 text-sm">Cetak ID Card Presensi Siswa</h1>
            <p class="text-xs text-slate-500">Jumlah kartu: <?= count($students) ?> siswa</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="px-4 py-2 bg-indigo-900 text-white rounded-xl text-xs font-bold hover:bg-indigo-800 transition">🖨️ Cetak PDF / Print</button>
            <?php if (count($students) === 1): ?>
            <button onclick="downloadImage('png')" class="px-4 py-2 bg-emerald-700 text-white rounded-xl text-xs font-bold hover:bg-emerald-600 transition">📥 PNG</button>
            <button onclick="downloadImage('jpg')" class="px-4 py-2 bg-sky-700 text-white rounded-xl text-xs font-bold hover:bg-sky-600 transition">📥 JPG</button>
            <?php endif; ?>
            <button onclick="window.close()" class="px-4 py-2 bg-slate-200 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-300 transition">Tutup</button>
        </div>
    </div>

    <div class="max-w-4xl mx-auto flex flex-wrap justify-center gap-4">
        <?php if (empty($students)): ?>
        <div class="bg-white p-8 rounded-2xl shadow-sm text-center border border-slate-200">
            <p class="text-sm text-slate-600 font-medium">Tidak ada data siswa ditemukan untuk dicetak.</p>
        </div>
        <?php else: ?>
            <?php foreach ($students as $index => $st): 
                $initials  = get_initials($st['nama_lengkap']);
                $nisn      = $st['nisn'] ?? '-';
                $nama      = $st['nama_lengkap'];
                $kelas     = $st['nama_kelas'] ?? 'Belum ada kelas';
                $barcode   = 'SK' . strtoupper(substr(md5($nisn . $st['id']), 0, 10));
                $qr_data   = json_encode(['nisn' => $nisn, 'nama' => $nama, 'kelas' => $kelas]);
            ?>
            <div class="id-card" id="card-<?= $index ?>">
                <div class="bg-slate-900 text-white px-4 py-3 flex justify-between items-center border-b border-slate-800">
                    <div>
                        <div class="text-[9px] font-bold tracking-widest text-sky-400 uppercase"><?= e($nama_sekolah) ?></div>
                        <div class="text-xs font-bold tracking-wide">KARTU PRESENSI SISWA</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[9px] text-slate-400">Tahun Ajaran</div>
                        <div class="text-xs font-bold text-slate-200"><?= e($ta_nama) ?></div>
                    </div>
                </div>

                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="w-16 h-16 rounded-[20px] bg-sky-100 border border-sky-200 text-sky-800 font-bold text-xl flex items-center justify-center shrink-0 shadow-inner">
                        <?= e($initials) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h2 class="text-sm font-bold text-slate-900 truncate" title="<?= e($nama) ?>"><?= e($nama) ?></h2>
                        <p class="text-xs text-slate-600 mt-0.5">Siswa &middot; <?= e($kelas) ?></p>
                        <p class="text-xs font-semibold text-slate-700 mt-0.5">NISN <?= e($nisn) ?></p>
                    </div>
                    <div class="p-2 bg-white rounded-[20px] border border-slate-200 shadow-sm shrink-0 flex items-center justify-center">
                        <div id="qrcode-<?= $index ?>" data-text="<?= e($qr_data) ?>" class="w-20 h-20"></div>
                    </div>
                </div>

                <div class="px-4 pb-4 pt-1 flex flex-col items-center border-t border-slate-100 bg-slate-50/50">
                    <div class="tracking-widest font-mono text-xs text-slate-800 font-bold my-1"><?= e($barcode) ?></div>
                    <div class="w-full flex justify-between items-center text-[10px] text-slate-400">
                        <span>Scan presensi / perpulangan</span>
                        <span class="font-semibold text-slate-500">Cetakan ke-1</span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        lucide.createIcons();
        document.addEventListener("DOMContentLoaded", function() {
            <?php foreach ($students as $index => $st): ?>
            new QRCode(document.getElementById("qrcode-<?= $index ?>"), {
                text: document.getElementById("qrcode-<?= $index ?>").dataset.text,
                width: 80, height: 80,
                colorDark: "#0f172a", colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
            <?php endforeach; ?>
        });

        function downloadImage(format) {
            const card = document.getElementById('card-0');
            if (!card) return;
            html2canvas(card, { scale: 3, useCORS: true }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'IDCard_Siswa.' + format;
                link.href = canvas.toDataURL('image/' + (format === 'jpg' ? 'jpeg' : 'png'));
                link.click();
            });
        }
    </script>
</body>
</html>
