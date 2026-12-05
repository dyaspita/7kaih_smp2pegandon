<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../app/siswa_logic/helper_jurnal.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'siswa') {
    header('Location: ../login.php');
    exit;
}

$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);

$stmt = $conn->prepare("
    SELECT s.id_siswa, s.nama, s.nisn, k.nama_kelas
    FROM siswa s
    LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
    WHERE s.id_users = ? AND s.aktif = 1
    LIMIT 1
");
$stmt->bind_param('i', $idUsers);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    exit('Data siswa tidak ditemukan atau akun nonaktif.');
}

$id_siswa   = (int) $row['id_siswa'];
$nama_siswa = (string) $row['nama'];
$nisn       = (string) $row['nisn'];
$kelas      = (string) ($row['nama_kelas'] ?? '-');

// Data bulan berjalan
$bulan = (int) date('n');
$tahun = (int) date('Y');
$bulan_tahun = nama_bulan_id($bulan) . ' ' . $tahun;
$jumlah_hari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);

$hari_ini            = date('Y-m-d');
$tanggal_paling_awal = date('Y-m-d', strtotime('-' . BATAS_SUSULAN_HARI . ' days'));
$tgl_awal_bulan      = sprintf('%04d-%02d-01', $tahun, $bulan);
$tgl_akhir_bulan     = date('Y-m-t', strtotime($tgl_awal_bulan));

