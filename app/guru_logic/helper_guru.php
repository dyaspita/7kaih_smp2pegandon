<?php
// Fungsi bantu untuk halaman guru. Dipakai setelah session_start() dan koneksi.php.
date_default_timezone_set('Asia/Jakarta');

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// Penjaga halaman + data guru yang login
function guru_login(mysqli $conn): array
{
    if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'guru') {
        header('Location: ../login.php');
        exit;
    }
    $idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);
    $stmt = $conn->prepare("SELECT id_guru, nama_guru FROM guru WHERE id_users = ? LIMIT 1");
    $stmt->bind_param('i', $idUsers);
    $stmt->execute();
    $guru = $stmt->get_result()->fetch_assoc();
    if (!$guru) {
        exit('Data guru tidak ditemukan.');
    }
    return $guru;
}

// Kelas yang diwalikan (tahun ajaran dengan id terbesar)
function kelas_wali(mysqli $conn, int $id_guru): ?array
{
    $stmt = $conn->prepare("SELECT id_kelas, nama_kelas FROM kelas WHERE id_guru = ? ORDER BY id_tahun_ajaran DESC LIMIT 1");
    $stmt->bind_param('i', $id_guru);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

// Dipakai di halaman detail/validasi: jurnal ini milik siswa kelas saya?
function jurnal_milik_kelas(mysqli $conn, int $id_jurnal, int $id_kelas): bool
{
    $stmt = $conn->prepare("SELECT 1 FROM jurnal_harian j JOIN siswa s ON s.id_siswa = j.id_siswa WHERE j.id_jurnal = ? AND s.id_kelas = ?");
    $stmt->bind_param('ii', $id_jurnal, $id_kelas);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_row();
}