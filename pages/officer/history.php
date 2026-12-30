<?php
session_start();
require_once __DIR__ . '/../../config/db.php';
$name = $_SESSION['nama_lengkap'] ?? 'Petugas Piket';
if (!in_array($_SESSION['role'] ?? '', ['security','piket','guru','wali_kelas','mudaris','wali_asrama','admin','super_admin','kesiswaan'])) {
    header('Location: ../auth/login.php'); exit;
}
$pdo = AltarkhisDB::getInstance();

$search = trim($_GET['q'] ?? '');
$action = $_GET['action'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;
$offset = ($page - 1) * $per_page;

$where = "";
$params = [];
if ($search !== '') {
    $where = "WHERE u.nama_lengkap LIKE ? OR c.nama_kelas LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// ── PRINT / EXPORT PDF ACTION ──
if ($action === 'print') {
    try {
        $stmt_print = $pdo->prepare("
            SELECT l.*, u.nama_lengkap, c.nama_kelas, per.nama_kegiatan 
            FROM altarkhis_log_gerbang l
            JOIN altarkhis_perizinan p ON l.perizinan_id = p.id
            JOIN users u ON p.siswa_user_id = u.id
            LEFT JOIN siswa s ON s.user_id = u.id
            LEFT JOIN kelas c ON s.kelas_id = c.id
            LEFT JOIN altarkhis_periode per ON p.periode_id = per.id
            $where
            ORDER BY l.waktu_scan DESC
        ");
        $stmt_print->execute($params);
        $print_logs = $stmt_print->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { $print_logs = []; }

    $hm = ['Sun'=>'Minggu','Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>'Jumat','Sat'=>'Sabtu'];
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Cetak Laporan Riwayat Scan - Altarkhis</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Poppins', sans-serif; background: #fff; color: #1e293b; }
            @media print {
                .no-print { display: none !important; }
                body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            }
        </style>
    </head>
    <body class="p-8 max-w-4xl mx-auto space-y-6">
        <div class="no-print flex justify-between items-center bg-slate-100 p-4 rounded-2xl mb-6">
            <button onclick="window.print()" class="px-4 py-2 bg-indigo-900 text-white rounded-xl text-xs font-bold hover:bg-indigo-800">🖨️ Cetak / Simpan PDF</button>
            <button onclick="window.close()" class="px-4 py-2 bg-slate-200 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-300">Tutup</button>
        </div>

        <div class="text-center border-b pb-4 space-y-1">
            <h1 class="text-base font-bold text-slate-900 uppercase">PONDOK PESANTREN MODERN ALTARKHIS</h1>
            <p class="text-xs text-slate-600 font-medium">Laporan Resmi Riwayat Scan Gerbang & Piket Asrama</p>
            <?php if ($search !== ''): ?>
                <p class="text-[11px] text-indigo-700 font-semibold mt-1">Filter Pencarian: "<?= htmlspecialchars($search) ?>"</p>
            <?php endif; ?>
        </div>

        <div class="flex justify-between text-xs text-slate-500 font-medium">
            <span>Dicetak oleh: <?= htmlspecialchars($name) ?></span>
            <span>Tanggal: <?= date('d-m-Y H:i:s') ?></span>
            <span>Total Data: <?= count($print_logs) ?></span>
        </div>

        <table class="w-full text-xs border-collapse border border-slate-300">
            <thead>
                <tr class="bg-slate-100 text-slate-700 text-left">
                    <th class="border border-slate-300 p-2 text-center w-10">No</th>
                    <th class="border border-slate-300 p-2">Nama Santri</th>
                    <th class="border border-slate-300 p-2">Kelas</th>
                    <th class="border border-slate-300 p-2 text-center">Tipe Scan</th>
                    <th class="border border-slate-300 p-2">Keterangan / Kegiatan</th>
                    <th class="border border-slate-300 p-2">Waktu Scan</th>
                    <th class="border border-slate-300 p-2 text-center">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($print_logs)): ?>
                    <tr><td colspan="7" class="border border-slate-300 p-4 text-center text-slate-500">Tidak ada data riwayat scan.</td></tr>
                <?php else: ?>
                    <?php foreach ($print_logs as $i => $l): 
                        $dt = strtotime($l['waktu_scan']);
                        $tj = ($hm[date('D', $dt)] ?? date('D', $dt)) . ', ' . date('d-m-Y H:i:s', $dt);
                        $t = strtolower($l['tipe_scan']);
                        $ket = ($t === 'kembali') ? 'Kedatangan' : (strpos(strtolower($l['nama_kegiatan'] ?? ''), 'penjengukan') !== false ? 'Penjengukan' : 'Perpulangan');
                    ?>
                        <tr>
                            <td class="border border-slate-300 p-2 text-center"><?= $i + 1 ?></td>
                            <td class="border border-slate-300 p-2 font-semibold"><?= htmlspecialchars($l['nama_lengkap']) ?></td>
                            <td class="border border-slate-300 p-2"><?= htmlspecialchars($l['nama_kelas'] ?? '-') ?></td>
                            <td class="border border-slate-300 p-2 text-center font-bold uppercase text-[10px] <?= $t === 'kembali' ? 'text-emerald-700' : 'text-indigo-700' ?>"><?= $t ?></td>
                            <td class="border border-slate-300 p-2"><?= htmlspecialchars($ket) ?> (<?= htmlspecialchars($l['nama_kegiatan'] ?? '-') ?>)</td>
                            <td class="border border-slate-300 p-2"><?= $tj ?></td>
                            <td class="border border-slate-300 p-2 text-center font-bold text-emerald-700">Berhasil</td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="pt-8 flex justify-end text-xs">
            <div class="text-center space-y-12">
                <p>Petugas Piket / Bagian Kesiswaan</p>
                <p class="font-bold underline"><?= htmlspecialchars($name) ?></p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

try {
    $c_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM altarkhis_log_gerbang l
        JOIN altarkhis_perizinan p ON l.perizinan_id = p.id
        JOIN users u ON p.siswa_user_id = u.id
        LEFT JOIN siswa s ON s.user_id = u.id
        LEFT JOIN kelas c ON s.kelas_id = c.id
        $where
    ");
    $c_stmt->execute($params);
    $total_data = $c_stmt->fetchColumn();
    $total_pages = ceil($total_data / $per_page) ?: 1;

    $stmt = $pdo->prepare("
        SELECT l.*, u.nama_lengkap, c.nama_kelas, per.nama_kegiatan 
        FROM altarkhis_log_gerbang l
        JOIN altarkhis_perizinan p ON l.perizinan_id = p.id
        JOIN users u ON p.siswa_user_id = u.id
        LEFT JOIN siswa s ON s.user_id = u.id
        LEFT JOIN kelas c ON s.kelas_id = c.id
        LEFT JOIN altarkhis_periode per ON p.periode_id = per.id
        $where
        ORDER BY l.waktu_scan DESC
        LIMIT $per_page OFFSET $offset
    ");
    $stmt->execute($params);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $logs = []; $total_data = 0; $total_pages = 1; }

$hm = ['Sun'=>'Minggu','Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>'Jumat','Sat'=>'Sabtu'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Scan - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="manifest" href="../../manifest.json">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f5f3ee; color: #1e293b; }
        .btn-pill { border-radius: 30px !important; }
    </style>
</head>
<body class="min-h-screen pb-20 flex justify-center">
    <div class="w-full max-w-md bg-white md:rounded-[32px] md:shadow-2xl md:border border-slate-200/60 min-h-screen md:min-h-[88vh] flex flex-col relative overflow-hidden">
        <header class="shrink-0 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 py-4 flex justify-between items-center z-30">
            <div>
                <span class="text-[10px] font-bold text-emerald-600 uppercase">Altarkhis Gate</span>
                <h1 class="text-base font-bold text-slate-900 flex items-center gap-1.5">
                    <i data-lucide="clipboard-list" class="w-4 h-4 text-slate-700"></i> Riwayat Scan
                </h1>
            </div>
            <div class="px-3.5 py-1.5 bg-emerald-50 text-emerald-800 rounded-[30px] text-xs font-bold border border-emerald-100">
                <?= htmlspecialchars($name) ?>
            </div>
        </header>
        <main class="p-5 space-y-4 flex-1 overflow-y-auto pb-16">
            <div class="p-4 bg-white rounded-[28px] border border-slate-200/60 shadow-sm space-y-3">
                <div class="flex justify-between items-center">
                    <div>
                        <h2 class="text-xs font-bold uppercase text-slate-700">Daftar Scan Berhasil</h2>
                        <p class="text-[11px] text-slate-500">Total <?= $total_data ?> riwayat tercatat.</p>
                    </div>
                    <a href="history.php?action=print&q=<?= urlencode($search) ?>" target="_blank" class="px-3.5 py-1.5 bg-indigo-900 text-white rounded-[30px] text-xs font-bold flex items-center gap-1.5 hover:bg-indigo-800 transition shadow">
                        <i data-lucide="printer" class="w-3.5 h-3.5"></i> Cetak PDF
                    </a>
                </div>
                <form method="GET" class="flex gap-2">
                    <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama santri / kelas..." class="flex-1 px-4 py-2.5 text-xs bg-slate-50 border border-slate-200 rounded-[20px] focus:outline-none focus:ring-2 focus:ring-slate-900">
                    <button type="submit" class="px-4 py-2.5 bg-slate-900 text-white rounded-[20px] text-xs font-bold hover:bg-slate-800 transition">Cari</button>
                    <?php if($search !== ''): ?>
                        <a href="history.php" class="px-4 py-2.5 bg-slate-100 text-slate-700 rounded-[20px] text-xs font-bold flex items-center hover:bg-slate-200 transition">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <?php if (empty($logs)): ?>
                <div class="p-8 text-center bg-white/95 rounded-3xl border shadow-sm space-y-2">
                    <span class="text-3xl">📭</span><p class="text-xs text-slate-500">Tidak ada data ditemukan.</p>
                </div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($logs as $i => $l): 
                        $dt = strtotime($l['waktu_scan']);
                        $tj = ($hm[date('D', $dt)] ?? date('D', $dt)) . ', ' . date('d-m-Y H:i:s', $dt);
                        $t = strtolower($l['tipe_scan']);
                        $ket = ($t === 'kembali') ? 'Kedatangan' : (strpos(strtolower($l['nama_kegiatan'] ?? ''), 'penjengukan') !== false ? 'Penjengukan' : 'Perpulangan');
                        $no = $offset + $i + 1;
                    ?>
                        <div class="p-4 bg-white/95 rounded-2xl border shadow-sm flex flex-col gap-2">
                            <div class="flex justify-between items-start">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-900 text-[11px] font-bold flex items-center justify-center"><?= $no ?></span>
                                    <div><h3 class="text-xs font-bold text-slate-900"><?= htmlspecialchars($l['nama_lengkap']) ?></h3>
                                    <p class="text-[11px] text-slate-500">Kelas: <?= htmlspecialchars($l['nama_kelas'] ?? 'Tanpa Kelas') ?></p></div>
                                </div>
                                <span class="px-2 py-0.5 bg-emerald-50 text-emerald-700 border rounded-full text-[10px] font-bold">✅ Berhasil</span>
                            </div>
                            <div class="grid grid-cols-1 gap-1.5 pt-2 border-t text-[11px]">
                                <div class="text-slate-600 flex justify-between"><span>🕒 Waktu:</span><span class="font-medium text-slate-800"><?= $tj ?></span></div>
                                <div class="text-slate-600 flex justify-between"><span>🏷️ Keterangan:</span><span class="px-2 py-0.5 bg-purple-50 text-purple-800 rounded-lg font-bold text-[10px]"><?= $ket ?></span></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="flex justify-between items-center pt-2 px-1">
                        <?php if ($page > 1): ?>
                            <a href="history.php?q=<?= urlencode($search) ?>&page=<?= $page - 1 ?>" class="px-3 py-1.5 bg-white border rounded-xl text-xs font-bold text-slate-700 hover:bg-indigo-50">‹ Sebelumnya</a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                        
                        <span class="text-xs font-semibold text-slate-500">Hal <?= $page ?> dari <?= $total_pages ?></span>

                        <?php if ($page < $total_pages): ?>
                            <a href="history.php?q=<?= urlencode($search) ?>&page=<?= $page + 1 ?>" class="px-3 py-1.5 bg-white border rounded-xl text-xs font-bold text-slate-700 hover:bg-indigo-50">Berikutnya ›</a>
                        <?php else: ?>
                            <span></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
        <nav class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-200/60 py-3 px-6 flex justify-around items-center z-40 rounded-t-[30px] shadow-lg">
            <a href="../kesiswaan/dashboard.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
            </a>
            <a href="scanner.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="scan" class="w-5 h-5"></i> Scanner
            </a>
            <a href="history.php" class="flex flex-col items-center text-slate-900 text-xs font-bold gap-0.5">
                <i data-lucide="clipboard-list" class="w-5 h-5"></i> Riwayat
            </a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="log-out" class="w-5 h-5"></i> Keluar
            </a>
        </nav>
    </div>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>