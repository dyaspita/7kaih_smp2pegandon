<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../app/guru_logic/helper_guru.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'guru') {
    header('Location: ../login.php');
    exit;
}
$guru = guru_login($conn);

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function ambil(mysqli $conn, string $sql, string $tipe, ...$nilai): array {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($tipe, ...$nilai);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Guru dan kelas pada tahun ajaran aktif
$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);
$info = ambil($conn, "
    SELECT g.id_guru, g.nama_guru, k.id_kelas, k.nama_kelas
    FROM guru g
    LEFT JOIN (kelas k JOIN tahun_ajaran t
               ON t.id_tahun_ajaran = k.id_tahun_ajaran AND t.aktif = 1)
           ON k.id_guru = g.id_guru
    WHERE g.id_users = ?
    LIMIT 1
", 'i', $idUsers)[0] ?? [];

$id_guru    = (int) ($info['id_guru'] ?? 0);
$id_kelas   = (int) ($info['id_kelas'] ?? 0);
$nama_guru  = (string) ($info['nama_guru'] ?? 'Guru');
$nama_kelas = (string) ($info['nama_kelas'] ?? '-');

$_SESSION['csrf_guru'] ??= bin2hex(random_bytes(32));

// Proses validasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_jurnal = (int) ($_POST['id_jurnal'] ?? 0);
    $aksi      = (string) ($_POST['aksi'] ?? '');
    $catatan   = trim((string) ($_POST['umpan_balik'] ?? ''));

    if (!hash_equals($_SESSION['csrf_guru'], (string) ($_POST['csrf'] ?? ''))) {
        $pesan = 'Sesi tidak valid, silakan coba lagi.';
    } elseif (!in_array($aksi, ['valid', 'perlu_klarifikasi'], true)) {
        $pesan = 'Aksi tidak dikenal.';
    } elseif ($aksi === 'perlu_klarifikasi' && $catatan === '') {
        $pesan = 'Catatan wajib diisi untuk Perlu Klarifikasi.';
    } elseif (mb_strlen($catatan) > 255) {
        $pesan = 'Catatan maksimal 255 karakter.';
    } else {
        // Hanya jurnal siswa kelas sendiri, sudah disahkan ortu, dan belum valid
        $stmt = $conn->prepare("
            UPDATE jurnal_harian j
            JOIN siswa s ON s.id_siswa = j.id_siswa
            SET j.status_guru = ?, j.umpan_balik = NULLIF(?, ''),
                j.id_guru = ?, j.waktu_validasi = NOW()
            WHERE j.id_jurnal = ? AND s.id_kelas = ?
              AND j.status_ortu = 'disahkan' AND j.status_guru <> 'valid'
        ");
        $stmt->bind_param('ssiii', $aksi, $catatan, $id_guru, $id_jurnal, $id_kelas);
        $stmt->execute();
        $pesan = $stmt->affected_rows > 0 ? 'Validasi tersimpan.' : 'Jurnal tidak dapat divalidasi.';
    }

    $_SESSION['pesan_guru'] = $pesan;
    header('Location: monitoring_kelas.php?id=' . $id_jurnal);
    exit;
}

$pesan = $_SESSION['pesan_guru'] ?? '';
unset($_SESSION['pesan_guru']);

// Detail satu jurnal
$detail = null;
if (isset($_GET['id'])) {
    $detail = ambil($conn, "
        SELECT j.*, s.nama, s.nisn
        FROM jurnal_harian j
        JOIN siswa s ON s.id_siswa = j.id_siswa
        WHERE j.id_jurnal = ? AND s.id_kelas = ?
    ", 'ii', (int) $_GET['id'], $id_kelas)[0] ?? null;
}

$id_siswa = (int) ($detail['id_siswa'] ?? $_GET['siswa'] ?? 0);
$tanggal  = (string) ($_GET['tanggal'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}

if ($id_siswa > 0) {
    // Riwayat satu siswa
    $daftar = ambil($conn, "
        SELECT s.id_siswa, s.nisn, s.nama, j.id_jurnal, j.tanggal, j.status_ortu, j.status_guru
        FROM siswa s
        LEFT JOIN jurnal_harian j ON j.id_siswa = s.id_siswa
        WHERE s.id_siswa = ? AND s.id_kelas = ?
        ORDER BY j.tanggal DESC
    ", 'ii', $id_siswa, $id_kelas);
    $judul = 'Riwayat ' . ($daftar[0]['nama'] ?? 'Siswa');
} else {
    // Semua siswa pada satu tanggal
    $daftar = ambil($conn, "
        SELECT s.id_siswa, s.nisn, s.nama, j.id_jurnal, j.tanggal, j.status_ortu, j.status_guru
        FROM siswa s
        LEFT JOIN jurnal_harian j ON j.id_siswa = s.id_siswa AND j.tanggal = ?
        WHERE s.id_kelas = ? AND s.aktif = 1
        ORDER BY s.nama
    ", 'si', $tanggal, $id_kelas);
    $judul = 'Semua Siswa';
}

function status_jurnal(array $j): array {
    if (empty($j['id_jurnal']))              return ['Belum Mengisi', 'bg-gray-100 text-gray-600'];
    if ($j['status_ortu'] === 'ditolak')     return ['Ditolak Ortu', 'bg-red-100 text-red-700'];
    if ($j['status_ortu'] !== 'disahkan')    return ['Menunggu Ortu', 'bg-amber-100 text-amber-700'];
    if ($j['status_guru'] === 'valid')       return ['Valid', 'bg-emerald-100 text-emerald-700'];
    if ($j['status_guru'] === 'perlu_klarifikasi') return ['Perlu Klarifikasi', 'bg-orange-100 text-orange-700'];
    return ['Siap Divalidasi', 'bg-blue-100 text-blue-700'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Kelas - Portal 7KAIH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

<?php include 'sidebar_guru.php'; ?>
<div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

<div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
    <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center space-x-3 shadow-sm">
        <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark" aria-label="Buka menu">&#9776;</button>
        <div>
            <h1 class="text-base md:text-lg font-bold text-navy-dark">Monitoring Kelas <?= e($nama_kelas) ?></h1>
            <p class="text-xs text-gray-500"><?= e($nama_guru) ?></p>
        </div>
    </header>

    <main class="p-4 md:p-8 max-w-6xl mx-auto w-full space-y-6">
        <?php if ($pesan): ?>
            <div class="bg-blue-50 border border-blue-200 text-navy-dark text-sm p-3 rounded-xl"><?= e($pesan) ?></div>
        <?php endif; ?>

        <?php if ($detail): [$label, $warna] = status_jurnal($detail); ?>
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 space-y-3 text-sm">
            <h2 class="font-bold text-navy-dark"><?= e($detail['nama']) ?> &bull; <?= e(date('d/m/Y', strtotime($detail['tanggal']))) ?></h2>
            <span class="inline-block px-2.5 py-1 rounded-md text-xs font-semibold <?= $warna ?>"><?= $label ?></span>
            <p class="text-xs text-gray-500">Diisi: <?= e($detail['waktu_pengisian']) ?> &bull; Catatan ortu: <?= e($detail['catatan_ortu'] ?: '-') ?></p>

            <?php
            $kebiasaan = ambil($conn, "
                SELECT kb.nama_kebiasaan, d.terlaksana, d.sholat, d.jam, d.keterangan
                FROM kebiasaan kb
                LEFT JOIN jurnal_detail d
                       ON d.id_kebiasaan = kb.id_kebiasaan AND d.id_jurnal = ?
                ORDER BY kb.urutan
            ", 'i', (int) $detail['id_jurnal']);
            ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <tr class="border-b border-gray-200 text-gray-500">
                        <th class="py-2">Kebiasaan</th><th>Terlaksana</th><th>Jam</th><th>Keterangan</th>
                    </tr>
                    <?php foreach ($kebiasaan as $k): ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-2 font-semibold"><?= e($k['nama_kebiasaan']) ?></td>
                        <td><?= $k['terlaksana'] ? '<span class="text-emerald-600 font-semibold">Ya</span>' : '<span class="text-red-600">Tidak</span>' ?></td>
                        <td><?= $k['jam'] ? e(substr($k['jam'], 0, 5)) : '-' ?></td>
                        <td>
                            <?php if ($k['sholat']): ?>Sholat: <?= e(ucwords(str_replace(',', ', ', $k['sholat']))) ?><br><?php endif; ?>
                            <?= e($k['keterangan'] ?: '-') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <?php if ($detail['status_ortu'] === 'disahkan' && $detail['status_guru'] !== 'valid'): ?>
            <form method="post" class="space-y-3">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_guru']) ?>">
                <input type="hidden" name="id_jurnal" value="<?= (int) $detail['id_jurnal'] ?>">
                <textarea name="umpan_balik" maxlength="255" rows="3" class="w-full border border-gray-300 rounded-xl p-3" placeholder="Umpan balik (wajib jika perlu klarifikasi)"><?= e($detail['umpan_balik']) ?></textarea>
                <button name="aksi" value="valid" class="px-4 py-2 bg-primary-blue text-white font-semibold rounded-lg">Valid</button>
                <button name="aksi" value="perlu_klarifikasi" class="px-4 py-2 bg-amber-500 text-white font-semibold rounded-lg">Perlu Klarifikasi</button>
            </form>
            <?php else: ?>
                <p class="text-xs text-gray-500">Umpan balik: <?= e($detail['umpan_balik'] ?: '-') ?></p>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
            <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                <h3 class="text-sm font-bold text-navy-dark uppercase"><?= e($judul) ?></h3>
                <?php if ($id_siswa > 0): ?>
                    <a href="monitoring_kelas.php" class="text-xs font-semibold text-navy-dark">&larr; Semua siswa</a>
                <?php else: ?>
                    <form method="get">
                        <input type="date" name="tanggal" value="<?= e($tanggal) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-2 py-1 text-xs">
                    </form>
                <?php endif; ?>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <tr class="border-b border-gray-200 text-gray-500">
                        <th class="pb-3">NISN</th><th class="pb-3">Nama</th><th class="pb-3">Tanggal</th><th class="pb-3">Status</th><th class="pb-3 text-right">Aksi</th>
                    </tr>
                    <?php if (!$daftar): ?>
                        <tr><td colspan="5" class="py-6 text-center text-gray-400">Tidak ada data.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($daftar as $j): [$label, $warna] = status_jurnal($j); ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-3"><?= e($j['nisn']) ?></td>
                        <td class="py-3 font-semibold"><a class="text-navy-dark hover:underline" href="?siswa=<?= (int) $j['id_siswa'] ?>"><?= e($j['nama']) ?></a></td>
                        <td class="py-3"><?= $j['tanggal'] ? e(date('d/m/Y', strtotime($j['tanggal']))) : '-' ?></td>
                        <td class="py-3"><span class="px-2 py-1 rounded-md font-semibold <?= $warna ?>"><?= $label ?></span></td>
                        <td class="py-3 text-right">
                            <?php if ($j['id_jurnal']): ?>
                                <a href="?id=<?= (int) $j['id_jurnal'] ?>" class="px-3 py-1.5 bg-primary-blue text-white font-semibold rounded-lg">Lihat</a>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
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