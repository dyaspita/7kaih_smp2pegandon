<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../app/ortu_logic/helper_ortu.php';
require_once __DIR__ . '/../../app/siswa_logic/helper_jurnal.php';

// Penjaga: hanya orang tua aktif. id_ortu dari sesi login
$ortu      = ambil_ortu($conn);
$id_ortu   = (int) $ortu['id_ortu'];
$nama_ortu = (string) $ortu['nama_ortu'];
$inisial   = mb_strtoupper(mb_substr($nama_ortu, 0, 1));

$nama_kebiasaan = [
    1 => 'Bangun Pagi', 2 => 'Beribadah', 3 => 'Berolahraga', 4 => 'Makan Sehat',
    5 => 'Gemar Belajar', 6 => 'Bermasyarakat', 7 => 'Tidur Cepat',
];

$hari_ini        = date('Y-m-d');
$bulan_tahun     = nama_bulan_id((int) date('n')) . ' ' . date('Y');
$jumlah_hari     = (int) date('t');
$tgl_awal_bulan  = date('Y-m-01');
$tgl_akhir_bulan = date('Y-m-t');

// ===== SEMUA ANAK + PILIHAN ANAK =====
$daftar_anak = ambil_anak($conn, $id_ortu);

// Anak yang ditampilkan: ?anak=ID, hanya kalau memang anak orang tua ini; kalau tidak, anak pertama
$anak     = $daftar_anak[0] ?? null;
$id_pilih = (int) ($_GET['anak'] ?? 0);
foreach ($daftar_anak as $a) {
    if ((int) $a['id_siswa'] === $id_pilih) {
        $anak = $a;
        break;
    }
}

// Jurnal yang menunggu pengesahan, per anak: id_siswa => jumlah
$menunggu_per_anak = [];
$stmt = $conn->prepare("
    SELECT j.id_siswa, COUNT(*) AS total
    FROM jurnal_harian j
    JOIN siswa s ON s.id_siswa = j.id_siswa
    WHERE s.id_ortu = ? AND j.status_ortu = 'belum'
    GROUP BY j.id_siswa
");
$stmt->bind_param('i', $id_ortu);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $menunggu_per_anak[(int) $r['id_siswa']] = (int) $r['total'];
}
$stmt->close();
$menunggu_total = array_sum($menunggu_per_anak);

// ===== DATA ANAK YANG DIPILIH =====
$sudah_isi_hari_ini  = false;
$status_hari_ini     = [];   // id_kebiasaan => 0/1
$jumlah_hari_ini     = 0;
$jumlah_jurnal_bulan = 0;
$progress            = 0;
$terbaru             = [];

if ($anak) {
    $id_siswa = (int) $anak['id_siswa'];

    // Jurnal hari ini
    $stmt = $conn->prepare("SELECT id_jurnal FROM jurnal_harian WHERE id_siswa = ? AND tanggal = ? LIMIT 1");
    $stmt->bind_param('is', $id_siswa, $hari_ini);
    $stmt->execute();
    $jh = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($jh) {
        $sudah_isi_hari_ini = true;
        $id_jurnal_hari_ini = (int) $jh['id_jurnal'];

        $stmt = $conn->prepare("SELECT id_kebiasaan, terlaksana FROM jurnal_detail WHERE id_jurnal = ?");
        $stmt->bind_param('i', $id_jurnal_hari_ini);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $status_hari_ini[(int) $r['id_kebiasaan']] = (int) $r['terlaksana'];
        }
        $stmt->close();
        $jumlah_hari_ini = array_sum($status_hari_ini);
    }

    // Jumlah jurnal yang sudah diisi bulan ini
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM jurnal_harian WHERE id_siswa = ? AND tanggal BETWEEN ? AND ?");
    $stmt->bind_param('iss', $id_siswa, $tgl_awal_bulan, $tgl_akhir_bulan);
    $stmt->execute();
    $jumlah_jurnal_bulan = (int) $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
    $progress = $jumlah_hari > 0 ? ($jumlah_jurnal_bulan / $jumlah_hari) * 100 : 0;

    // 5 jurnal terbaru anak ini
    $stmt = $conn->prepare("
        SELECT j.id_jurnal, j.tanggal, j.waktu_pengisian, j.status_ortu, j.status_guru,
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
}

