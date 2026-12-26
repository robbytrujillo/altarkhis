<?php
/**
 * Login Page - Altarkhis
 * Connects to Raportku users table safely (Aropay Warm Cream UI Version)
 */
session_start();
require_once __DIR__ . '/../../config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $pdo = AltarkhisDB::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role']; // e.g. siswa, ortu, admin, musyrif, kesiswaan, security

            // Redirect berdasarkan role
            if ($user['role'] === 'siswa') {
                header('Location: ../orangtua/dashboard.php');
            } elseif ($user['role'] === 'musyrif') {
                header('Location: ../musyrif/approval.php');
            } elseif (in_array($user['role'], ['security', 'piket', 'guru', 'wali_kelas', 'mudaris', 'wali_asrama'])) {
                header('Location: ../officer/scanner.php');
            } elseif (in_array($user['role'], ['admin', 'super_admin', 'kesiswaan'])) {
                header('Location: ../kesiswaan/dashboard.php');
            } else {
                header('Location: ../orangtua/dashboard.php');
            }
            exit;
        } else {
            $error = 'Username atau password salah, atau akun tidak aktif.';
        }
    } else {
        $error = 'Mohon isi username dan password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Altarkhis IHBS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="manifest" href="../../manifest.json">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f3ee;
            color: #1e293b;
        }
        .btn-pill, button[type="submit"], input {
            border-radius: 30px !important;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-5">
    <div class="max-w-md w-full bg-white p-8 rounded-[32px] border border-slate-200/60 shadow-xl space-y-6">
        <div class="text-center">
            <span class="text-xs font-bold text-emerald-600 uppercase tracking-widest bg-emerald-50 px-4 py-1.5 rounded-[30px] inline-flex items-center gap-1.5">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Altarkhis Login
            </span>
            <h1 class="text-2xl font-bold text-slate-900 mt-3">Selamat Datang</h1>
            <p class="text-xs text-slate-500 mt-1">Sistem Perizinan Santri SMA IHBS</p>
        </div>

        <?php if ($error): ?>
            <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-700 text-xs rounded-[20px] flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1 px-1">Username / NISN</label>
                <input type="text" name="username" required class="w-full px-5 py-3.5 bg-slate-50 border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1 px-1">Password</label>
                <input type="password" name="password" required class="w-full px-5 py-3.5 bg-slate-50 border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-slate-900">
            </div>
            <button type="submit" class="w-full py-4 bg-slate-900 text-white font-bold shadow-lg hover:bg-slate-800 transition-all text-sm flex items-center justify-center gap-2">
                <i data-lucide="log-in" class="w-4 h-4"></i> Masuk Sistem
            </button>
        </form>

        <div class="text-center text-xs text-slate-400 pt-3 border-t border-slate-100 flex items-center justify-center gap-1.5">
            <i data-lucide="database" class="w-3.5 h-3.5"></i> Terhubung dengan database master Raportku
        </div>
    </div>
    <script>
        lucide.createIcons();
    </script>
</body>
</html>

