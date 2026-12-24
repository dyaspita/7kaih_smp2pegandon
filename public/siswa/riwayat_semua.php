<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../app/siswa_logic/helper_jurnal.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'siswa') {
    header('Location: ../login.php');
    exit;
}

// id_siswa dari sesi login, bukan dari URL
$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);

$stmt = $conn->prepare("SELECT id_siswa, nama FROM siswa WHERE id_users = ? AND aktif = 1 LIMIT 1");
$stmt->bind_param('i', $idUsers);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$siswa) {
    exit('Data siswa tidak ditemukan atau akun nonaktif.');
}

$id_siswa   = (int) $siswa['id_siswa'];
$nama_siswa = (string) $siswa['nama'];

// Bulan yang ditampilkan: ?bulan=YYYY-MM (kalau valid), kalau tidak bulan ini
$bulan_ini = date('Y-m');
$bulan_pilih = $_GET['bulan'] ?? $bulan_ini;
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan_pilih) || $bulan_pilih > $bulan_ini) {
    $bulan_pilih = $bulan_ini;
}

$tgl_awal  = $bulan_pilih . '-01';
$tgl_akhir = date('Y-m-t', strtotime($tgl_awal));
$judul_bulan = nama_bulan_id((int) substr($bulan_pilih, 5, 2)) . ' ' . substr($bulan_pilih, 0, 4);

$stmt = $conn->prepare("
    SELECT j.id_jurnal, j.tanggal, j.waktu_pengisian, j.status_ortu, j.catatan_ortu,
           j.status_guru, j.umpan_balik,
           COALESCE(SUM(d.terlaksana), 0) AS jumlah
    FROM jurnal_harian j
    LEFT JOIN jurnal_detail d ON d.id_jurnal = j.id_jurnal
    WHERE j.id_siswa = ? AND j.tanggal BETWEEN ? AND ?
    GROUP BY j.id_jurnal
    ORDER BY j.tanggal DESC
");
$stmt->bind_param('iss', $id_siswa, $tgl_awal, $tgl_akhir);
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Jurnal - Portal Siswa 7KAIH</title>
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

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full min-w-0">

        <header class="bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden px-3 py-2 rounded-xl bg-gray-100 text-[#0D47A1]">&#9776;</button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-[#0D47A1]">Riwayat Jurnal</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Gerakan 7 Kebiasaan Anak Indonesia Hebat</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-[#0D47A1] font-bold text-sm">
                    <?= e(mb_substr($nama_siswa, 0, 1)) ?>
                </div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_siswa) ?></span>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-6xl mx-auto w-full space-y-6">

            <?php if ($flash_success !== ''): ?>
                <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= e($flash_success) ?></div>
            <?php endif; ?>
            <?php if ($flash_error !== ''): ?>
                <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-600 text-sm"><?= e($flash_error) ?></div>
            <?php endif; ?>

            <section class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                <form method="GET" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-[#0D47A1]"><?= e($judul_bulan) ?></h2>
                        <p class="text-xs text-gray-500"><?= count($daftar) ?> jurnal tercatat di bulan ini</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="month" name="bulan" value="<?= e($bulan_pilih) ?>" max="<?= e($bulan_ini) ?>" class="px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl text-sm">
                        <button type="submit" class="bg-[#2196F3] hover:bg-blue-600 text-white text-sm font-medium px-4 py-2 rounded-xl">Tampilkan</button>
                    </div>
                </form>
            </section>

            <section class="bg-white p-4 md:p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px] text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-400 uppercase">
                                <th class="py-3 px-3">Tanggal</th>
                                <th class="py-3 px-3">Terlaksana</th>
                                <th class="py-3 px-3">Orang Tua</th>
                                <th class="py-3 px-3">Wali Kelas</th>
                                <th class="py-3 px-3">Catatan Ortu</th>
                                <th class="py-3 px-3">Catatan Guru</th>
                                <th class="py-3 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100 text-gray-700">
                            <?php if (empty($daftar)): ?>
                                <tr><td colspan="7" class="py-8 text-center text-xs text-gray-400">Belum ada jurnal di bulan ini.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($daftar as $j): ?>
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="py-3 px-3 text-xs whitespace-nowrap">
                                        <?= e(tanggal_indo($j['tanggal'])) ?>
                                        <?php if (is_susulan($j['tanggal'], $j['waktu_pengisian'])): ?>
                                            <span class="block mt-1 text-[10px] font-semibold text-amber-600">Diisi susulan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-3"><?= badge((int) $j['jumlah'] . '/7', 'bg-blue-100 text-blue-700') ?></td>
                                    <td class="py-3 px-3"><?= badge_ortu((string) $j['status_ortu']) ?></td>
                                    <td class="py-3 px-3"><?= badge_guru((string) $j['status_guru']) ?></td>
                                    <td class="py-3 px-3 text-xs text-gray-500"><?= e($j['catatan_ortu'] ?: '-') ?></td>
                                    <td class="py-3 px-3 text-xs text-gray-500"><?= e($j['umpan_balik'] ?: '-') ?></td>
                                    <td class="py-3 px-3 text-center">
                                        <?php if ($j['status_ortu'] === 'ditolak'): ?>
                                            <a href="edit_jurnal.php?id=<?= (int) $j['id_jurnal'] ?>" title="Edit jurnal" aria-label="Edit jurnal"
                                               class="inline-flex p-2 rounded-lg bg-blue-50 text-[#0D47A1] hover:bg-blue-100">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-300">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
            document.getElementById('sidebar-backdrop').classList.toggle('hidden');
        }
    </script>
</body>
</html>