// Keterangan status gabungan (ortu + guru): [teks, kelas warna]
if (!function_exists('status_pengesahan')) {
    function status_pengesahan(string $status_ortu, string $status_guru): array
    {
        if ($status_ortu === 'ditolak') {
            return ['Dikembalikan ke anak untuk revisi', 'bg-red-100 text-red-700'];
        }
        if ($status_ortu === 'disahkan') {
            return match ($status_guru) {
                'valid'             => ['Sudah divalidasi guru', 'bg-green-100 text-green-700'],
                'perlu_klarifikasi' => ['Perlu klarifikasi dari guru', 'bg-amber-100 text-amber-700'],
                default             => ['Disahkan, menunggu validasi guru', 'bg-blue-100 text-blue-700'],
            };
        }
        return ['Menunggu pengesahan', 'bg-gray-100 text-gray-600'];
    }
}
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

    <?php include __DIR__ . '/sidebar_ortu.php'; ?>

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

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
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-bold text-xs"><?= e($inisial) ?></div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_ortu) ?></span>
            </div>
        </header>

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
                        Selamat datang, <span class="font-semibold text-white"><?= e($nama_ortu) ?></span>.
                        <?php if ($anak): ?>
                            Pantau dan validasi pembiasaan harian ananda <span class="font-semibold text-yellow-300"><?= e($anak['nama']) ?></span> langsung dari sini.
                        <?php else: ?>
                            Belum ada ananda yang terhubung dengan akun ini.
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($anak): ?>
                    <div class="relative z-10 bg-white text-navy-dark px-6 py-4 rounded-2xl shadow-xl text-center min-w-[170px]">
                        <span class="block text-xs font-bold text-gray-500 uppercase"><?= e($bulan_tahun) ?></span>
                        <span class="text-3xl font-black"><?= $jumlah_jurnal_bulan ?>/<?= $jumlah_hari ?></span>
                        <span class="block text-xs text-gray-600">Jurnal Terisi</span>
                        <div class="w-full bg-gray-200 rounded-full h-2 mt-3 overflow-hidden">
                            <div class="bg-primary-blue h-full rounded-full" style="width: <?= round($progress) ?>%"></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

<?php if (!$anak): ?>

            <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 text-center text-sm text-gray-500">
                Belum ada data ananda. Hubungi admin sekolah untuk menghubungkan akun ini dengan siswa.
            </div>

