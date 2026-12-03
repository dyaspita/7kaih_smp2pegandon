<?php
// 1. TAMBAH GURU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_guru') {
    $nip       = trim($_POST['nip'] ?? '');
    $nama_guru = trim($_POST['nama_guru'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $pass_in   = trim($_POST['password'] ?? '');

    if ($nama_guru === '') {
        $flash_error = 'Nama guru wajib diisi.';
    } else {
        try {
            $base_user = $nip !== '' ? $nip : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama_guru));
            if ($base_user === '') {
                $base_user = 'guru';
            }
            $username_akun = $base_user;

            $password_awal = $pass_in !== '' ? $pass_in : 'guru123';
            $password_hash = password_hash($password_awal, PASSWORD_DEFAULT);

            $stmtUser = $conn->prepare("INSERT INTO users (username, password, role, aktif) VALUES (?, ?, 'guru', 1)");
            $stmtUser->bind_param('ss', $username_akun, $password_hash);
            $stmtUser->execute();
            $id_users = (int) $conn->insert_id;
            $stmtUser->close();

            $nip_val   = $nip !== '' ? $nip : null;
            $no_hp_val = $no_hp !== '' ? $no_hp : null;

            $stmtGuru = $conn->prepare("INSERT INTO guru (id_users, nip, nama_guru, no_hp) VALUES (?, ?, ?, ?)");
            $stmtGuru->bind_param('isss', $id_users, $nip_val, $nama_guru, $no_hp_val);

            if ($stmtGuru->execute()) {
                $flash_success = 'Data guru "' . $nama_guru . '" berhasil ditambahkan. Username: ' . $username_akun . ' | Password: ' . $password_awal;
            } else {
                $flash_error = 'Gagal menambah data guru.';
            }
            $stmtGuru->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menambah data guru: ' . $e->getMessage();
        }
    }
}

// 2. EDIT GURU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_guru') {
    $id_guru    = (int) ($_POST['id_guru'] ?? 0);
    $nip        = trim($_POST['nip'] ?? '');
    $nama_guru  = trim($_POST['nama_guru'] ?? '');
    $no_hp      = trim($_POST['no_hp'] ?? '');
    $pass_baru  = trim($_POST['password_baru'] ?? '');
    $aktif_akun = isset($_POST['aktif_akun']) ? 1 : 0;

    if ($id_guru <= 0 || $nama_guru === '') {
        $flash_error = 'Data edit tidak valid. Nama guru wajib diisi.';
    } else {
        try {
            $nip_val   = $nip !== '' ? $nip : null;
            $no_hp_val = $no_hp !== '' ? $no_hp : null;

            $stmt = $conn->prepare("UPDATE guru SET nip = ?, nama_guru = ?, no_hp = ? WHERE id_guru = ?");
            $stmt->bind_param('sssi', $nip_val, $nama_guru, $no_hp_val, $id_guru);
            $stmt->execute();
            $stmt->close();

            $stmtGet = $conn->prepare("SELECT id_users FROM guru WHERE id_guru = ? LIMIT 1");
            $stmtGet->bind_param('i', $id_guru);
            $stmtGet->execute();
            $resGet = $stmtGet->get_result();
            if ($rowGet = $resGet->fetch_assoc()) {
                $id_users = (int) ($rowGet['id_users'] ?? 0);
                if ($id_users > 0) {
                    if ($pass_baru !== '') {
                        $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
                        $stmtUser = $conn->prepare("UPDATE users SET password = ?, aktif = ? WHERE id_users = ?");
                        $stmtUser->bind_param('sii', $hash_baru, $aktif_akun, $id_users);
                    } else {
                        $stmtUser = $conn->prepare("UPDATE users SET aktif = ? WHERE id_users = ?");
                        $stmtUser->bind_param('ii', $aktif_akun, $id_users);
                    }
                    $stmtUser->execute();
                    $stmtUser->close();
                }
            }
            $stmtGet->close();

            $msg = 'Data guru "' . $nama_guru . '" berhasil diperbarui.';
            if ($pass_baru !== '') {
                $msg .= ' Password baru: ' . $pass_baru;
            }
            $flash_success = $msg;
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal memperbarui data guru: ' . $e->getMessage();
        }
    }
}

// 3. HAPUS GURU
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_guru') {
    $id_guru = (int) ($_POST['id_guru'] ?? 0);

    if ($id_guru <= 0) {
        $flash_error = 'ID guru tidak valid.';
    } else {
        try {
            $id_users = 0;
            $stmtGet = $conn->prepare("SELECT id_users FROM guru WHERE id_guru = ? LIMIT 1");
            $stmtGet->bind_param('i', $id_guru);
            $stmtGet->execute();
            $resGet = $stmtGet->get_result();
            if ($rowGet = $resGet->fetch_assoc()) {
                $id_users = (int) ($rowGet['id_users'] ?? 0);
            }
            $stmtGet->close();

            $stmtDel = $conn->prepare("DELETE FROM guru WHERE id_guru = ?");
            $stmtDel->bind_param('i', $id_guru);

            if ($stmtDel->execute()) {
                if ($id_users > 0) {
                    $stmtDelUser = $conn->prepare("DELETE FROM users WHERE id_users = ?");
                    $stmtDelUser->bind_param('i', $id_users);
                    $stmtDelUser->execute();
                    $stmtDelUser->close();
                }
                $flash_success = 'Data guru berhasil dihapus.';
            } else {
                $flash_error = 'Gagal menghapus data guru.';
            }
            $stmtDel->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menghapus data guru: ' . $e->getMessage();
        }
    }
}

// 4. EXPORT EXCEL (dipanggil setelah $rows_guru siap di data_guru_logic.php)
if (isset($run_export_excel) && $run_export_excel === true) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_guru_7kaih_' . date('Ymd_His') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "<table border='1'>";
    echo "<tr>
            <th>No</th>
            <th>NIP</th>
            <th>Nama Guru</th>
            <th>Username</th>
            <th>No. HP</th>
            <th>Status Akun</th>
          </tr>";

    foreach ($rows_guru as $i => $g) {
        $statusLabel = ((int) ($g['status_akun'] ?? 1) === 1) ? 'Aktif' : 'Nonaktif';
        echo "<tr>
                <td>" . ($i + 1) . "</td>
                <td>" . e((string) ($g['nip'] ?: '-')) . "</td>
                <td>" . e((string) ($g['nama_guru'] ?? '-')) . "</td>
                <td>" . e((string) ($g['username'] ?? '-')) . "</td>
                <td>" . e((string) ($g['no_hp'] ?: '-')) . "</td>
                <td>" . e($statusLabel) . "</td>
              </tr>";
    }

    echo "</table>";
    exit;
}