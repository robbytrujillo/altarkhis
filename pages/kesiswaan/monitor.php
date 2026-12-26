<?php
/**
 * Monitor Perpulangan - Altarkhis
 * Khusus Admin/Kesiswaan untuk memantau data santri per periode.
 */
session_start();
require_once __DIR__ . '/../../config/db.php';

// Proteksi Role
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['kesiswaan', 'admin', 'super_admin'])) {
    header('Location: ../auth/login.php');
    exit;
}

$pdo = AltarkhisDB::getInstance();

// Ambil list periode untuk filter
$periode_list = $pdo->query("SELECT * FROM altarkhis_periode ORDER BY id DESC")->fetchAll();
$periode_id = $_GET['periode_id'] ?? ($periode_list[0]['id'] ?? 0);

// Ambil data monitoring
$query = "
    SELECT p.id as perizinan_id, u.nama_lengkap, c.nama_kelas, p.status,
           l1.waktu_scan as waktu_keluar, l2.waktu_scan as waktu_kembali,
           l2.status_kedisiplinan
    FROM altarkhis_perizinan p
    JOIN users u ON p.siswa_user_id = u.id
    LEFT JOIN siswa s ON s.user_id = u.id
    LEFT JOIN kelas c ON s.kelas_id = c.id
    LEFT JOIN altarkhis_log_gerbang l1 ON p.id = l1.perizinan_id AND l1.tipe_scan = 'keluar'
    LEFT JOIN altarkhis_log_gerbang l2 ON p.id = l2.perizinan_id AND l2.tipe_scan = 'kembali'
    WHERE p.periode_id = ?
    ORDER BY u.nama_lengkap ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute([$periode_id]);
$rekap_data = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Monitor Perpulangan - Kesiswaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-indigo-50 min-h-screen p-5">
    <div class="max-w-6xl mx-auto bg-white rounded-3xl p-6 shadow-lg">
        <h1 class="text-2xl font-bold text-slate-800 mb-4">Monitor Perpulangan Santri</h1>
        
        <form method="GET" class="mb-6 flex gap-4">
            <select name="periode_id" class="p-2 border rounded-xl" onchange="this.form.submit()">
                <?php foreach($periode_list as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= $periode_id == $p['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['nama_kegiatan']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs uppercase bg-gray-50">
                    <tr>
                        <th class="px-4 py-3">Nama Santri</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Waktu Keluar</th>
                        <th class="px-4 py-3">Waktu Kembali</th>
                        <th class="px-4 py-3">Disiplin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($rekap_data as $row): ?>
                    <tr class="border-b">
                        <td class="px-4 py-3 font-medium"><?= e($row['nama_lengkap']) ?></td>
                        <td class="px-4 py-3"><?= e($row['nama_kelas']) ?></td>
                        <td class="px-4 py-3"><?= ucfirst($row['status']) ?></td>
                        <td class="px-4 py-3"><?= $row['waktu_keluar'] ?: '-' ?></td>
                        <td class="px-4 py-3"><?= $row['waktu_kembali'] ?: '-' ?></td>
                        <td class="px-4 py-3">
                            <?php if ($row['status_kedisiplinan'] === 'terlambat'): ?>
                                <span class="text-red-600 font-bold">Terlambat</span>
                            <?php elseif ($row['waktu_kembali']): ?>
                                <span class="text-green-600 font-bold">Tepat Waktu</span>
                            <?php else: ?>
                                <span class="text-slate-400">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>