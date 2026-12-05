<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../public/login.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header("Location: ../public/login.php?error=Username dan password wajib diisi!");
    exit;
}

// 1. Cari akun di tabel users berdasarkan username (NISN / NIP / No. HP)
$stmt = $conn->prepare("SELECT id_users, username, password, role, aktif, wajib_ganti_password FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// 2. Cek akun ada, aktif, dan password cocok dengan hash
if (!$user || (int) $user['aktif'] !== 1 || !password_verify($password, $user['password'])) {
$_SESSION['login_error'] = 'Username atau password salah!';
$_SESSION['old_username'] = $username;
header("Location: ../public/login.php");    
exit;
}

// 3. Ambil nama profil sesuai role dari tabel masing-masing
$idUsers = (int)$user['id_users'];
$role    = $user['role'];
$nama    = $user['username'];

if ($role === 'siswa') {
    $q = $conn->prepare("SELECT nama FROM siswa WHERE id_users = ? LIMIT 1");
} elseif ($role === 'guru') {
    $q = $conn->prepare("SELECT nama_guru AS nama FROM guru WHERE id_users = ? LIMIT 1");
} elseif ($role === 'orang_tua') {
    $q = $conn->prepare("SELECT nama_ortu AS nama FROM orang_tua WHERE id_users = ? LIMIT 1");
} elseif ($role === 'admin') {
    $q = $conn->prepare("SELECT nama_admin AS nama FROM admin WHERE id_users = ? LIMIT 1");
} else {
    $q = null;
}

if ($q) {
    $q->bind_param("i", $idUsers);
    $q->execute();
    $resProfil = $q->get_result();
    if ($rowProfil = $resProfil->fetch_assoc()) {
        $nama = $rowProfil['nama'] ?? $nama;
    }
}

if (!in_array($role, ['siswa', 'orang_tua', 'guru', 'admin'], true)) {
    header("Location: ../public/login.php?error=Akun tidak dapat digunakan!");
    exit;
}

// 4. Simpan data ke session & update terakhir_login
session_regenerate_id(true);
$_SESSION['user'] = [
    'id_users'             => $idUsers,
    'username'             => $user['username'],
    'role'                 => $role,
    'nama'                 => $nama,
    'wajib_ganti_password' => (int)($user['wajib_ganti_password'] ?? 0),
];

$upd = $conn->prepare("UPDATE users SET terakhir_login = NOW() WHERE id_users = ?");
$upd->bind_param("i", $idUsers);
$upd->execute();

$tujuan = match ($role) {
    'siswa'     => '../public/siswa/beranda_siswa.php',
    'orang_tua' => '../public/orang_tua_siswa/beranda_ortu.php',
    'guru'      => '../public/guru/beranda_guru.php',
    'admin'     => '../public/admin/beranda_admin.php',
    default     => '../public/login.php',
};

header("Location: " . $tujuan);
exit;

?>