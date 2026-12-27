<?php
session_start();
require_once __DIR__ . '/config/db.php';
$page_title = 'Portal Santri - Altarkhis';
$target = isset($_SESSION['user_id']) ? 'pages/student/dashboard.php' : 'pages/auth/login.php';

$pdo = AltarkhisDB::getInstance();

$perizinan = null;
$periode_aktif = null;
$latest_log = null;

try {
    if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'siswa') {
        $stmt_p = $pdo->prepare("
            SELECT p.*, per.nama_kegiatan, per.jenis as periode_jenis, per.status as periode_status 
            FROM altarkhis_perizinan p
            JOIN altarkhis_periode per ON p.periode_id = per.id
            WHERE p.siswa_user_id = ?
            ORDER BY p.id DESC LIMIT 1
        ");
        $stmt_p->execute([$_SESSION['user_id']]);
        $perizinan = $stmt_p->fetch();
    }

    if (!$perizinan) {
        $stmt_per = $pdo->query("SELECT * FROM altarkhis_periode WHERE status = 'aktif' ORDER BY id DESC LIMIT 1");
        $periode_aktif = $stmt_per->fetch();
        if (!$periode_aktif) {
            $stmt_per2 = $pdo->query("SELECT * FROM altarkhis_periode ORDER BY id DESC LIMIT 1");
            $periode_aktif = $stmt_per2->fetch();
        }
    }

    if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'siswa') {
        $stmt_log = $pdo->prepare("
            SELECT l.*, per.nama_kegiatan 
            FROM altarkhis_log_gerbang l
            JOIN altarkhis_perizinan p ON l.perizinan_id = p.id
            JOIN altarkhis_periode per ON p.periode_id = per.id
            WHERE p.siswa_user_id = ?
            ORDER BY l.id DESC LIMIT 1
        ");
        $stmt_log->execute([$_SESSION['user_id']]);
        $latest_log = $stmt_log->fetch();
    } else {
        $stmt_log = $pdo->query("
            SELECT l.*, u.nama_lengkap, per.nama_kegiatan 
            FROM altarkhis_log_gerbang l
            JOIN altarkhis_perizinan p ON l.perizinan_id = p.id
            JOIN users u ON p.siswa_user_id = u.id
            JOIN altarkhis_periode per ON p.periode_id = per.id
            ORDER BY l.id DESC LIMIT 1
        ");
        $latest_log = $stmt_log->fetch();
    }
} catch (\Throwable $e) {}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto w-full px-4 py-6 flex-1 flex flex-col gap-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full overflow-hidden border-2 border-white shadow-sm">
                <img src="data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20128%20128%22%20fill%3D%22none%22%20shape-rendering%3D%22auto%22%20aria-hidden%3D%22true%22%3E%3C!--%20Generated%20by%20DiceBear%20(https%3A%2F%2Fwww.dicebear.com)%20--%3E%3Cmetadata%20xmlns%3Ardf%3D%22http%3A%2F%2Fwww.w3.org%2F1999%2F02%2F22-rdf-syntax-ns%23%22%20xmlns%3Axsi%3D%22http%3A%2F%2Fwww.w3.org%2F2001%2FXMLSchema-instance%22%20xmlns%3Adc%3D%22http%3A%2F%2Fpurl.org%2Fdc%2Felements%2F1.1%2F%22%20xmlns%3Adcterms%3D%22http%3A%2F%2Fpurl.org%2Fdc%2Fterms%2F%22%3E%3Crdf%3ARDF%3E%3Crdf%3ADescription%3E%3Cdc%3Atitle%3EVoxel%20Bot%3C%2Fdc%3Atitle%3E%3Cdc%3Acreator%3EDiceBear%3C%2Fdc%3Acreator%3E%3Cdc%3Asource%20xsi%3Atype%3D%22dcterms%3AURI%22%3Ehttps%3A%2F%2Fwww.dicebear.com%3C%2Fdc%3Asource%3E%3Cdcterms%3Alicense%20xsi%3Atype%3D%22dcterms%3AURI%22%3Ehttps%3A%2F%2Fcreativecommons.org%2Fpublicdomain%2Fzero%2F1.0%2F%3C%2Fdcterms%3Alicense%3E%3Cdc%3Arights%3E%E2%80%9CVoxel%20Bot%E2%80%9D%20(https%3A%2F%2Fwww.dicebear.com)%20by%20%E2%80%9CDiceBear%E2%80%9D%2C%20licensed%20under%20%E2%80%9CCC0%201.0%E2%80%9D%20(https%3A%2F%2Fcreativecommons.org%2Fpublicdomain%2Fzero%2F1.0%2F)%3C%2Fdc%3Arights%3E%3C%2Frdf%3ADescription%3E%3C%2Frdf%3ARDF%3E%3C%2Fmetadata%3E%3Cdefs%3E%3Cg%20id%3D%22chest-vents-a8b5f8f6%22%3E%3Cpath%20d%3D%22M47%2088.6h25v2.5H47zm0%205h25v2.5H47zm0%205h25v2.5H47z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.3%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22eyes-round-a8b5f8f6%22%3E%3Cpath%20d%3D%22M12.5%202.5h5V5H20v5h-2.5v2.5h-5V10H10V5h2.5z%22%20fill%3D%22%23e599f7%22%2F%3E%3Cpath%20d%3D%22M12.5%205h5v5h-5z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.92%22%2F%3E%3Cpath%20d%3D%22M42.5%202.5h5V5H50v5h-2.5v2.5h-5V10H40V5h2.5z%22%20fill%3D%22%23e599f7%22%2F%3E%3Cpath%20d%3D%22M42.5%205h5v5h-5z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.92%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22mouth-line-a8b5f8f6%22%3E%3Cpath%20d%3D%22M22.5%202.5h15V5h-15z%22%20fill%3D%22%23e599f7%22%2F%3E%3C%2Fg%3E%3Cg%20id%3D%22top-fin-a8b5f8f6%22%3E%3Cpath%20d%3D%22M53.5%2029.4h10v2h-10z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.16%22%2F%3E%3Cpath%20d%3D%22M53.5%2016.9h10v12.5h-10zm0%200h10L74%208.5H64zm10%200L74%208.5V21l-10.5%208.4z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M53.5%2016.9h10L74%208.5H64z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22M63.5%2016.9%2074%208.5V21l-10.5%208.4z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3C%2Fg%3E%3CclipPath%20id%3D%22clip-a8b5f8f6%22%3E%3Crect%20width%3D%22128%22%20height%3D%22128%22%20rx%3D%220%22%20ry%3D%220%22%2F%3E%3C%2FclipPath%3E%3Cstyle%3E%40media%20(prefers-reduced-motion%3Ano-preference)%7B%40keyframes%20dbk-b9a57ece-0%7B0%25%7Bopacity%3A1%7D92%25%7Bopacity%3A1%7D94%25%7Bopacity%3A0%7D98%25%7Bopacity%3A0%7D100%25%7Bopacity%3A1%7D%7D%40keyframes%20dbk-b9a57ece-1%7B0%25%7Btransform%3AtranslateY(0px)%7D86.9%25%7Btransform%3AtranslateY(0px)%7D87%25%7Btransform%3AtranslateY(-2.5px)%7D94.9%25%7Btransform%3AtranslateY(-2.5px)%7D95%25%7Btransform%3AtranslateY(0px)%7D100%25%7Btransform%3AtranslateY(0px)%7D%7D%40keyframes%20dbk-b9a57ece-2%7B0%25%7Btransform%3AtranslateY(0px)%7D85.9%25%7Btransform%3AtranslateY(0px)%7D86%25%7Btransform%3AtranslateY(-2.5px)%7D95.9%25%7Btransform%3AtranslateY(-2.5px)%7D96%25%7Btransform%3AtranslateY(0px)%7D100%25%7Btransform%3AtranslateY(0px)%7D%7D.dba-b9a57ece-0%7Banimation%3A4.5s%20linear%200s%20infinite%20normal%20none%20dbk-b9a57ece-0%7D.dba-b9a57ece-1%7Banimation%3A7s%20linear%200s%20infinite%20normal%20none%20dbk-b9a57ece-1%7D.dba-b9a57ece-2%7Banimation%3A7s%20linear%200s%20infinite%20normal%20none%20dbk-b9a57ece-2%7D%7D%3C%2Fstyle%3E%3C%2Fdefs%3E%3Cg%20clip-path%3D%22url(%23clip-a8b5f8f6)%22%3E%3Crect%20width%3D%22128%22%20height%3D%22128%22%20fill%3D%22%23d1d4f9%22%2F%3E%3Cpath%20d%3D%22M33%20124.8h50l10.5-8.4h-50z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.08%22%2F%3E%3Cpath%20d%3D%22M36%20119.4h20v5H36zm0%200h20l8.5-6.8h-20zm20%200%208.5-6.8v5l-8.5%206.8z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M36%20119.4h20l8.5-6.8h-20z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m56%20119.4%208.5-6.8v5l-8.5%206.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M61%20119.4h20v5H61zm0%200h20l8.5-6.8h-20zm20%200%208.5-6.8v5l-8.5%206.8z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M61%20119.4h20l8.5-6.8h-20z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m81%20119.4%208.5-6.8v5l-8.5%206.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M44.5%20101.1h10v17.5h-10zm0%200h10l7-5.6h-10zm10%200%207-5.6V113l-7%205.6z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M44.5%20101.1h10l7-5.6h-10z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m54.5%20101.1%207-5.6V113l-7%205.6z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M64.5%20101.1h10v17.5h-10zm0%200h10l7-5.6h-10zm10%200%207-5.6V113l-7%205.6z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M64.5%20101.1h10l7-5.6h-10z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m74.5%20101.1%207-5.6V113l-7%205.6z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cg%20class%3D%22dba-b9a57ece-2%22%3E%3Cg%3E%3Cpath%20d%3D%22M64.5%20106.1h10v2h-10z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.16%22%2F%3E%3Cpath%20d%3D%22M32.5%20105.7H35v7.5h-2.5zm0%200H35l6-4.8h-2.5zm2.5%200%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M32.5%20105.7H35l6-4.8h-2.5z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m35%20105.7%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M37.5%20105.7H40v7.5h-2.5zm0%200H40l6-4.8h-2.5zm2.5%200%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M37.5%20105.7H40l6-4.8h-2.5z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m40%20105.7%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M39.5%20106.1h.5v2h-.5z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.16%22%2F%3E%3Cpath%20d%3D%22M32.5%2085.7H40v20h-7.5zm0%200H40l6-4.8h-7.5z%22%20fill%3D%22%23aeb8c2%22%2F%3E%3Cpath%20d%3D%22M32.5%2085.7H40l6-4.8h-7.5z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22M32.5%2085.7H40v20h-7.5z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.08%22%2F%3E%3Cpath%20d%3D%22M32.5%2085.7H40l6-4.8h-7.5z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.2%22%2F%3E%3Cpath%20d%3D%22M44.5%20106.1h10v2h-10z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.16%22%2F%3E%3Cpath%20d%3D%22M39.5%2083.6h40v22.5h-40zm0%200h40l7-5.6h-40zm40%200%207-5.6v22.5l-7%205.6z%22%20fill%3D%22%23aeb8c2%22%2F%3E%3Cpath%20d%3D%22M39.5%2083.6h40l7-5.6h-40z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m79.5%2083.6%207-5.6v22.5l-7%205.6z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M39.5%2083.6h40l7-5.6h-40z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.2%22%2F%3E%3Cpath%20d%3D%22M80%20105.7h2.5v7.5H80zm0%200h2.5l6-4.8H86zm2.5%200%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M80%20105.7h2.5l6-4.8H86z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m82.5%20105.7%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M85%20105.7h2.5v7.5H85zm0%200h2.5l6-4.8H91zm2.5%200%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M85%20105.7h2.5l6-4.8H91z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m87.5%20105.7%206-4.8v7.5l-6%204.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M80%2085.7h7.5v20H80zm0%200h7.5l6-4.8H86zm7.5%200%206-4.8v20l-6%204.8z%22%20fill%3D%22%23aeb8c2%22%2F%3E%3Cpath%20d%3D%22M80%2085.7h7.5l6-4.8H86z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m87.5%2085.7%206-4.8v20l-6%204.8z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M80%2085.7h7.5v20H80z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.08%22%2F%3E%3Cpath%20d%3D%22M80%2085.7h7.5l6-4.8H86z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.2%22%2F%3E%3Cuse%20href%3D%22%23chest-vents-a8b5f8f6%22%20data-dicebear-component%3D%22chest%22%2F%3E%3Cpath%20d%3D%22M54.5%2071.6h15v10h-15zm0%200h15l4-3.2h-15zm15%200%204-3.2v10l-4%203.2z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M54.5%2071.6h15l4-3.2h-15z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m69.5%2071.6%204-3.2v10l-4%203.2z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cg%20class%3D%22dba-b9a57ece-1%22%3E%3Cg%3E%3Cpath%20d%3D%22M28%2050.3h2.5v10H28zm0%200h2.5l4-3.2H32z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M28%2050.3h2.5l4-3.2H32z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22M29%2029h60v50H29zm0%200h60l10-8H39zm60%200%2010-8v50l-10%208z%22%20fill%3D%22%23aeb8c2%22%2F%3E%3Cpath%20d%3D%22M29%2029h60l10-8H39z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m89%2029%2010-8v50l-10%208z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cpath%20d%3D%22M36.5%2036.5h45V39H84v32.5h-2.5V74h-45v-2.5H34V39h2.5z%22%20fill%3D%22%231a1430%22%2F%3E%3Cpath%20d%3D%22M90.5%2050.3H93v10h-2.5zm0%200H93l4-3.2h-2.5zm2.5%200%204-3.2v10l-4%203.2z%22%20fill%3D%22%237a4a2d%22%2F%3E%3Cpath%20d%3D%22M90.5%2050.3H93l4-3.2h-2.5z%22%20fill%3D%22%23ffffff%22%20fill-opacity%3D%22.38%22%2F%3E%3Cpath%20d%3D%22m93%2050.3%204-3.2v10l-4%203.2z%22%20fill%3D%22%23000000%22%20fill-opacity%3D%22.24%22%2F%3E%3Cg%20class%3D%22dba-b9a57ece-0%22%3E%3Cuse%20transform%3D%22translate(29%2044)%22%20href%3D%22%23eyes-round-a8b5f8f6%22%20data-dicebear-component%3D%22eyes%22%2F%3E%3C%2Fg%3E%3Cuse%20transform%3D%22translate(29%2064)%22%20href%3D%22%23mouth-line-a8b5f8f6%22%20data-dicebear-component%3D%22mouth%22%2F%3E%3Cuse%20href%3D%22%23top-fin-a8b5f8f6%22%20data-dicebear-component%3D%22top%22%2F%3E%3C%2Fg%3E%3C%2Fg%3E%3C%2Fg%3E%3C%2Fg%3E%3C%2Fg%3E%3C%2Fsvg%3E"
                    alt="Avatar" class="w-full h-full object-cover">
                <!-- <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80" alt="Avatar" class="w-full h-full object-cover"> -->
            </div>
            <div>
                <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider">Altarkhis IHBS</span>
                <h1 class="text-base font-bold text-slate-900">Portal Santri</h1>
            </div>
        </div>
        <a href="<?= $target ?>"
            class="w-10 h-10 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-700 hover:bg-slate-50 transition"
            title="Masuk">
            <i data-lucide="bell" class="w-5 h-5"></i>
        </a>
    </div>

    <!-- Card Status Perizinan / Periode -->
    <div
        class="bg-gradient-to-br from-slate-900 via-slate-800 to-zinc-950 text-white rounded-[32px] p-6 shadow-xl relative overflow-hidden">
        <div class="flex justify-between items-start mb-6">
            <div>
                <span class="text-xs text-slate-400 font-medium">Status Perizinan</span>
                <h2 class="text-xl font-bold mt-1">
                    <?= e($perizinan['nama_kegiatan'] ?? ($periode_aktif['nama_kegiatan'] ?? 'Belum ada periode aktif')) ?>
                </h2>
            </div>
            <?php if ($perizinan): ?>
            <?php if (in_array($perizinan['status'], ['approved_kesiswaan', 'approved_musyrif'])): ?>
            <span
                class="px-3 py-1 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 rounded-[30px] text-xs font-semibold flex items-center gap-1.5">
                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Disetujui
            </span>
            <?php elseif ($perizinan['status'] === 'pending'): ?>
            <span
                class="px-3 py-1 bg-amber-500/20 text-amber-400 border border-amber-500/30 rounded-[30px] text-xs font-semibold flex items-center gap-1.5">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i> Menunggu
            </span>
            <?php else: ?>
            <span
                class="px-3 py-1 bg-rose-500/20 text-rose-400 border border-rose-500/30 rounded-[30px] text-xs font-semibold flex items-center gap-1.5">
                <i data-lucide="x-circle" class="w-3.5 h-3.5"></i> <?= ucfirst($perizinan['status']) ?>
            </span>
            <?php endif; ?>
            <?php else: ?>
            <span
                class="px-3 py-1 bg-sky-500/20 text-sky-400 border border-sky-500/30 rounded-[30px] text-xs font-semibold flex items-center gap-1.5">
                <i data-lucide="calendar" class="w-3.5 h-3.5"></i> Terbuka
            </span>
            <?php endif; ?>
        </div>
        <div class="flex items-center justify-between pt-4 border-t border-slate-700/60 text-sm">
            <div>
                <span class="text-xs text-slate-400 block">Periode</span>
                <span class="font-semibold text-slate-200">
                    <?= e($periode_aktif['nama_kegiatan'] ?? ($perizinan['nama_kegiatan'] ?? 'Reguler')) ?>
                </span>
            </div>
            <div class="text-right">
                <span class="text-xs text-slate-400 block">Tiket QR</span>
                <span class="font-mono font-bold text-emerald-400">
                    <?= $perizinan ? '#QR_' . $perizinan['id'] : '#QR_ALT' ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Menu Grid -->
    <div class="grid grid-cols-4 gap-3 text-center">
        <a href="<?= $target ?>" class="flex flex-col items-center gap-2 group">
            <div
                class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="file-text" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Ajukan</span>
        </a>
        <a href="<?= $target ?>" class="flex flex-col items-center gap-2 group">
            <div
                class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="qr-code" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Tiket QR</span>
        </a>
        <a href="pages/officer/history.php" class="flex flex-col items-center gap-2 group">
            <div
                class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="history" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Riwayat</span>
        </a>
        <a href="pages/auth/login.php" class="flex flex-col items-center gap-2 group">
            <div
                class="w-14 h-14 rounded-[30px] bg-white shadow-sm border border-slate-200/60 flex items-center justify-center text-slate-800 group-hover:bg-slate-900 group-hover:text-white transition">
                <i data-lucide="user" class="w-6 h-6"></i>
            </div>
            <span class="text-xs font-medium text-slate-700">Profil</span>
        </a>
    </div>

    <!-- Riwayat Aktivitas Gerbang Real-time -->
    <div class="bg-white rounded-[28px] p-5 shadow-sm border border-slate-200/60">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-900 text-sm">Riwayat Aktivitas</h3>
            <a href="pages/officer/history.php" class="text-xs font-semibold text-emerald-600 hover:underline">Semua</a>
        </div>
        <div class="space-y-3">
            <?php if ($latest_log): ?>
            <div class="flex items-center justify-between p-3 rounded-[20px] bg-slate-50 border border-slate-100">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                        <i data-lucide="<?= ($latest_log['tipe_scan'] ?? '') === 'keluar' ? 'log-out' : 'log-in' ?>"
                            class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-slate-800">
                            <?= ($latest_log['tipe_scan'] ?? '') === 'keluar' ? 'Keluar Gerbang' : 'Masuk Asrama' ?>
                            <?php if (isset($latest_log['nama_lengkap'])): ?>
                            <span class="text-slate-500 font-normal">(<?= e($latest_log['nama_lengkap']) ?>)</span>
                            <?php endif; ?>
                        </h4>
                        <span class="text-[10px] text-slate-500">
                            <?= date('d M Y, H:i', strtotime($latest_log['waktu_scan'])) ?> WIB
                        </span>
                    </div>
                </div>
                <span class="text-xs font-bold text-emerald-600">
                    <?= ucfirst(str_replace('_', ' ', $latest_log['status_kedisiplinan'] ?? 'Sukses')) ?>
                </span>
            </div>
            <?php else: ?>
            <div class="text-center py-6 text-slate-400 text-xs">
                <i data-lucide="info" class="w-6 h-6 mx-auto mb-2 opacity-50"></i>
                Belum ada riwayat scan gerbang tercatat di database.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <a href="<?= $target ?>"
        class="w-full py-4 px-6 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-[30px] shadow-lg flex items-center justify-center gap-2 transition mb-8">
        <i data-lucide="plus-circle" class="w-5 h-5"></i> Ajukan Perizinan Baru
    </a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>