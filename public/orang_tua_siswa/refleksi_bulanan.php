<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'orang_tua') {
    header('Location: ../login.php');
    exit;
}

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function ambil(mysqli $conn, string $sql, string $tipe = '', ...$nilai): array {
    $stmt = $conn->prepare($sql);
    if ($tipe !== '') $stmt->bind_param($tipe, ...$nilai);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function nama_bulan_panjang(string $ym): string {
    $n = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $n[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
}

// Orang tua yang sedang login
$ortu = ambil($conn, "SELECT id_ortu, nama_ortu FROM orang_tua WHERE id_users = ? LIMIT 1",
    'i', (int) ($_SESSION['user']['id_users'] ?? 0))[0] ?? null;
if (!$ortu) {
    exit('Data orang tua tidak ditemukan.');
}
$id_ortu = (int) $ortu['id_ortu'];

// Anak milik orang tua ini saja
$anak_list = ambil($conn, "
    SELECT s.id_siswa, s.nama, s.nisn, k.nama_kelas
    FROM siswa s
    LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
    WHERE s.id_ortu = ? AND s.aktif = 1
    ORDER BY s.nama
", 'i', $id_ortu);

// Pilih anak: harus ada di daftar anak orang tua ini, kalau tidak pakai anak pertama
function cari_anak(array $anak_list, int $id): ?array {
    foreach ($anak_list as $a) {
        if ((int) $a['id_siswa'] === $id) return $a;
    }
    return $anak_list[0] ?? null;
}

// Bulan: valid dan tidak boleh di masa depan
function bulan_valid(string $b): string {
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $b) || $b > date('Y-m')) return date('Y-m');
    return $b;
}

// ===== SIMPAN REFLEKSI =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_refleksi') {
    $anak  = cari_anak($anak_list, (int) ($_POST['anak'] ?? 0));
    $bulan = bulan_valid((string) ($_POST['bulan'] ?? ''));
    $isi   = trim((string) ($_POST['isi'] ?? ''));

    if (!$anak) {
        $_SESSION['flash_laporan'] = ['err', 'Data anak tidak ditemukan.'];
    } else {
        $id_siswa = (int) $anak['id_siswa'];
        $ada = ambil($conn, "SELECT COUNT(*) AS n FROM penilaian_bulanan WHERE id_siswa = ? AND bulan = ?", 'is', $id_siswa, $bulan)[0];

        if ((int) $ada['n'] === 0) {
            $_SESSION['flash_laporan'] = ['err', 'Refleksi baru bisa ditulis setelah wali kelas menetapkan penilaian bulan ini.'];
        } elseif ($isi === '' || mb_strlen($isi) > 1000) {
            $_SESSION['flash_laporan'] = ['err', 'Refleksi wajib diisi, maksimal 1000 karakter.'];
        } else {
            try {
                $waktu = date('Y-m-d H:i:s');
                $stmt = $conn->prepare("
                    INSERT INTO refleksi_ortu (id_siswa, id_ortu, bulan, isi, dibuat_pada)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE isi = VALUES(isi), id_ortu = VALUES(id_ortu), dibuat_pada = VALUES(dibuat_pada)
                ");
                $stmt->bind_param('iisss', $id_siswa, $id_ortu, $bulan, $isi, $waktu);
                $stmt->execute();
                $stmt->close();
                $_SESSION['flash_laporan'] = ['ok', 'Refleksi berhasil disimpan.'];
            } catch (mysqli_sql_exception $ex) {
                error_log('simpan_refleksi: ' . $ex->getMessage());
                $_SESSION['flash_laporan'] = ['err', 'Gagal menyimpan refleksi. Coba lagi.'];
            }
        }
    }
    $id_balik = $anak ? (int) $anak['id_siswa'] : 0;
    header('Location: ?anak=' . $id_balik . '&bulan=' . $bulan);
    exit;
}

// ===== DATA TAMPILAN =====
$flash = $_SESSION['flash_laporan'] ?? null;
unset($_SESSION['flash_laporan']);

$anak  = cari_anak($anak_list, (int) ($_GET['anak'] ?? 0));
$bulan = bulan_valid((string) ($_GET['bulan'] ?? date('Y-m')));

$penilaian = [];
$refleksi  = null;
$ditetapkan_pada = '';
$ditetapkan_oleh = '';

if ($anak) {
    $id_siswa = (int) $anak['id_siswa'];

    // Hanya hasil yang sudah ditetapkan wali kelas
    $penilaian = ambil($conn, "
        SELECT p.id_kebiasaan, kb.nama_kebiasaan, p.hari_terlaksana, p.jumlah_hari,
               p.batas_hari, p.kategori, p.ditetapkan_pada, g.nama_guru
        FROM penilaian_bulanan p
        JOIN kebiasaan kb ON kb.id_kebiasaan = p.id_kebiasaan
        JOIN guru g ON g.id_guru = p.id_guru_penetap
        WHERE p.id_siswa = ? AND p.bulan = ?
        ORDER BY kb.urutan
    ", 'is', $id_siswa, $bulan);

    if ($penilaian) {
        $ditetapkan_pada = (string) $penilaian[0]['ditetapkan_pada'];
        $ditetapkan_oleh = (string) $penilaian[0]['nama_guru'];
    }

    $refleksi = ambil($conn, "SELECT isi, dibuat_pada FROM refleksi_ortu WHERE id_siswa = ? AND bulan = ? LIMIT 1",
        'is', $id_siswa, $bulan)[0] ?? null;
}

$jumlah_terbiasa = count(array_filter($penilaian, fn($p) => $p['kategori'] === 'sudah_terbiasa'));

// Daftar 12 bulan terakhir untuk pilihan
$daftar_bulan = [];
for ($i = 0; $i < 12; $i++) {
    $b = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
    $daftar_bulan[$b] = nama_bulan_panjang($b);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Bulanan - Portal Orang Tua 7KAIH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-navy-dark { background-color: #0D47A1; }
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
        .bg-pale-blue { background-color: #E3F2FD; }
        @media print {
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            #sidebar, #sidebar-backdrop, .layar { display: none !important; }
            body, .area { display: block !important; height: auto !important; overflow: visible !important; }
        }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

<?php if (file_exists(__DIR__ . '/sidebar_ortu.php')) include __DIR__ . '/sidebar_ortu.php'; ?>
<div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

<div class="area flex-1 flex flex-col h-full overflow-y-auto w-full">
<main class="p-4 md:p-8 max-w-4xl mx-auto w-full space-y-5">

    <div class="layar flex items-center gap-3">
        <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100">&#9776;</button>
        <div>
            <h1 class="text-xl font-bold text-navy-dark">Laporan Bulanan</h1>
            <p class="text-xs text-gray-500">Gerakan 7 Kebiasaan Anak Indonesia Hebat</p>
        </div>
    </div>

<?php if (!$anak): ?>
    <div class="px-4 py-6 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm">
        Belum ada data anak yang terhubung dengan akun Anda. Hubungi admin sekolah.
    </div>
<?php else: ?>

    <?php if ($flash): ?>
        <div class="layar px-4 py-3 rounded-xl border text-sm <?= $flash[0] === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-700' ?>">
            <?= e($flash[1]) ?>
        </div>
    <?php endif; ?>

    <!-- Pilih anak dan bulan -->
    <section class="layar bg-white p-4 rounded-2xl border border-gray-200">
        <form method="get" class="flex flex-wrap items-end gap-3 text-xs">
            <?php if (count($anak_list) > 1): ?>
                <label class="flex-1 min-w-[180px]">Anak
                    <select name="anak" class="block w-full border border-gray-300 rounded-lg px-3 py-2 mt-1">
                        <?php foreach ($anak_list as $a): ?>
                            <option value="<?= (int) $a['id_siswa'] ?>" <?= (int) $a['id_siswa'] === (int) $anak['id_siswa'] ? 'selected' : '' ?>><?= e($a['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php else: ?>
                <input type="hidden" name="anak" value="<?= (int) $anak['id_siswa'] ?>">
            <?php endif; ?>
            <label class="flex-1 min-w-[180px]">Bulan
                <select name="bulan" class="block w-full border border-gray-300 rounded-lg px-3 py-2 mt-1">
                    <?php foreach ($daftar_bulan as $nilai => $label): ?>
                        <option value="<?= e($nilai) ?>" <?= $nilai === $bulan ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="px-4 py-2 rounded-lg bg-navy-dark text-white font-semibold">Tampilkan</button>
        </form>
    </section>

    <!-- Rapor -->
    <section class="bg-white p-6 rounded-2xl border border-gray-200">
        <div class="flex flex-wrap justify-between items-start gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-navy-dark"><?= e($anak['nama']) ?></h2>
                <p class="text-xs text-gray-500">
                    NISN <?= e($anak['nisn']) ?> &bull; Kelas <?= e($anak['nama_kelas'] ?? '-') ?> &bull; <?= e(nama_bulan_panjang($bulan)) ?>
                </p>
            </div>
            <?php if ($penilaian): ?>
                <button onclick="window.print()" class="layar px-4 py-2 rounded-lg bg-navy-dark text-white text-xs font-semibold">Cetak / Simpan PDF</button>
            <?php endif; ?>
        </div>

        <?php if (!$penilaian): ?>
            <div class="px-4 py-8 rounded-xl bg-gray-50 border border-gray-200 text-center text-sm text-gray-500">
                Laporan bulan <?= e(nama_bulan_panjang($bulan)) ?> belum tersedia.<br>
                <span class="text-xs">Laporan muncul setelah wali kelas menetapkan penilaian bulan ini.</span>
            </div>
        <?php else: ?>
            <div class="flex flex-wrap gap-2 mb-4 text-xs">
                <span class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-semibold">
                    Sudah Terbiasa: <?= $jumlah_terbiasa ?> dari <?= count($penilaian) ?> kebiasaan
                </span>
                <span class="px-3 py-1 rounded-lg bg-blue-50 text-navy-dark">
                    Syarat: minimal <?= (int) $penilaian[0]['batas_hari'] ?> dari <?= (int) $penilaian[0]['jumlah_hari'] ?> hari
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 text-xs text-gray-400 uppercase">
                            <th class="py-3 px-3">Kebiasaan</th>
                            <th class="py-3 px-3 text-center">Hari Terlaksana</th>
                            <th class="py-3 px-3 text-center">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php foreach ($penilaian as $p): ?>
                            <tr>
                                <td class="py-3 px-3 font-medium"><?= e($p['nama_kebiasaan']) ?></td>
                                <td class="py-3 px-3 text-center"><?= (int) $p['hari_terlaksana'] ?> / <?= (int) $p['jumlah_hari'] ?></td>
                                <td class="py-3 px-3 text-center">
                                    <?php if ($p['kategori'] === 'sudah_terbiasa'): ?>
                                        <span class="px-2.5 py-1 text-xs font-bold bg-green-100 text-green-700 rounded-full">Sudah Terbiasa</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-1 text-xs font-bold bg-amber-100 text-amber-700 rounded-full">Belum Terbiasa</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="text-xs text-gray-400 mt-4">
                Ditetapkan oleh <?= e($ditetapkan_oleh) ?> pada <?= e($ditetapkan_pada) ?>.
                Hanya jurnal yang sudah divalidasi wali kelas yang dihitung.
            </p>
        <?php endif; ?>
    </section>

    <!-- Refleksi bulanan -->
    <?php if ($penilaian): ?>
    <section class="bg-white p-6 rounded-2xl border border-gray-200">
        <h2 class="text-base font-bold text-navy-dark">Refleksi Orang Tua/Wali</h2>
        <p class="text-xs text-gray-500 mb-3">
            Tuliskan pengamatan Bapak/Ibu selama bulan ini. Catatan ini menjadi bahan konsultasi dengan wali kelas.
        </p>

        <form method="post" class="layar space-y-3">
            <input type="hidden" name="aksi" value="simpan_refleksi">
            <input type="hidden" name="anak" value="<?= (int) $anak['id_siswa'] ?>">
            <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
            <textarea name="isi" rows="5" maxlength="1000" required
                      placeholder="Contoh: Anak sudah mulai bangun pagi sendiri, tetapi masih perlu diingatkan untuk berolahraga."
                      class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"><?= e($refleksi['isi'] ?? '') ?></textarea>
            <div class="flex flex-wrap justify-between items-center gap-2">
                <span class="text-xs text-gray-400">
                    <?= $refleksi ? 'Terakhir disimpan: ' . e($refleksi['dibuat_pada']) : 'Belum ada refleksi untuk bulan ini.' ?>
                </span>
                <button class="px-4 py-2 rounded-lg bg-primary-blue hover:bg-blue-600 text-white text-sm font-semibold">
                    <?= $refleksi ? 'Perbarui Refleksi' : 'Simpan Refleksi' ?>
                </button>
            </div>
        </form>

        <?php if ($refleksi): ?>
            <div class="hidden print:block mt-3 text-sm whitespace-pre-line"><?= e($refleksi['isi']) ?></div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

<?php endif; ?>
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