<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'orang_tua') {
    header('Location: ../login.php');
    exit;
}

$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);

$nama_ortu  = (string) ($_SESSION['user']['nama'] ?? 'Orang Tua');
$no_hp      = (string) ($_SESSION['user']['username'] ?? '-');
$nama_anak  = '-';
$nisn_anak  = '-';
$kelas_anak = '-';

if (isset($conn) && $conn instanceof mysqli && $idUsers > 0) {
    $stmt = $conn->prepare("
        SELECT
            ot.nama_ortu,
            ot.no_hp,
            s.nama AS nama_anak,
            s.nisn AS nisn_anak,
            k.nama_kelas AS kelas_anak
        FROM orang_tua ot
        LEFT JOIN siswa s ON s.id_ortu = ot.id_ortu
        LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
        WHERE ot.id_users = ?
        LIMIT 1
    ");
    if ($stmt) {
        $stmt->bind_param("i", $idUsers);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $nama_ortu  = (string) (($row['nama_ortu'] ?? '') !== '' ? $row['nama_ortu'] : $nama_ortu);
            $no_hp      = (string) (($row['no_hp'] ?? '') !== '' ? $row['no_hp'] : $no_hp);
            $nama_anak  = (string) (($row['nama_anak'] ?? '') !== '' ? $row['nama_anak'] : '-');
            $nisn_anak  = (string) (($row['nisn_anak'] ?? '') !== '' ? $row['nisn_anak'] : '-');
            $kelas_anak = (string) (($row['kelas_anak'] ?? '') !== '' ? $row['kelas_anak'] : '-');
        }
    }
}

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$inisial_ortu = mb_strtoupper(mb_substr($nama_ortu !== '' ? $nama_ortu : 'O', 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Orang Tua - 7KAIH</title>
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

    <?php include 'sidebar_ortu.php'; ?>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        
        <!-- Header Atas -->
        <header class="bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-navy-dark">Beranda</h1>
                    <p class="text-xs text-gray-500">Dashboard Orang Tua</p>
                </div>
            </div>
        
            <!-- Profil Header -->
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-bold text-xs">
                    <?= e($inisial_ortu); ?>
                </div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_ortu); ?></span>
            </div>
        </header>

        <!-- Body Dashboard -->
        <main class="p-4 md:p-8 max-w-4xl mx-auto w-full space-y-6">
            
            <!-- Banner Utama -->
            <div class="relative overflow-hidden bg-primary-blue text-white p-6 md:p-8 rounded-3xl shadow-xl flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                <div class="absolute -right-10 -bottom-10 w-48 h-48 bg-white/10 rounded-full blur-2xl pointer-events-none"></div>

                <div class="relative z-10 flex-1">
                    <div class="inline-flex items-center gap-2 bg-white/20 px-3 py-1 rounded-full text-xs font-semibold mb-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Portal Orang Tua Siswa
                    </div>
                    <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight mb-2">Portal Pengesahan Orang Tua</h2>
                    <p class="text-xs md:text-sm text-blue-100 max-w-xl">
                        Selamat datang, <span class="font-semibold text-white"><?= e($nama_ortu); ?></span>. Pantau dan validasi pembiasaan harian ananda <span class="font-semibold text-yellow-300"><?= e($nama_anak); ?></span> langsung dari sini.
                    </p>
                </div>
            </div>

            <!-- Bagian Kegiatan Anak -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-navy-dark">Kegiatan Anak</h2>
                    <p class="text-xs text-gray-500">Orang tua/wali</p>
                    <p class="text-xs font-semibold text-gray-700 mt-1">Siswa: <span class="text-primary-blue"><?= e($nama_anak); ?></span></p>
                </div>

                <!-- 7 Kotak Kartu Kebiasaan Hari Ini -->
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
                    <div class="bg-gray-50 border border-gray-200 p-4 rounded-xl flex flex-col items-center justify-center text-center h-28 shadow-sm">
                        <span class="text-xs font-bold text-navy-dark mb-1">Bangun Pagi</span>
                        <span class="text-[10px] text-emerald-600 font-semibold bg-emerald-50 px-2 py-0.5 rounded">Terisi</span>
                    </div>
                    <?php for ($i = 2; $i <= 7; $i++): ?>
                    <div class="bg-white border border-gray-200 p-4 rounded-xl flex flex-col items-center justify-center text-center h-28">
                        <span class="text-[10px] text-gray-400">Kebiasaan <?= $i; ?></span>
                    </div>
                    <?php endfor; ?>
                </div>

                <div class="text-center">
                    <a href="parent_pengesahan.php" class="inline-block w-full md:w-auto bg-primary-blue text-white font-medium text-sm px-8 py-3 rounded-xl shadow hover:bg-blue-600 transition">
                        Validasi Kebiasaan Sekarang
                    </a>
                </div>
            </div>

            <!-- Tabel Rekapitulasi Pembiasaan Bulan -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Rekapitulasi Pembiasaan Bulan</h3>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="pb-3 font-semibold">No</th>
                                <th class="pb-3 font-semibold">Tanggal</th>
                                <th class="pb-3 font-semibold">Kebiasaan Tuntas</th>
                                <th class="pb-3 font-semibold">Catatan Anak</th>
                                <th class="pb-3 font-semibold">Paraf / Validasi</th>
                                <th class="pb-3 font-semibold text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            <tr>
                                <td class="py-3 font-medium">1</td>
                                <td class="py-3">18 Nov 2026</td>
                                <td class="py-3">1 / 7 Kebiasaan</td>
                                <td class="py-3">Anak bangun tepat waktu</td>
                                <td class="py-3">Disetujui Orang Tua</td>
                                <td class="py-3 text-right">
                                    <span class="px-3 py-1 bg-emerald-50 text-emerald-600 font-semibold rounded-lg border border-emerald-200">Valid</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Script Sidebar Mobile -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
        }
    </script>

</body>
</html>