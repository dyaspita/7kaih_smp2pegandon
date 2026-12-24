<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../app/guru_logic/helper_guru.php';

$guru = guru_login($conn);
$id_guru = (int) ($guru['id_guru'] ?? 0);
$nama_guru = (string) ($guru['nama_guru'] ?? 'Guru');

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'guru') {
    header('Location: ../login.php');
    exit;
}

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$idUsers      = (int) ($_SESSION['user']['id_users'] ?? 0);
$nama_guru    = (string) ($_SESSION['user']['nama'] ?? 'Guru');
$nip_guru     = (string) ($_SESSION['user']['username'] ?? '-');
$kelas_binaan = '-';
$tahun_ajaran = '-';
$id_kelas     = 0;
$hari_ini     = date('Y-m-d');
$statistik    = ['belum' => 0, 'menunggu_ortu' => 0, 'siap_guru' => 0, 'selesai' => 0];
$perlu_validasi = [];

// Identitas guru dan kelas pada tahun ajaran aktif
$stmt = $conn->prepare("
    SELECT g.nama_guru, g.nip, k.id_kelas, k.nama_kelas, t.nama_tahun_ajaran
    FROM guru g
    LEFT JOIN (kelas k JOIN tahun_ajaran t
               ON t.id_tahun_ajaran = k.id_tahun_ajaran AND t.aktif = 1)
           ON k.id_guru = g.id_guru
    WHERE g.id_users = ?
    LIMIT 1
");
$stmt->bind_param('i', $idUsers);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) {
    $nama_guru    = $row['nama_guru'] ?: $nama_guru;
    $nip_guru     = $row['nip'] ?: $nip_guru;
    $kelas_binaan = $row['nama_kelas'] ?: '-';
    $tahun_ajaran = $row['nama_tahun_ajaran'] ?: '-';
    $id_kelas     = (int) $row['id_kelas'];
}

if ($id_kelas > 0) {
    // Statistik jurnal hari ini
    $stmt = $conn->prepare("
        SELECT
            SUM(j.id_jurnal IS NULL) AS belum,
            SUM(j.status_ortu IN ('belum','ditolak')) AS menunggu_ortu,
            SUM(j.status_ortu = 'disahkan' AND j.status_guru <> 'valid') AS siap_guru,
            SUM(j.status_ortu = 'disahkan' AND j.status_guru = 'valid') AS selesai
        FROM siswa s
        LEFT JOIN jurnal_harian j ON j.id_siswa = s.id_siswa AND j.tanggal = ?
        WHERE s.id_kelas = ? AND s.aktif = 1
    ");
    $stmt->bind_param('si', $hari_ini, $id_kelas);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    foreach ($statistik as $key => $nilai) {
        $statistik[$key] = (int) ($row[$key] ?? 0);
    }

    // Semua tanggal: sudah disahkan ortu, belum divalidasi guru
    $stmt = $conn->prepare("
        SELECT j.id_jurnal, j.tanggal, s.nisn, s.nama
        FROM jurnal_harian j
        JOIN siswa s ON s.id_siswa = j.id_siswa
        WHERE s.id_kelas = ? AND s.aktif = 1
          AND j.status_ortu = 'disahkan' AND j.status_guru <> 'valid'
        ORDER BY j.tanggal DESC, s.nama
    ");
    $stmt->bind_param('i', $id_kelas);
    $stmt->execute();
    $perlu_validasi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$inisial_guru = strtoupper(substr($nama_guru !== '' ? $nama_guru : 'G', 0, 1));

$kartu = [
    ['belum',         'Belum Mengisi',          'bg-gray-50 border-gray-200',       'text-gray-700'],
    ['menunggu_ortu', 'Menunggu Validasi Ortu', 'bg-amber-50 border-amber-200',     'text-amber-600'],
    ['siap_guru',     'Siap Divalidasi Guru',   'bg-blue-50 border-light-blue',     'text-navy-dark'],
    ['selesai',       'Tervalidasi Penuh',      'bg-emerald-50 border-emerald-200', 'text-emerald-600'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Guru - Portal 7KAIH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-navy-dark { background-color: #0D47A1; }
        .text-navy-dark { color: #0D47A1; }
        .text-primary-blue { color: #2196F3; }
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
        .bg-pale-blue { background-color: #E3F2FD; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

    <?php include 'sidebar_guru.php'; ?>

    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark" aria-label="Buka menu">&#9776;</button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-navy-dark">Beranda</h1>
                    <p class="text-xs text-gray-500">Dashboard Utama Wali Kelas</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-navy-dark font-bold text-xs"><?= e($inisial_guru) ?></div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_guru) ?></span>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-6xl mx-auto w-full space-y-6">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h2 class="text-xl font-bold text-navy-dark"><?= e($nama_guru) ?></h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        NIP: <span class="font-semibold text-gray-700"><?= e($nip_guru) ?></span> &bull;
                        Wali Kelas: <span class="font-semibold text-primary-blue"><?= e($kelas_binaan) ?></span>
                    </p>
                </div>
                <div class="bg-pale-blue text-navy-dark px-4 py-2 rounded-xl border border-light-blue text-xs font-semibold">
                    Tahun Ajaran <?= e($tahun_ajaran) ?>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Dashboard Pemantauan Harian</h3>
                    <span class="text-xs text-gray-400">Hari ini, <?= e(date('d/m/Y')) ?></span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <?php foreach ($kartu as [$kunci, $label, $latar, $warna]): ?>
                    <div class="<?= $latar ?> border p-5 rounded-xl text-center shadow-sm">
                        <span class="block text-3xl font-extrabold <?= $warna ?> mb-1"><?= $statistik[$kunci] ?></span>
                        <span class="text-xs font-semibold text-gray-600"><?= $label ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Daftar Siswa Perlu Validasi Guru</h3>
                    <a href="monitoring_kelas.php" class="text-xs font-semibold text-primary-blue hover:underline">Lihat Semua Siswa &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="pb-3 font-semibold">NISN</th>
                                <th class="pb-3 font-semibold">Nama Siswa</th>
                                <th class="pb-3 font-semibold">Status Ortu</th>
                                <th class="pb-3 font-semibold">Tanggal Jurnal</th>
                                <th class="pb-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php if (!$perlu_validasi): ?>
                            <tr><td colspan="5" class="py-6 text-center text-gray-400">Belum ada jurnal yang perlu divalidasi.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($perlu_validasi as $j): ?>
                            <tr>
                                <td class="py-3 font-medium"><?= e($j['nisn']) ?></td>
                                <td class="py-3 font-semibold text-navy-dark"><?= e($j['nama']) ?></td>
                                <td class="py-3"><span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 font-semibold rounded-md">Disetujui Ortu</span></td>
                                <td class="py-3"><?= e(date('d/m/Y', strtotime($j['tanggal']))) ?></td>
                                <td class="py-3 text-right">
                                    <a href="monitoring_kelas.php?id=<?= (int) $j['id_jurnal'] ?>" class="px-3 py-1.5 bg-primary-blue text-white font-semibold rounded-lg hover:bg-blue-600 transition shadow-sm">Periksa &amp; Validasi</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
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