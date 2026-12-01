<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'guru') {
    header('Location: ../login.php');
    exit;
}

$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);

$nama_guru    = (string) ($_SESSION['user']['nama'] ?? 'Guru');
$nip_guru     = (string) ($_SESSION['user']['username'] ?? '-');
$kelas_binaan = '-';

if (isset($conn) && $conn instanceof mysqli && $idUsers > 0) {
    $stmt = $conn->prepare("
        SELECT
            g.nama_guru,
            g.nip,
            k.nama_kelas AS kelas_binaan
        FROM guru g
        LEFT JOIN kelas k ON k.id_guru = g.id_guru
        WHERE g.id_users = ?
        LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param("i", $idUsers);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $nama_guru    = (string) (($row['nama_guru'] ?? '') !== '' ? $row['nama_guru'] : $nama_guru);
            $nip_guru     = (string) (($row['nip'] ?? '') !== '' ? $row['nip'] : $nip_guru);
            $kelas_binaan = (string) (($row['kelas_binaan'] ?? '') !== '' ? $row['kelas_binaan'] : '-');
        }
    }
}

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$inisial_guru = mb_strtoupper(mb_substr($nama_guru !== '' ? $nama_guru : 'G', 0, 1, 'UTF-8'), 'UTF-8');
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
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
        .bg-pale-blue { background-color: #E3F2FD; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

    <?php include 'sidebar_guru.php'; ?>

    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        
        <!-- Header Atas -->
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark focus:outline-none" aria-label="Buka menu">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-navy-dark">Beranda</h1>
                    <p class="text-xs text-gray-500">Dashboard Utama Wali Kelas</p>
                </div>
            </div>
            <!-- Profil Guru -->
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-navy-dark font-bold text-xs">
                    <?= e($inisial_guru); ?>
                </div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_guru); ?></span>
            </div>
        </header>

        <!-- Body Dashboard Guru -->
        <main class="p-4 md:p-8 max-w-6xl mx-auto w-full space-y-6">
            
            <!-- Kartu Identitas Wali Kelas -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h2 class="text-xl font-bold text-navy-dark"><?= e($nama_guru); ?></h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        NIP: <span class="font-semibold text-gray-700"><?= e($nip_guru); ?></span> &bull;
                        Wali Kelas: <span class="font-semibold text-primary-blue"><?= e($kelas_binaan); ?></span>
                    </p>
                </div>
                <div class="bg-pale-blue text-navy-dark px-4 py-2 rounded-xl border border-light-blue text-xs font-semibold">
                    Tahun Ajaran 2026/2027
                </div>
            </div>

            <!-- Bagian Dashboard Statistik Harian -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Dashboard Pemantauan Harian</h3>
                    <span class="text-xs text-gray-400">Hari ini, <?= e(date('d M Y')); ?></span>
                </div>

                <!-- Grid 4 Status Kartu Statistik -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-gray-50 border border-gray-200 p-5 rounded-xl text-center shadow-sm">
                        <span class="block text-3xl font-extrabold text-gray-700 mb-1">4</span>
                        <span class="text-xs font-semibold text-gray-500">Belum Mengisi</span>
                    </div>

                    <div class="bg-amber-50 border border-amber-200 p-5 rounded-xl text-center shadow-sm">
                        <span class="block text-3xl font-extrabold text-amber-600 mb-1">4</span>
                        <span class="text-xs font-semibold text-amber-700">Menunggu Validasi Ortu</span>
                    </div>

                    <div class="bg-blue-50 border border-light-blue p-5 rounded-xl text-center shadow-sm">
                        <span class="block text-3xl font-extrabold text-primary-blue mb-1">4</span>
                        <span class="text-xs font-semibold text-navy-dark">Siap Divalidasi Guru</span>
                    </div>

                    <div class="bg-emerald-50 border border-emerald-200 p-5 rounded-xl text-center shadow-sm">
                        <span class="block text-3xl font-extrabold text-emerald-600 mb-1">4</span>
                        <span class="text-xs font-semibold text-emerald-700">Tervalidasi Penuh</span>
                    </div>
                </div>
            </div>

            <!-- Tabel Aktivitas / Tindakan Cepat -->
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
                            <tr>
                                <td class="py-3 font-medium">124230051</td>
                                <td class="py-3 font-semibold text-navy-dark">Wahyu Dyas Puspitasari</td>
                                <td class="py-3">
                                    <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 font-semibold rounded-md">Disetujui Ortu</span>
                                </td>
                                <td class="py-3"><?= e(date('d/m/Y')); ?></td>
                                <td class="py-3 text-right">
                                    <a href="validasi_detail.php?id=1" class="px-3 py-1.5 bg-primary-blue text-white font-semibold rounded-lg hover:bg-blue-600 transition shadow-sm">
                                        Periksa &amp; Validasi
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
            if (backdrop) {
                backdrop.classList.toggle('hidden');
            }
        }
    </script>

</body>
</html>