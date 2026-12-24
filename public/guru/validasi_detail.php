<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'guru') {
    header('Location: ../login.php');
    exit;
}

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$idUsers   = (int) ($_SESSION['user']['id_users'] ?? 0);
$id_jurnal = (int) ($_POST['id_jurnal'] ?? $_GET['id'] ?? 0);

// Hanya jurnal siswa di kelas saya (tahun ajaran aktif) yang sudah disahkan ortu
$stmt = $conn->prepare("
    SELECT g.id_guru, g.nama_guru, s.nama, s.nisn, j.tanggal, j.status_guru, j.umpan_balik
    FROM jurnal_harian j
    JOIN siswa s ON s.id_siswa = j.id_siswa
    JOIN kelas k ON k.id_kelas = s.id_kelas
    JOIN tahun_ajaran t ON t.id_tahun_ajaran = k.id_tahun_ajaran AND t.aktif = 1
    JOIN guru g ON g.id_guru = k.id_guru
    WHERE j.id_jurnal = ? AND g.id_users = ? AND j.status_ortu = 'disahkan'
    LIMIT 1");
$stmt->bind_param('ii', $id_jurnal, $idUsers);
$stmt->execute();
$jurnal = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$jurnal) {
    header('Location: beranda_guru.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $jurnal['status_guru'] !== 'valid') {
    $aksi    = $_POST['aksi'] ?? '';
    $catatan = mb_substr(trim($_POST['umpan_balik'] ?? ''), 0, 255);

    if (!in_array($aksi, ['valid', 'perlu_klarifikasi'], true)) {
        $error = 'Aksi tidak dikenal.';
    } elseif ($aksi === 'perlu_klarifikasi' && $catatan === '') {
        $error = 'Catatan wajib diisi untuk Perlu Klarifikasi.';
    } else {
        $isi     = $catatan !== '' ? $catatan : null;
        $waktu   = date('Y-m-d H:i:s');
        $id_guru = (int) $jurnal['id_guru'];
        $stmt = $conn->prepare("UPDATE jurnal_harian SET status_guru = ?, umpan_balik = ?, id_guru = ?, waktu_validasi = ?
                                WHERE id_jurnal = ? AND status_ortu = 'disahkan' AND status_guru <> 'valid'");
        $stmt->bind_param('ssisi', $aksi, $isi, $id_guru, $waktu, $id_jurnal);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_success'] = 'Validasi tersimpan.';
        header('Location: validasi_detail.php?id=' . $id_jurnal);
        exit;
    }
}

$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$nama_kebiasaan = [1 => 'Bangun Pagi', 'Beribadah', 'Berolahraga', 'Makan Sehat & Bergizi', 'Gemar Belajar', 'Bermasyarakat', 'Tidur Cepat'];

$stmt = $conn->prepare("SELECT id_kebiasaan, terlaksana, jam, keterangan, sholat FROM jurnal_detail WHERE id_jurnal = ? ORDER BY id_kebiasaan");
$stmt->bind_param('i', $id_jurnal);
$stmt->execute();
$detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$label_status = ['belum' => 'Belum divalidasi', 'valid' => 'Valid', 'perlu_klarifikasi' => 'Perlu Klarifikasi'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Jurnal - Portal 7KAIH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-navy-dark { background-color: #0D47A1; }
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
        .bg-pale-blue { background-color: #E3F2FD; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">
    <?php include __DIR__ . '/sidebar_guru.php'; ?>
    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center space-x-3 shadow-sm">
            <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark">&#9776;</button>
            <div>
                <h1 class="text-lg font-bold text-navy-dark">Validasi Jurnal</h1>
                <p class="text-xs text-gray-500"><?= e($jurnal['nama']) ?> &bull; NISN <?= e($jurnal['nisn']) ?> &bull; <?= e(date('d/m/Y', strtotime($jurnal['tanggal']))) ?></p>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-4xl mx-auto w-full space-y-4">
            <a href="beranda_guru.php" class="text-xs font-semibold text-navy-dark">&larr; Kembali</a>
            <?php if ($sukses): ?><div class="px-4 py-3 rounded-xl bg-emerald-50 text-emerald-800 text-sm"><?= e($sukses) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="px-4 py-3 rounded-xl bg-red-50 text-red-600 text-sm"><?= e($error) ?></div><?php endif; ?>

            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm divide-y divide-gray-100">
                <?php foreach ($detail as $d):
                    $sholat = array_filter(explode(',', (string) $d['sholat'])); ?>
                    <div class="p-4 flex justify-between gap-3">
                        <div class="text-sm">
                            <p class="font-bold text-gray-800"><?= e($nama_kebiasaan[(int) $d['id_kebiasaan']] ?? '-') ?></p>
                            <?php if ((int) $d['id_kebiasaan'] === 2): ?>
                                <p class="text-xs text-navy-dark">Sholat <?= count($sholat) ?>/5<?= $sholat ? ': ' . e(ucwords(implode(', ', $sholat))) : '' ?></p>
                            <?php endif; ?>
                            <?php if ($d['jam']): ?><p class="text-xs text-gray-500">Jam <?= e(substr($d['jam'], 0, 5)) ?></p><?php endif; ?>
                            <p class="text-xs text-gray-500"><?= e($d['keterangan'] ?: '-') ?></p>
                        </div>
                        <span class="self-start px-2.5 py-1 rounded-md text-xs font-semibold <?= $d['terlaksana'] ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' ?>"><?= $d['terlaksana'] ? 'Terlaksana' : 'Tidak' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-gray-200 shadow-sm">
                <p class="text-sm mb-3">Status: <strong class="text-navy-dark"><?= e($label_status[$jurnal['status_guru']] ?? '-') ?></strong></p>
                <?php if ($jurnal['status_guru'] === 'valid'): ?>
                    <p class="text-sm text-gray-600">Catatan: <?= e($jurnal['umpan_balik'] ?: '-') ?></p>
                <?php else: ?>
                    <form method="POST" action="validasi_detail.php">
                        <input type="hidden" name="id_jurnal" value="<?= $id_jurnal ?>">
                        <label class="block text-xs font-semibold text-gray-600 mb-1">CATATAN GURU (wajib untuk klarifikasi)</label>
                        <textarea name="umpan_balik" maxlength="255" rows="3" class="w-full p-3 bg-gray-50 border border-gray-200 rounded-xl text-sm mb-3"><?= e($_POST['umpan_balik'] ?? $jurnal['umpan_balik']) ?></textarea>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <button name="aksi" value="valid" class="flex-1 py-3 rounded-xl bg-navy-dark text-white text-sm font-semibold">Valid</button>
                            <button name="aksi" value="perlu_klarifikasi" class="flex-1 py-3 rounded-xl bg-amber-500 text-white text-sm font-semibold">Perlu Klarifikasi</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
            document.getElementById('sidebar-backdrop')?.classList.toggle('hidden');
        }
    </script>
</body>
</html>