// Jurnal bulan ini: tanggal => jumlah terlaksana
$stmt = $conn->prepare("
    SELECT j.tanggal, COALESCE(SUM(d.terlaksana), 0) AS jumlah
    FROM jurnal_harian j
    LEFT JOIN jurnal_detail d ON d.id_jurnal = j.id_jurnal
    WHERE j.id_siswa = ? AND j.tanggal BETWEEN ? AND ?
    GROUP BY j.id_jurnal
");
$stmt->bind_param('iss', $id_siswa, $tgl_awal_bulan, $tgl_akhir_bulan);
$stmt->execute();
$res = $stmt->get_result();
$jurnal_bulan = [];
while ($r = $res->fetch_assoc()) {
    $jurnal_bulan[$r['tanggal']] = (int) $r['jumlah'];
}
$stmt->close();

$total_jurnal = count($jurnal_bulan);
$status_bulan = $total_jurnal . '/' . $jumlah_hari;
$progress     = $jumlah_hari > 0 ? ($total_jurnal / $jumlah_hari) * 100 : 0;

// 5 jurnal terbaru
$stmt = $conn->prepare("
    SELECT j.tanggal, j.waktu_pengisian, j.status_ortu, j.status_guru,
           COALESCE(SUM(d.terlaksana), 0) AS jumlah
    FROM jurnal_harian j
    LEFT JOIN jurnal_detail d ON d.id_jurnal = j.id_jurnal
    WHERE j.id_siswa = ?
    GROUP BY j.id_jurnal
    ORDER BY j.tanggal DESC
    LIMIT 5
");
$stmt->bind_param('i', $id_siswa);
$stmt->execute();
$terbaru = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$kebiasaan = ['Bangun Pagi', 'Beribadah', 'Berolahraga', 'Makan Sehat', 'Gemar Belajar', 'Bermasyarakat', 'Tidur Cepat'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Portal Siswa - 7KAIH</title>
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

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

        <header class="bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-navy-dark">Beranda Siswa</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Gerakan 7 Kebiasaan Anak Indonesia Hebat</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-navy-dark font-bold text-sm">
                    <?= e(mb_substr($nama_siswa, 0, 1)) ?>
                </div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_siswa) ?></span>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-4xl mx-auto w-full space-y-6">

            <!-- Banner -->
            <section class="relative overflow-hidden bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-900 text-white p-6 md:p-8 rounded-3xl shadow-xl flex flex-col md:flex-row justify-between items-center gap-6">
                <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
                <div class="absolute right-32 -top-10 w-24 h-24 bg-cyan-400/20 rounded-full blur-xl"></div>

                <div class="relative z-10 flex-1 space-y-3">
                    <div class="inline-flex items-center gap-2 bg-white/20 px-3 py-1 rounded-full text-xs font-semibold">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        Portal Siswa Aktif
                    </div>
                    <h2 class="text-2xl md:text-3xl font-extrabold">
                        Halo, <?= e(explode(' ', trim($nama_siswa))[0]) ?>!
                    </h2>
                    <div class="flex flex-wrap gap-3 text-xs md:text-sm">
                        <span class="bg-black/25 px-3 py-2 rounded-xl">Kelas: <?= e($kelas) ?></span>
                        <span class="bg-black/25 px-3 py-2 rounded-xl">NISN: <?= e($nisn) ?></span>
                    </div>
                </div>

                <div class="relative z-10 bg-white text-navy-dark px-6 py-5 rounded-2xl shadow-xl text-center min-w-[180px]">
                    <span class="block text-xs font-bold text-gray-500 uppercase"><?= e($bulan_tahun) ?></span>
                    <span class="text-3xl font-black"><?= e($status_bulan) ?></span>
                    <span class="block text-xs text-gray-600">Keaktifan Jurnal</span>
                    <div class="w-full bg-gray-200 rounded-full h-2 mt-3 overflow-hidden">
                        <div class="bg-primary-blue h-full rounded-full" style="width: <?= round($progress) ?>%"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-1"><?= round($progress) ?>% tercapai</p>
                </div>
            </section>

            <!-- 7 Kebiasaan -->
            <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <h3 class="text-base font-bold text-navy-dark text-center mb-5">7 Kebiasaan Anak Indonesia Hebat</h3>

                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-3 mb-6">
                    <?php foreach ($kebiasaan as $index => $nama): ?>
                        <div class="bg-pale-blue border border-light-blue p-3 rounded-xl text-center">
                            <span class="block font-bold text-navy-dark mb-1"><?= $index + 1 ?></span>
                            <span class="text-xs text-gray-600"><?= e($nama) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center">
                    <a href="jurnal_harian.php"
                       class="inline-block bg-primary-blue hover:bg-blue-600 text-white font-medium text-sm px-6 py-3 rounded-xl shadow-sm transition">
                        Catat Kebiasaanmu Sekarang
                    </a>
                </div>
            </section>

            <!-- Kalender -->
            <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-2">
                    <h3 class="text-base font-bold text-navy-dark">Kalender Kebiasaan</h3>
                    <span class="text-xs text-gray-500"><?= e($bulan_tahun) ?></span>
                </div>
                <p class="text-xs text-gray-500 mb-4">
                    <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 align-middle"></span> sudah diisi
                    <span class="mx-2"></span>
                    <span class="inline-block w-2 h-2 rounded-full bg-gray-300 align-middle"></span> belum diisi
                </p>

                <div class="grid grid-cols-5 sm:grid-cols-6 md:grid-cols-10 gap-2">
                    <?php for ($i = 1; $i <= $jumlah_hari; $i++): ?>
                        <?php
                        $tgl        = sprintf('%04d-%02d-%02d', $tahun, $bulan, $i);
                        $sudah      = isset($jurnal_bulan[$tgl]);
                        $bisa_isi   = !$sudah && $tgl <= $hari_ini && $tgl >= $tanggal_paling_awal;
                        $titik      = $sudah ? 'bg-emerald-500' : 'bg-gray-300';
                        $kotak      = 'h-12 border rounded-xl flex flex-col items-center justify-center text-xs font-semibold transition ';
                        ?>
                        <?php if ($sudah): ?>
                            <a href="riwayat_semua.php?bulan=<?= e(sprintf('%04d-%02d', $tahun, $bulan)) ?>"
                               class="<?= $kotak ?> border-emerald-200 bg-emerald-50 text-gray-700 hover:border-emerald-400">
                                <span><?= $i ?></span>
                                <span class="w-1.5 h-1.5 rounded-full <?= $titik ?> mt-1"></span>
                            </a>
                        <?php elseif ($bisa_isi): ?>
                            <a href="jurnal_harian.php?tanggal=<?= e($tgl) ?>"
                               class="<?= $kotak ?> border-gray-200 bg-gray-50 text-gray-700 hover:border-blue-400 hover:bg-blue-50">
                                <span><?= $i ?></span>
                                <span class="w-1.5 h-1.5 rounded-full <?= $titik ?> mt-1"></span>
                            </a>
                        <?php else: ?>
                            <div class="<?= $kotak ?> border-gray-100 bg-gray-50 text-gray-300 cursor-not-allowed">
                                <span><?= $i ?></span>
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-200 mt-1"></span>
                            </div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </section>

            <!-- Riwayat Jurnal Terbaru -->
            <section class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="text-base font-bold text-navy-dark">Riwayat Jurnal Terbaru</h3>
                        <p class="text-xs text-gray-500">Aktivitas kebiasaan yang terakhir kamu catat</p>
                    </div>
                    <a href="riwayat_semua.php" class="text-xs font-semibold text-primary-blue hover:underline">Lihat Semua</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-100 text-xs text-gray-400 uppercase">
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-4">Terlaksana</th>
                                <th class="py-3 px-4">Orang Tua</th>
                                <th class="py-3 px-4">Wali Kelas</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-gray-100 text-gray-700">
                            <?php if (empty($terbaru)): ?>
                                <tr>
                                    <td colspan="4" class="py-8 text-center text-xs text-gray-400">
                                        Belum ada jurnal. Yuk catat kebiasaanmu hari ini!
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($terbaru as $j): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-4 text-xs">
                                            <?= e(tanggal_indo($j['tanggal'])) ?>
                                            <?php if (is_susulan($j['tanggal'], $j['waktu_pengisian'])): ?>
                                                <span class="block mt-1 text-[10px] font-semibold text-amber-600">Diisi susulan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4"><?= badge((int) $j['jumlah'] . '/7', 'bg-blue-100 text-blue-700') ?></td>
                                        <td class="py-3 px-4"><?= badge_ortu((string) $j['status_ortu']) ?></td>
                                        <td class="py-3 px-4"><?= badge_guru((string) $j['status_guru']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar && backdrop) {
                sidebar.classList.toggle('-translate-x-full');
                backdrop.classList.toggle('hidden');
            }
        }
    </script>
</body>
</html>