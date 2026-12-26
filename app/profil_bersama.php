<?php
// Dipanggil dari profil_siswa.php, profil_guru.php, profil_ortu.php, dan profil_admin.php.
// Variabel yang harus sudah ada: $peran, $sidebar, $judul_portal
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Penjaga halaman: hanya peran yang sesuai
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== $peran) {
    header('Location: ../login.php');
    exit;
}

if (!function_exists('e')) {
    function e(?string $value): string {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ambil')) {
    function ambil(mysqli $conn, string $sql, string $tipe = '', ...$nilai): array {
        $stmt = $conn->prepare($sql);
        if ($tipe !== '') $stmt->bind_param($tipe, ...$nilai);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// id_users selalu dari sesi login, bukan dari formulir atau URL
$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);

// ===== GANTI KATA SANDI =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'ganti_password') {
    $lama  = (string) ($_POST['password_lama'] ?? '');
    $baru  = (string) ($_POST['password_baru'] ?? '');
    $ulang = (string) ($_POST['konfirmasi'] ?? '');

    $row = ambil($conn, "SELECT password FROM users WHERE id_users = ? LIMIT 1", 'i', $idUsers)[0] ?? null;

    if (!$row || !password_verify($lama, $row['password'])) {
        $_SESSION['flash_profil'] = ['err', 'Kata sandi saat ini salah.'];
    } elseif (strlen($baru) < 8) {
        $_SESSION['flash_profil'] = ['err', 'Kata sandi baru minimal 8 karakter.'];
    } elseif ($baru !== $ulang) {
        $_SESSION['flash_profil'] = ['err', 'Konfirmasi kata sandi tidak sama.'];
    } elseif ($baru === $lama) {
        $_SESSION['flash_profil'] = ['err', 'Kata sandi baru tidak boleh sama dengan yang lama.'];
    } else {
        try {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ?, wajib_ganti_password = 0 WHERE id_users = ?");
            $stmt->bind_param('si', $hash, $idUsers);
            $stmt->execute();
            $stmt->close();
            session_regenerate_id(true);
            $_SESSION['flash_profil'] = ['ok', 'Kata sandi berhasil diganti.'];
        } catch (mysqli_sql_exception $ex) {
            error_log('ganti_password: ' . $ex->getMessage());
            $_SESSION['flash_profil'] = ['err', 'Gagal mengganti kata sandi. Coba lagi.'];
        }
    }
    header('Location: ' . basename($_SERVER['PHP_SELF'])); // supaya F5 tidak mengirim ulang
    exit;
}

$flash = $_SESSION['flash_profil'] ?? null;
unset($_SESSION['flash_profil']);

// ===== DATA PROFIL PER PERAN =====
$nama  = (string) ($_SESSION['user']['nama'] ?? '-');
$baris = [['Username', (string) ($_SESSION['user']['username'] ?? '-')]];

if ($peran === 'siswa') {
    $d = ambil($conn, "
        SELECT s.nama, s.nisn, s.jenis_kelamin, k.nama_kelas, o.nama_ortu
        FROM siswa s
        LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
        LEFT JOIN orang_tua o ON o.id_ortu = s.id_ortu
        WHERE s.id_users = ? LIMIT 1
    ", 'i', $idUsers)[0] ?? [];
    $nama    = (string) ($d['nama'] ?? $nama);
    $baris[] = ['NISN', (string) ($d['nisn'] ?? '-')];
    $baris[] = ['Jenis kelamin', strtolower((string) ($d['jenis_kelamin'] ?? '')) === 'p' ? 'Perempuan' : 'Laki-laki'];
    $baris[] = ['Kelas', (string) ($d['nama_kelas'] ?? '-')];
    $baris[] = ['Orang tua/wali', (string) ($d['nama_ortu'] ?? '-')];

} elseif ($peran === 'guru') {
    $d = ambil($conn, "
        SELECT g.nama_guru, g.nip, g.no_hp, k.nama_kelas
        FROM guru g
        LEFT JOIN kelas k ON k.id_guru = g.id_guru
             AND k.id_tahun_ajaran IN (SELECT id_tahun_ajaran FROM tahun_ajaran WHERE aktif = 1)
        WHERE g.id_users = ? LIMIT 1
    ", 'i', $idUsers)[0] ?? [];
    $nama    = (string) ($d['nama_guru'] ?? $nama);
    $baris[] = ['NIP', (string) ($d['nip'] ?? '-')];
    $baris[] = ['No. HP', (string) ($d['no_hp'] ?? '-')];
    $baris[] = ['Wali kelas', (string) ($d['nama_kelas'] ?? 'Belum ditetapkan')];

} elseif ($peran === 'orang_tua') {
    $d = ambil($conn, "SELECT id_ortu, nama_ortu, no_hp FROM orang_tua WHERE id_users = ? LIMIT 1", 'i', $idUsers)[0] ?? [];
    $nama    = (string) ($d['nama_ortu'] ?? $nama);
    $baris[] = ['No. HP', (string) ($d['no_hp'] ?? '-')];

    $anak = ambil($conn, "
        SELECT s.nama, k.nama_kelas
        FROM siswa s LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
        WHERE s.id_ortu = ? AND s.aktif = 1 ORDER BY s.nama
    ", 'i', (int) ($d['id_ortu'] ?? 0));
    $teks_anak = [];
    foreach ($anak as $a) {
        $teks_anak[] = $a['nama'] . ' (' . ($a['nama_kelas'] ?? '-') . ')';
    }
    $baris[] = ['Anak', $teks_anak ? implode(', ', $teks_anak) : 'Belum terhubung'];

} elseif ($peran === 'admin') {
    $d = ambil($conn, "SELECT nama_admin FROM admin WHERE id_users = ? LIMIT 1", 'i', $idUsers)[0] ?? [];
    $nama    = (string) ($d['nama_admin'] ?? $nama);
    $baris[] = ['Peran', 'Administrator'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - <?= e($judul_portal) ?> 7KAIH</title>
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

<?php if (file_exists($sidebar)) include $sidebar; ?>
<div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

<div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

    <header class="bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center shadow-sm">
        <div class="flex items-center space-x-3">
            <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark">&#9776;</button>
            <div>
                <h1 class="text-base md:text-lg font-bold text-navy-dark">Profil</h1>
                <p class="text-xs text-gray-500 hidden sm:block"><?= e($judul_portal) ?> &bull; Gerakan 7 Kebiasaan Anak Indonesia Hebat</p>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-navy-dark font-bold text-sm">
                <?= e(mb_substr($nama, 0, 1)) ?>
            </div>
            <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama) ?></span>
        </div>
    </header>

    <main class="p-4 md:p-8 max-w-3xl mx-auto w-full space-y-5">

        <?php if ($flash): ?>
            <div class="px-4 py-3 rounded-xl border text-sm <?= $flash[0] === 'ok' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-700' ?>">
                <?= e($flash[1]) ?>
            </div>
        <?php endif; ?>

        <!-- Data akun -->
        <section class="bg-white p-6 rounded-2xl border border-gray-200">
            <div class="flex items-center gap-4 mb-5">
                <div class="w-14 h-14 rounded-full bg-pale-blue border border-light-blue flex items-center justify-center text-navy-dark font-bold text-xl">
                    <?= e(mb_substr($nama, 0, 1)) ?>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-800"><?= e($nama) ?></h2>
                    <p class="text-xs text-gray-500"><?= e($judul_portal) ?></p>
                </div>
            </div>

            <dl class="divide-y divide-gray-100 text-sm">
                <?php foreach ($baris as [$label, $nilai]): ?>
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-gray-500"><?= e($label) ?></dt>
                        <dd class="font-medium text-gray-800 text-right"><?= e($nilai) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>

            <p class="text-xs text-gray-400 mt-4">
                Data di atas dikelola oleh admin sekolah. Kalau ada yang keliru, hubungi admin.
            </p>
        </section>

        <!-- Ganti kata sandi -->
        <section class="bg-white p-6 rounded-2xl border border-gray-200">
            <h2 class="text-base font-bold text-navy-dark">Ganti Kata Sandi</h2>
            <p class="text-xs text-gray-500 mb-4">Disarankan mengganti kata sandi awal dari admin dengan kata sandi buatan sendiri.</p>

            <form method="post" class="space-y-3">
                <input type="hidden" name="aksi" value="ganti_password">

                <label class="block text-xs font-semibold text-gray-600">Kata sandi saat ini
                    <input type="password" name="password_lama" required autocomplete="current-password"
                           class="block w-full mt-1 px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl text-sm font-normal focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </label>
                <label class="block text-xs font-semibold text-gray-600">Kata sandi baru (minimal 8 karakter)
                    <input type="password" name="password_baru" required minlength="8" autocomplete="new-password"
                           class="block w-full mt-1 px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl text-sm font-normal focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </label>
                <label class="block text-xs font-semibold text-gray-600">Ulangi kata sandi baru
                    <input type="password" name="konfirmasi" required minlength="8" autocomplete="new-password"
                           class="block w-full mt-1 px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl text-sm font-normal focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </label>

                <button type="submit" class="px-5 py-2.5 rounded-xl bg-navy-dark hover:bg-blue-900 text-white text-sm font-semibold transition">
                    Simpan Kata Sandi
                </button>
            </form>
        </section>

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