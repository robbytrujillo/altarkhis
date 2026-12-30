<?php
session_start();
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: ../auth/login.php');
    exit;
}

$role = $_SESSION['role'];
$allowed_roles = ['admin', 'super_admin', 'kesiswaan'];
if (!in_array($role, $allowed_roles)) {
    header('Location: ../officer/scanner.php');
    exit;
}

$pdo = AltarkhisDB::getInstance();

// Safe queries with try-catch fallback
try {
    $total_siswa = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_siswa = 0;
}

try {
    $total_izin = $pdo->query("SELECT COUNT(*) FROM altarkhis_perizinan")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_izin = 0;
}

try {
    $total_pending = $pdo->query("SELECT COUNT(*) FROM altarkhis_perizinan WHERE status = 'pending'")->fetchColumn() ?: 0;
} catch (Exception $e) {
    $total_pending = 0;
}

try {
    $periode_stmt = $pdo->query("SELECT * FROM altarkhis_periode ORDER BY id DESC LIMIT 10");
    $periode_list = $periode_stmt->fetchAll() ?: [];
} catch (Exception $e) {
    $periode_list = [];
}

// Handle GET Actions (Hapus & Toggle Status)
if (isset($_GET['action']) && $_GET['action'] === 'hapus_periode' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $del = $pdo->prepare("DELETE FROM altarkhis_periode WHERE id = ?");
    $del->execute([$id]);
    header('Location: dashboard.php?deleted_periode=1');
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $st = $pdo->prepare("SELECT status FROM altarkhis_periode WHERE id = ?");
    $st->execute([$id]);
    $current = $st->fetchColumn();
    $new_status = ($current === 'aktif') ? 'ditutup' : 'aktif';

    $upd = $pdo->prepare("UPDATE altarkhis_periode SET status = ? WHERE id = ?");
    $upd->execute([$new_status, $id]);
    header('Location: dashboard.php?toggled_status=1');
    exit;
}

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah_periode') {
        $nama = trim($_POST['nama_kegiatan'] ?? '');
        $jenis = $_POST['jenis'] ?? 'bulanan';
        $tgl_mulai = $_POST['tanggal_mulai'] ?? date('Y-m-d');
        $tgl_selesai = $_POST['tanggal_selesai'] ?? date('Y-m-d');
        $batas_jam = $_POST['batas_kembali_jam'] ?? '17:00:00';

        if ($nama && $tgl_mulai && $tgl_selesai) {
            $ins = $pdo->prepare("INSERT INTO altarkhis_periode (nama_kegiatan, jenis, tanggal_mulai, tanggal_selesai, batas_kembali_jam, status) VALUES (?, ?, ?, ?, ?, 'aktif')");
            $ins->execute([$nama, $jenis, $tgl_mulai, $tgl_selesai, $batas_jam]);
            header('Location: dashboard.php?added=1');
            exit;
        }
    }

    if ($action === 'edit_periode') {
        $id = intval($_POST['periode_id'] ?? 0);
        $nama = trim($_POST['nama_kegiatan'] ?? '');
        $jenis = $_POST['jenis'] ?? 'bulanan';
        $tgl_mulai = $_POST['tanggal_mulai'] ?? date('Y-m-d');
        $tgl_selesai = $_POST['tanggal_selesai'] ?? date('Y-m-d');
        $batas_jam = $_POST['batas_kembali_jam'] ?? '17:00:00';

        if ($id && $nama && $tgl_mulai && $tgl_selesai) {
            $upd = $pdo->prepare("UPDATE altarkhis_periode SET nama_kegiatan = ?, jenis = ?, tanggal_mulai = ?, tanggal_selesai = ?, batas_kembali_jam = ? WHERE id = ?");
            $upd->execute([$nama, $jenis, $tgl_mulai, $tgl_selesai, $batas_jam, $id]);
            header('Location: dashboard.php?updated_periode=1');
            exit;
        }
    }

    if ($action === 'toggle_geofence') {
        $new_val = $_POST['geofence_enabled'] ?? '0';
        $lat = trim($_POST['school_lat'] ?? '-6.373500');
        $lng = trim($_POST['school_lng'] ?? '106.893500');
        $rad = trim($_POST['school_radius'] ?? '250');

        $upd = $pdo->prepare("UPDATE altarkhis_settings SET setting_value = ? WHERE setting_key = ?");
        $upd->execute([$new_val, 'geofence_enabled']);
        $upd->execute([$lat, 'school_lat']);
        $upd->execute([$lng, 'school_lng']);
        $upd->execute([$rad, 'school_radius']);

        header('Location: dashboard.php?updated=1');
        exit;
    }
}

