<?php
/**
 * Scanner Petugas Piket / Satpam / Mudarris - Altarkhis
 * Fitur: Anti-Double Scan (1x Kuota Out), Kedisiplinan In, & GPS Radius Geofencing
 */
session_start();
require_once __DIR__ . '/../../config/db.php';
$pdo = AltarkhisDB::getInstance();

$officer_id = $_SESSION['user_id'] ?? 1;
$officer_nama = $_SESSION['nama_lengkap'] ?? 'Petugas Piket';

$settings = [];
try {
    $s_rows = $pdo->query("SELECT * FROM altarkhis_settings")->fetchAll();
    foreach ($s_rows as $r) {
        $settings[$r['setting_key']] = $r['setting_value'];
    }
} catch (Exception $e) {
    $settings = ['geofence_enabled' => '0'];
}
$geofence_enabled = ($settings['geofence_enabled'] ?? '0') === '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scanner Petugas Piket - Altarkhis</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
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
                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Altarkhis Gate & Piket</span>
                <h1 class="text-base font-bold text-slate-900 flex items-center gap-1.5">
                    <i data-lucide="scan" class="w-4 h-4 text-slate-700"></i> Scanner Petugas
                </h1>
            </div>
            <div class="px-3.5 py-1.5 bg-emerald-50 text-emerald-800 rounded-[30px] text-xs font-bold border border-emerald-100">
                <?= htmlspecialchars($officer_nama) ?>
            </div>
        </header>

        <main class="p-5 space-y-4 flex-1 overflow-y-auto pb-20">
            <div class="p-4 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-sm space-y-2.5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500">Pilih Jenis Scan:</label>
                <div class="grid grid-cols-2 gap-3">
                    <button id="btnKeluar" onclick="setTipeScan('keluar')" class="py-3 px-4 rounded-2xl text-xs font-bold bg-indigo-900 text-white shadow-md">🚀 Keluar (Check-out)</button>
                    <button id="btnKembali" onclick="setTipeScan('kembali')" class="py-3 px-4 rounded-2xl text-xs font-bold bg-slate-100 text-slate-700">🏁 Kembali (Check-in)</button>
                </div>
            </div>

            <!-- Scan Mode Info Banner -->
            <div id="scan-mode-banner" class="p-3 bg-indigo-50 border border-indigo-200 rounded-2xl text-[11px] text-indigo-900 font-medium flex items-center gap-2">
                <span>🚀</span> <span id="scan-mode-text">Mode Aktif: <b>Waktu Perpulangan (Check-out Keluar Asrama)</b></span>
            </div>

            <!-- Status Geofencing Radius Sekolah -->
            <?php if ($geofence_enabled): ?>
            <div id="gps-status" class="p-3 bg-emerald-50 border border-emerald-200 rounded-2xl text-[11px] text-emerald-900 flex items-center justify-between">
                <span>📍 Radius Geofencing Lingkungan Sekolah</span>
                <span id="gps-indicator" class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </div>
            <?php else: ?>
            <div id="gps-status" class="p-3 bg-slate-50 border border-slate-200 rounded-2xl text-[11px] text-slate-700 flex items-center justify-between">
                <span>📍 Validasi Radius GPS: <b>Nonaktif</b> (Bebas Radius)</span>
                <span id="gps-indicator" class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>
            </div>
            <?php endif; ?>

            <div class="p-5 bg-white/90 backdrop-blur-lg rounded-3xl border border-white/80 shadow-md text-center space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700">Arahkan Kamera ke QR Code Santri</h2>
                <div id="reader" class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-900"></div>
                <p id="scan-status" class="text-xs text-slate-500 font-medium">Menunggu pemindaian...</p>
                
                <!-- Upload QR Image Feature -->
                <div class="pt-3 border-t border-slate-100 text-left">
                    <label class="block text-[11px] font-bold text-slate-600 mb-1">📁 Atau Upload Screenshot QR Code:</label>
                    <input type="file" id="qr-file-input" accept="image/*" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-xl p-1 bg-slate-50">
                </div>
            </div>

            <div id="result-card" class="hidden p-5 rounded-3xl border shadow-sm transition-all">
                <h3 id="result-title" class="font-bold text-sm mb-1"></h3>
                <p id="result-message" class="text-xs leading-relaxed"></p>
            </div>
        </main>

        <nav class="shrink-0 bg-white/95 backdrop-blur-md border-t border-slate-200/60 py-3 px-6 flex justify-around items-center z-40 rounded-t-[30px] shadow-lg">
            <a href="../kesiswaan/dashboard.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
            </a>
            <a href="scanner.php" class="flex flex-col items-center text-slate-900 text-xs font-bold gap-0.5">
                <i data-lucide="scan" class="w-5 h-5"></i> Scanner
            </a>
            <a href="history.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="clipboard-list" class="w-5 h-5"></i> Riwayat
            </a>
            <a href="../auth/login.php" class="flex flex-col items-center text-slate-400 hover:text-slate-900 text-xs font-medium gap-0.5">
                <i data-lucide="log-out" class="w-5 h-5"></i> Keluar
            </a>
        </nav>
    </div>

    <script>
        let currentTipeScan = 'keluar';
        const officerId = <?= $officer_id ?>;
        const geofenceEnabled = <?= $geofence_enabled ? 'true' : 'false' ?>;
        let currentLat = null, currentLng = null;

        function setTipeScan(tipe) {
            currentTipeScan = tipe;
            document.getElementById('btnKeluar').className = tipe === 'keluar' ? "py-3 px-4 rounded-2xl text-xs font-bold bg-indigo-900 text-white shadow-md" : "py-3 px-4 rounded-2xl text-xs font-bold bg-slate-100 text-slate-700";
            document.getElementById('btnKembali').className = tipe === 'kembali' ? "py-3 px-4 rounded-2xl text-xs font-bold bg-indigo-900 text-white shadow-md" : "py-3 px-4 rounded-2xl text-xs font-bold bg-slate-100 text-slate-700";
            
            const banner = document.getElementById('scan-mode-banner');
            const textEl = document.getElementById('scan-mode-text');
            if (tipe === 'keluar') {
                banner.className = "p-3 bg-indigo-50 border border-indigo-200 rounded-2xl text-[11px] text-indigo-900 font-medium flex items-center gap-2";
                textEl.innerHTML = 'Mode Aktif: <b>Waktu Perpulangan (Check-out Keluar Asrama)</b>';
            } else {
                banner.className = "p-3 bg-amber-50 border border-amber-200 rounded-2xl text-[11px] text-amber-900 font-medium flex items-center gap-2";
                textEl.innerHTML = 'Mode Aktif: <b>Waktu Kedatangan / Check-in (Kembali ke Asrama)</b>';
            }
        }

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                (pos) => { 
                    currentLat = pos.coords.latitude; 
                    currentLng = pos.coords.longitude; 
                    if (geofenceEnabled) {
                        const gpsEl = document.getElementById('gps-status');
                        gpsEl.innerHTML = `<span>📍 Radius GPS Aktif: Terhubung (${currentLat.toFixed(4)}, ${currentLng.toFixed(4)})</span><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>`;
                    }
                },
                (err) => { 
                    console.warn("GPS Notice: " + err.message); 
                    if (geofenceEnabled) {
                        const gpsEl = document.getElementById('gps-status');
                        gpsEl.innerHTML = `<span>⚠️ GPS Gagal/Ditolak: ${err.message}</span><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>`;
                    }
                }
            );
        }

        function onScanSuccess(decodedText) {
            document.getElementById('scan-status').innerText = "QR Code terdeteksi! Memproses...";
            try {
                const qrData = JSON.parse(decodedText);
                const nisn = qrData.nisn;

                if (!nisn) throw new Error("Format QR tidak valid.");

                fetch('../../api/scan.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        nisn: nisn, 
                        tipe_scan: currentTipeScan, 
                        security_user_id: officerId,
                        latitude: currentLat,
                        longitude: currentLng
                    })
                })
                .then(res => res.json())
                .then(data => {
                    const rc = document.getElementById('result-card');
                    rc.classList.remove('hidden');
                    if (data.status) {
                        rc.className = "p-5 rounded-3xl border border-emerald-200 bg-emerald-50/90 shadow-sm";
                        document.getElementById('result-title').className = "font-bold text-sm text-emerald-900 mb-1";
                        document.getElementById('result-title').innerText = "✅ " + data.message;
                        document.getElementById('result-message').innerText = `Santri: ${data.data.nama_santri} (${data.data.kelas})\nWaktu: ${data.data.waktu_tercatat}\nStatus Kedisiplinan: ${data.data.status_kedisiplinan.toUpperCase()}\nCatatan: ${data.data.catatan}`;
                    } else {
                        rc.className = "p-5 rounded-3xl border border-rose-200 bg-rose-50/90 shadow-sm";
                        document.getElementById('result-title').className = "font-bold text-sm text-rose-900 mb-1";
                        document.getElementById('result-title').innerText = "⚠️ Ditolak";
                        document.getElementById('result-message').innerText = data.message;
                    }
                    setTimeout(() => { document.getElementById('scan-status').innerText = "Arahkan kamera ke QR Code"; }, 4000);
                });
            } catch (e) {
                document.getElementById('scan-status').innerText = "QR Code tidak valid atau tidak dikenali.";
            }
        }

        const html5QrCode = new Html5Qrcode("reader");
        
        html5QrCode.start({ facingMode: "environment" }, { fps: 10, qrbox: { width: 250, height: 250 } }, onScanSuccess)
        .catch(err => {
            console.warn("Environment camera failed, trying user camera:", err);
            html5QrCode.start({ facingMode: "user" }, { fps: 10, qrbox: { width: 250, height: 250 } }, onScanSuccess)
            .catch(e => console.error("Camera start failed:", e));
        });

        // File upload handler with robust jsQR canvas padding & Html5Qrcode fallback
        document.getElementById('qr-file-input').addEventListener('change', e => {
            if (e.target.files.length === 0) return;
            const imageFile = e.target.files[0];
            document.getElementById('scan-status').innerText = "Memproses gambar QR...";

            const reader = new FileReader();
            reader.onload = function(event) {
                const img = new Image();
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');
                    const padding = 40; // Add 40px white quiet zone border
                    canvas.width = img.width + (padding * 2);
                    canvas.height = img.height + (padding * 2);
                    
                    // Fill white background (quiet zone)
                    ctx.fillStyle = "#FFFFFF";
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    
                    // Draw image centered with padding
                    ctx.drawImage(img, padding, padding);
                    
                    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height, {
                        inversionAttempts: "attemptBoth"
                    });
                    
                    if (code) {
                        onScanSuccess(code.data);
                    } else {
                        // Fallback to Html5Qrcode.scanFile if jsQR didn't catch it
                        Html5Qrcode.scanFile(imageFile, true)
                        .then(decodedText => {
                            onScanSuccess(decodedText);
                        })
                        .catch(err => {
                            document.getElementById('scan-status').innerText = "⚠️ Gagal membaca QR dari gambar. Pastikan gambar jelas dan memiliki batas putih.";
                        });
                    }
                };
                img.onerror = function() {
                    Html5Qrcode.scanFile(imageFile, true)
                    .then(decodedText => {
                        onScanSuccess(decodedText);
                    })
                    .catch(err => {
                        document.getElementById('scan-status').innerText = "⚠️ Gagal memuat file gambar.";
                    });
                };
                img.src = event.target.result;
            };
            reader.readAsDataURL(imageFile);
        });
    </script>
</body>
</html>
