<?php
declare(strict_types=1);

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function profile_table(string $role): ?string
{
    return match ($role) {
        'admin'     => 'admin',
        'guru'      => 'guru',
        'orang_tua' => 'orang_tua',
        'siswa'     => 'siswa',
        default     => null,
    };
}

// Ambil nama pengguna dari tabel profil sesuai role (id_users)
function load_profile_name(int $idUsers, string $role): string
{
    $columns = [
        'admin'     => ['table' => 'admin',     'col' => 'nama_admin'],
        'guru'      => ['table' => 'guru',      'col' => 'nama_guru'],
        'orang_tua' => ['table' => 'orang_tua', 'col' => 'nama_ortu'],
        'siswa'     => ['table' => 'siswa',     'col' => 'nama'],
    ];

    if (!isset($columns[$role])) {
        return '';
    }

    $table = $columns[$role]['table'];
    $col   = $columns[$role]['col'];

    $stmt = db()->prepare("SELECT {$col} AS nama FROM {$table} WHERE id_users = ? LIMIT 1");
    $stmt->execute([$idUsers]);
    $row = $stmt->fetch();

    return (string) ($row['nama'] ?? '');
}

// Pembatasan percobaan login berbasis sesi
function login_terkunci(): int
{
    $until = (int) ($_SESSION['login_lock_until'] ?? 0);
    return max(0, $until - time());
}

function login_catat_gagal(): void
{
    $maxGagal    = function_exists('config') ? (int) (config('login.max_gagal') ?? 5) : 5;
    $durasiKunci = function_exists('config') ? (int) (config('login.durasi_kunci') ?? 300) : 300;

    $_SESSION['login_gagal'] = (int) ($_SESSION['login_gagal'] ?? 0) + 1;
    if ($_SESSION['login_gagal'] >= $maxGagal) {
        $_SESSION['login_lock_until'] = time() + $durasiKunci;
        $_SESSION['login_gagal'] = 0;
    }
}

// Mengembalikan null jika berhasil, atau string pesan error jika gagal
function attempt_login(string $username, string $password): ?string
{
    if (($sisa = login_terkunci()) > 0) {
        return 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil($sisa / 60) . ' menit.';
    }

    // Normalisasi ringan jika user memasukkan nomor HP dengan tanda hubung/spasi
    $bersih = preg_replace('/[^0-9A-Za-z._@-]/', '', $username);
    $kandidat = array_values(array_unique(array_filter([$username, $bersih], fn($v) => $v !== '')));

    $placeholders = implode(',', array_fill(0, count($kandidat), '?'));
    $stmt = db()->prepare(
        "SELECT id_users, username, password, role, aktif, wajib_ganti_password
         FROM users
         WHERE username IN ({$placeholders})
         LIMIT 1"
    );
    $stmt->execute($kandidat);
    $u = $stmt->fetch();

    // Hash dummy agar waktu respons konsisten meski username tidak ditemukan
    $hash = $u['password'] ?? '$2y$10$usesomesillystringforsaltuQ3Yn1nL0sB8Yb0oT8Z8kq9u6z0h2e';
    $ok   = password_verify($password, $hash);

    if (!$u || !$ok || (int) $u['aktif'] !== 1) {
        login_catat_gagal();
        return 'Username/NISN/NIP/No. HP atau kata sandi salah, atau akun tidak aktif.';
    }

    $idUsers = (int) $u['id_users'];
    $role    = (string) $u['role'];

    session_regenerate_id(true);
    unset($_SESSION['login_gagal'], $_SESSION['login_lock_until']);

    $_SESSION['user'] = [
        'id_user'              => $idUsers,
        'username'             => (string) $u['username'],
        'role'                 => $role,
        'nama'                 => load_profile_name($idUsers, $role),
        'wajib_ganti_password' => (int) ($u['wajib_ganti_password'] ?? 0),
    ];

    db()->prepare('UPDATE users SET terakhir_login = NOW() WHERE id_users = ?')
        ->execute([$idUsers]);

    return null;
}

function do_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function require_login(bool $izinkanBelumGantiPw = false): array
{
    $u = current_user();
    if ($u === null) {
        redirect('login.php');
    }
    if (!$izinkanBelumGantiPw && (int) ($u['wajib_ganti_password'] ?? 0) === 1) {
        redirect('ganti-password.php');
    }
    return $u;
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        if (function_exists('render_header')) {
            render_header('Akses ditolak');
        }
        echo '<div class="card"><h2>403 - Akses ditolak</h2>'
           . '<p>Anda tidak memiliki izin untuk membuka halaman ini.</p>'
           . '<p><a href="' . e(url(home_path($u['role']))) . '">Kembali ke dashboard</a></p></div>';
        if (function_exists('render_footer')) {
            render_footer();
        }
        exit;
    }
    return $u;
}