<?php else: ?>

            <!-- Pemberitahuan jurnal menunggu -->
            <?php if ($menunggu_total > 0): ?>
                <div class="px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <span>Ada <span class="font-bold"><?= $menunggu_total ?></span> jurnal yang menunggu pengesahan Anda.</span>
                    <a href="portal_pengesahan_ortu.php" class="font-semibold underline">Buka Portal Pengesahan</a>
                </div>
            <?php endif; ?>

            <!-- Pilihan anak (hanya muncul kalau lebih dari satu) -->
            <?php if (count($daftar_anak) > 1): ?>
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-200">
                    <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-3">Pilih Ananda</p>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($daftar_anak as $a): ?>
                            <?php
                            $aktif   = ((int) $a['id_siswa'] === (int) $anak['id_siswa']);
                            $menunggu = $menunggu_per_anak[(int) $a['id_siswa']] ?? 0;
                            ?>
                            <a href="beranda_ortu.php?anak=<?= (int) $a['id_siswa'] ?>"
                               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold border transition
                                      <?= $aktif ? 'bg-primary-blue text-white border-primary-blue shadow-sm' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' ?>">
                                <span><?= e($a['nama']) ?></span>
                                <?php if ($menunggu > 0): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $aktif ? 'bg-white text-primary-blue' : 'bg-amber-100 text-amber-700' ?>"><?= $menunggu ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Kegiatan Anak Hari Ini -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="mb-6">
                    <h2 class="text-xl font-bold text-navy-dark">Kegiatan Anak Hari Ini</h2>
                    <p class="text-xs font-semibold text-gray-700 mt-1">
                        Siswa: <span class="text-primary-blue"><?= e($anak['nama']) ?></span>
                        <span class="text-gray-400 font-normal">• Kelas <?= e($anak['nama_kelas'] ?? '-') ?> • NISN <?= e($anak['nisn']) ?></span>
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        <?php if ($sudah_isi_hari_ini): ?>
                            Jurnal hari ini sudah diisi: <span class="font-semibold text-gray-700"><?= $jumlah_hari_ini ?>/7</span> kebiasaan terlaksana.
                        <?php else: ?>
                            Ananda belum mengisi jurnal hari ini.
                        <?php endif; ?>
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
                    <?php foreach ($nama_kebiasaan as $id_k => $nama_k): ?>
                        <?php
                        if (!$sudah_isi_hari_ini) {
                            $kotak = 'bg-white border-gray-200';
                            $label = '<span class="text-[10px] text-gray-400">Belum diisi</span>';
                        } elseif (($status_hari_ini[$id_k] ?? 0) === 1) {
                            $kotak = 'bg-gray-50 border-gray-200 shadow-sm';
                            $label = '<span class="text-[10px] text-emerald-600 font-semibold bg-emerald-50 px-2 py-0.5 rounded">Terlaksana</span>';
                        } else {
                            $kotak = 'bg-white border-gray-200';
                            $label = '<span class="text-[10px] text-gray-500 font-semibold bg-gray-100 px-2 py-0.5 rounded">Tidak terlaksana</span>';
                        }
                        ?>
                        <div class="<?= $kotak ?> border p-4 rounded-xl flex flex-col items-center justify-center text-center h-28">
                            <span class="text-xs font-bold text-navy-dark mb-1"><?= e($nama_k) ?></span>
                            <?= $label ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="text-center">
                    <a href="portal_pengesahan_ortu.php"
                       class="inline-block w-full md:w-auto bg-primary-blue text-white font-medium text-sm px-8 py-3 rounded-xl shadow hover:bg-blue-600 transition">
                        Validasi Kebiasaan Sekarang
                    </a>
                </div>
            </div>

            <!-- Jurnal Terbaru -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Jurnal Terbaru: <?= e($anak['nama']) ?></h3>
                        <p class="text-xs text-gray-500">5 jurnal terakhir</p>
                    </div>
                    <a href="portal_pengesahan_ortu.php" class="text-xs font-semibold text-primary-blue hover:underline">Lihat Semua</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[520px]">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="pb-3 font-semibold">Tanggal</th>
                                <th class="pb-3 font-semibold">Terlaksana</th>
                                <th class="pb-3 font-semibold">Status</th>
                                <th class="pb-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700">
                            <?php if (empty($terbaru)): ?>
                                <tr><td colspan="4" class="py-8 text-center text-gray-400">Ananda belum mengisi jurnal.</td></tr>
                            <?php else: ?>
                                <?php foreach ($terbaru as $j): ?>
                                    <?php [$teks_status, $kelas_status] = status_pengesahan((string) $j['status_ortu'], (string) $j['status_guru']); ?>
                                    <tr>
                                        <td class="py-3">
                                            <?= e(tanggal_indo($j['tanggal'])) ?>
                                            <?php if (is_susulan($j['tanggal'], $j['waktu_pengisian'])): ?>
                                                <span class="block text-[10px] font-semibold text-amber-600">Diisi susulan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3"><?= badge((int) $j['jumlah'] . '/7', 'bg-blue-100 text-blue-700') ?></td>
                                        <td class="py-3"><?= badge($teks_status, $kelas_status) ?></td>
                                        <td class="py-3 text-right">
                                            <?php if ($j['status_ortu'] === 'belum'): ?>
                                                <a href="portal_pengesahan_ortu.php?id=<?= (int) $j['id_jurnal'] ?>&bulan=<?= e(substr($j['tanggal'], 0, 7)) ?>"
                                                   class="inline-block px-3 py-1.5 rounded-lg bg-primary-blue text-white font-semibold hover:bg-blue-600 transition">Tinjau</a>
                                            <?php else: ?>
                                                <a href="portal_pengesahan_ortu.php?id=<?= (int) $j['id_jurnal'] ?>&bulan=<?= e(substr($j['tanggal'], 0, 7)) ?>"
                                                   class="inline-block px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-gray-700 font-semibold hover:bg-gray-50 transition">Lihat</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

<?php endif; ?>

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