<?php
if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// Ambil data orang tua dari sesi login. Kalau bukan orang tua aktif, dilempar ke login.
function ambil_ortu(mysqli $conn): array
{
    if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'orang_tua') {
        header('Location: ../login.php');
        exit;
    }

    $idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);

    $stmt = $conn->prepare("
        SELECT o.id_ortu, o.nama_ortu, o.no_hp
        FROM orang_tua o
        JOIN users u ON u.id_users = o.id_users
        WHERE o.id_users = ? AND u.aktif = 1
        LIMIT 1
    ");
    $stmt->bind_param('i', $idUsers);
    $stmt->execute();
    $ortu = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$ortu) {
        exit('Data orang tua tidak ditemukan atau akun nonaktif.');
    }

    return $ortu;
}

// Semua anak milik orang tua ini (bisa lebih dari satu)
function ambil_anak(mysqli $conn, int $id_ortu): array
{
    $stmt = $conn->prepare("
        SELECT s.id_siswa, s.nama, s.nisn, k.nama_kelas
        FROM siswa s
        LEFT JOIN kelas k ON k.id_kelas = s.id_kelas
        WHERE s.id_ortu = ? AND s.aktif = 1
        ORDER BY s.nama
    ");
    $stmt->bind_param('i', $id_ortu);
    $stmt->execute();
    $anak = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $anak;
}

function ambil_jurnal_milik_ortu(mysqli $conn, int $id_jurnal, int $id_ortu): ?array
{
    $stmt = $conn->prepare("
        SELECT j.id_jurnal, j.tanggal, j.waktu_pengisian, j.status_ortu, j.catatan_ortu,
               j.status_guru, s.id_siswa, s.nama AS nama_siswa, s.nisn
        FROM jurnal_harian j
        JOIN siswa s ON s.id_siswa = j.id_siswa
        WHERE j.id_jurnal = ? AND s.id_ortu = ?
        LIMIT 1
    ");
    $stmt->bind_param('ii', $id_jurnal, $id_ortu);
    $stmt->execute();
    $jurnal = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $jurnal ?: null;
}