$settings = [];
try {
    $s_rows = $pdo->query("SELECT * FROM altarkhis_settings")->fetchAll();
    foreach ($s_rows as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {
    $settings = ['geofence_enabled' => '0', 'school_lat' => '-6.373500', 'school_lng' => '106.893500', 'school_radius' => '250'];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin Kesiswaan - Altarkhis</title>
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
                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Altarkhis Admin</span>
                <h1 class="text-base font-bold text-slate-900 flex items-center gap-1.5">
                    <i data-lucide="shield-alert" class="w-4 h-4 text-slate-700"></i> Panel Kesiswaan
                </h1>
            </div>
            <div class="px-3.5 py-1.5 bg-emerald-50 text-emerald-800 rounded-[30px] text-xs font-bold border border-emerald-100">
                <?php echo htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Admin'); ?>
            </div>
        </header>

        <main class="p-5 space-y-4 flex-1 overflow-y-auto pb-20">
            <?php if (isset($_GET['added'])): ?>
                <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold">
                    ✅ Periode perpulangan baru berhasil ditambahkan!
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['updated'])): ?>
                <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-semibold">
                    ✅ Pengaturan radius geofencing berhasil disimpan!
                </div>
            <?php endif; ?>
            <!-- Stats Grid -->
            <div class="grid grid-cols-3 gap-3">
                <div class="p-4 bg-white/90 rounded-2xl border border-slate-100 shadow-sm text-center">
                    <span class="text-xl font-bold text-indigo-900"><?php echo $total_siswa; ?></span>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Total Santri</p>
                </div>
                <div class="p-4 bg-white/90 rounded-2xl border border-slate-100 shadow-sm text-center">
                    <span class="text-xl font-bold text-amber-600"><?php echo $total_pending; ?></span>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Pending</p>
                </div>
                <div class="p-4 bg-white/90 rounded-2xl border border-slate-100 shadow-sm text-center">
                    <span class="text-xl font-bold text-emerald-600"><?php echo $total_izin; ?></span>
                    <p class="text-[10px] text-slate-500 font-semibold mt-1">Total Izin</p>
                </div>
            </div>

            <!-- Geofencing Settings (Admin/Kesiswaan Only) -->
            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-3">
                <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">📍 Pengaturan Radius Sekolah (Geofence)</h3>
                <form method="POST" class="space-y-3 text-xs">
                    <input type="hidden" name="action" value="toggle_geofence">
                    
                    <div class="flex items-center justify-between p-3 bg-slate-50 rounded-2xl border border-slate-100">
                        <span class="font-semibold text-slate-700">Aktifkan Validasi Radius GPS</span>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="geofence_enabled" value="1" class="sr-only peer" <?php echo ($settings['geofence_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-900"></div>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] text-slate-500 font-semibold mb-1">Latitude Sekolah</label>
                            <input type="text" name="school_lat" value="<?php echo htmlspecialchars($settings['school_lat'] ?? '-6.373500'); ?>" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-slate-50">
                        </div>
                        <div>
                            <label class="block text-[10px] text-slate-500 font-semibold mb-1">Longitude Sekolah</label>
                            <input type="text" name="school_lng" value="<?php echo htmlspecialchars($settings['school_lng'] ?? '106.893500'); ?>" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-slate-50">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] text-slate-500 font-semibold mb-1">Toleransi Radius (Meter)</label>
                        <input type="number" name="school_radius" value="<?php echo htmlspecialchars($settings['school_radius'] ?? '250'); ?>" class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-slate-50">
                    </div>

                    <button type="submit" class="w-full py-2.5 bg-indigo-900 text-white font-bold rounded-[30px] shadow hover:bg-indigo-800 transition-all text-xs">
                        Simpan Pengaturan Radius
                    </button>
                </form>
            </div>
            <!-- Master Jadwal Periode -->
            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-3">
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">📅 Master Periode Perpulangan</h3>
                    <button type="button" onclick="openTambahModal()" class="text-[10px] bg-indigo-900 text-white px-3 py-1 rounded-full font-bold hover:bg-indigo-800 transition-all">+ Tambah</button>
                </div>

                <div class="space-y-2.5">
                    <?php if (!empty($periode_list)): ?>
                        <?php foreach ($periode_list as $p): ?>
                            <?php $is_active = ($p['status'] === 'aktif'); ?>
                            <div class="p-3.5 bg-slate-50 border border-slate-100 rounded-2xl flex flex-col gap-2 text-xs">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <strong class="text-slate-800 block text-sm"><?php echo htmlspecialchars($p['nama_kegiatan']); ?></strong>
                                        <span class="text-slate-400 text-[10px]"><?php echo $p['tanggal_mulai']; ?> s/d <?php echo $p['tanggal_selesai']; ?> (Batas: <?php echo $p['batas_kembali_jam'] ?? '17:00'; ?>)</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?php echo $is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'; ?>">
                                            <?php echo $is_active ? '🟢 Aktif' : '🔴 Nonaktif'; ?>
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700"><?php echo ucfirst($p['jenis']); ?></span>
                                    </div>
                                </div>
                                <div class="flex justify-end gap-1.5 pt-1 border-t border-slate-200/60">
                                    <a href="dashboard.php?action=toggle_status&id=<?php echo $p['id']; ?>" class="px-2.5 py-1 bg-amber-50 text-amber-800 hover:bg-amber-100 rounded-lg font-bold text-[10px] transition-all">
                                        <?php echo $is_active ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                    </a>
                                    <button type="button" onclick='openEditModal(<?php echo json_encode($p); ?>)' class="px-2.5 py-1 bg-indigo-50 text-indigo-800 hover:bg-indigo-100 rounded-lg font-bold text-[10px] transition-all">
                                        Edit
                                    </button>
                                    <a href="dashboard.php?action=hapus_periode&id=<?php echo $p['id']; ?>" onclick="return confirm('Yakin ingin menghapus periode perpulangan ini?')" class="px-2.5 py-1 bg-rose-50 text-rose-800 hover:bg-rose-100 rounded-lg font-bold text-[10px] transition-all">
                                        Hapus
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-4 bg-indigo-50/50 border border-indigo-100 rounded-2xl text-xs text-slate-500 text-center">
                            Belum ada jadwal perpulangan.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-2 text-xs">
                <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">⚙️ Modul Admin Kesiswaan</h3>
                <p class="text-slate-500">Master data siswa, kelas, dan user dikelola terpusat via <strong>Raportku</strong>.</p>
            </div>
        </main>

        <nav class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-200/60 py-3 px-6 flex justify-around items-center z-40 rounded-t-[30px] shadow-lg">
            <a href="dashboard.php" class="flex flex-col items-center text-slate-900 text-xs font-bold gap-0.5">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
            </a>
            <a href="../officer/scanner.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="scan" class="w-5 h-5"></i> Scanner
            </a>
            <a href="../officer/history.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="clipboard-list" class="w-5 h-5"></i> Riwayat
            </a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="log-out" class="w-5 h-5"></i> Keluar
            </a>
        </nav>

    </div>
    <!-- Modal Tambah Periode -->
    <div id="modalTambah" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4 text-xs">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-bold text-sm text-slate-800">📅 Tambah Periode Perpulangan</h3>
                <button onclick="closeTambahModal()" class="text-slate-400 hover:text-slate-600 font-bold text-base">&times;</button>
            </div>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="tambah_periode">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nama Kegiatan:</label>
                    <input type="text" name="nama_kegiatan" required placeholder="Cth: Perpulangan Bulanan November" class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jenis Perizinan:</label>
                    <select name="jenis" class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                        <option value="bulanan">Bulanan</option>
                        <option value="semester">Libur Semester</option>
                        <option value="penjengukan">Penjengukan Weekend</option>
                        <option value="khusus">Khusus / Lainnya</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Tanggal Mulai:</label>
                        <input type="date" name="tanggal_mulai" required value="<?php echo date('Y-m-d'); ?>" class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Tanggal Selesai:</label>
                        <input type="date" name="tanggal_selesai" required value="<?php echo date('Y-m-d'); ?>" class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Batas Jam Kembali (Check-in):</label>
                    <input type="time" name="batas_kembali_jam" required value="17:00" class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                </div>
                <div class="pt-2 flex gap-2">
                    <button type="button" onclick="closeTambahModal()" class="flex-1 py-2.5 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-indigo-900 text-white font-bold rounded-xl shadow hover:bg-indigo-800">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Periode -->
    <div id="modalEdit" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4 text-xs">
            <div class="flex justify-between items-center border-b pb-3">
                <h3 class="font-bold text-sm text-slate-800">✏️ Edit Periode Perpulangan</h3>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 font-bold text-base">&times;</button>
            </div>
            <form method="POST" class="space-y-3">
                <input type="hidden" name="action" value="edit_periode">
                <input type="hidden" name="periode_id" id="edit_periode_id">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nama Kegiatan:</label>
                    <input type="text" name="nama_kegiatan" id="edit_nama_kegiatan" required class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jenis Perizinan:</label>
                    <select name="jenis" id="edit_jenis" class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                        <option value="bulanan">Bulanan</option>
                        <option value="semester">Libur Semester</option>
                        <option value="penjengukan">Penjengukan Weekend</option>
                        <option value="khusus">Khusus / Lainnya</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Tanggal Mulai:</label>
                        <input type="date" name="tanggal_mulai" id="edit_tanggal_mulai" required class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-600 mb-1">Tanggal Selesai:</label>
                        <input type="date" name="tanggal_selesai" id="edit_tanggal_selesai" required class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Batas Jam Kembali (Check-in):</label>
                    <input type="time" name="batas_kembali_jam" id="edit_batas_kembali_jam" required class="w-full p-2.5 border rounded-xl text-xs bg-slate-50">
                </div>
                <div class="pt-2 flex gap-2">
                    <button type="button" onclick="closeEditModal()" class="flex-1 py-2.5 bg-slate-100 text-slate-700 font-bold rounded-xl hover:bg-slate-200">Batal</button>
                    <button type="submit" class="flex-1 py-2.5 bg-indigo-900 text-white font-bold rounded-xl shadow hover:bg-indigo-800">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openTambahModal() {
            document.getElementById('modalTambah').classList.remove('hidden');
        }
        function closeTambahModal() {
            document.getElementById('modalTambah').classList.add('hidden');
        }
        function openEditModal(data) {
            document.getElementById('edit_periode_id').value = data.id;
            document.getElementById('edit_nama_kegiatan').value = data.nama_kegiatan;
            document.getElementById('edit_jenis').value = data.jenis;
            document.getElementById('edit_tanggal_mulai').value = data.tanggal_mulai;
            document.getElementById('edit_tanggal_selesai').value = data.tanggal_selesai;
            document.getElementById('edit_batas_kembali_jam').value = data.batas_kembali_jam || '17:00:00';
            document.getElementById('modalEdit').classList.remove('hidden');
        }
        function closeEditModal() {
            document.getElementById('modalEdit').classList.add('hidden');
        }
        lucide.createIcons();
    </script>

</body>
</html>
