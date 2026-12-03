<?php
// 1. TAMBAH ORANG TUA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_ortu') {
    $nama_ortu = trim($_POST['nama_ortu'] ?? '');
    $no_hp     = trim($_POST['no_hp'] ?? '');
    $pass_in   = trim($_POST['password'] ?? '');

    if ($nama_ortu === '') {
        $flash_error = 'Nama orang tua / wali wajib diisi.';
    } else {
        try {
            $base_user = $no_hp !== ''
                ? preg_replace('/[^0-9]/', '', $no_hp)
                : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nama_ortu));
            if ($base_user === '') {
                $base_user = 'ortu';
            }
            $username_akun = 'ortu_' . $base_user;

            $password_awal = $pass_in !== '' ? $pass_in : 'ortu123';
            $password_hash = password_hash($password_awal, PASSWORD_DEFAULT);

            $stmtUser = $conn->prepare("INSERT INTO users (username, password, role, aktif) VALUES (?, ?, 'orang_tua', 1)");
            $stmtUser->bind_param('ss', $username_akun, $password_hash);
            $stmtUser->execute();
            $id_users = (int) $conn->insert_id;
            $stmtUser->close();

            $no_hp_val = $no_hp !== '' ? $no_hp : null;

            $stmtOrtu = $conn->prepare("INSERT INTO orang_tua (id_users, nama_ortu, no_hp) VALUES (?, ?, ?)");
            $stmtOrtu->bind_param('iss', $id_users, $nama_ortu, $no_hp_val);

            if ($stmtOrtu->execute()) {
                $flash_success = 'Data orang tua "' . $nama_ortu . '" berhasil ditambahkan. Username: ' . $username_akun . ' | Password: ' . $password_awal;
            } else {
                $flash_error = 'Gagal menambah data orang tua.';
            }
            $stmtOrtu->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menambah data orang tua: ' . $e->getMessage();
        }
    }
}

// 2. EDIT ORANG TUA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_ortu') {
    $id_ortu    = (int) ($_POST['id_ortu'] ?? 0);
    $nama_ortu  = trim($_POST['nama_ortu'] ?? '');
    $no_hp      = trim($_POST['no_hp'] ?? '');
    $pass_baru  = trim($_POST['password_baru'] ?? '');
    $aktif_akun = isset($_POST['aktif_akun']) ? 1 : 0;

    if ($id_ortu <= 0 || $nama_ortu === '') {
        $flash_error = 'Data edit tidak valid. Nama orang tua wajib diisi.';
    } else {
        try {
            $no_hp_val = $no_hp !== '' ? $no_hp : null;

            $stmt = $conn->prepare("UPDATE orang_tua SET nama_ortu = ?, no_hp = ? WHERE id_ortu = ?");
            $stmt->bind_param('ssi', $nama_ortu, $no_hp_val, $id_ortu);
            $stmt->execute();
            $stmt->close();

            $stmtGet = $conn->prepare("SELECT id_users FROM orang_tua WHERE id_ortu = ? LIMIT 1");
            $stmtGet->bind_param('i', $id_ortu);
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

            $msg = 'Data orang tua "' . $nama_ortu . '" berhasil diperbarui.';
            if ($pass_baru !== '') {
                $msg .= ' Password baru: ' . $pass_baru;
            }
            $flash_success = $msg;
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal memperbarui data orang tua: ' . $e->getMessage();
        }
    }
}

// 3. HAPUS ORANG TUA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_ortu') {
    $id_ortu = (int) ($_POST['id_ortu'] ?? 0);

    if ($id_ortu <= 0) {
        $flash_error = 'ID orang tua tidak valid.';
    } else {
        try {
            $id_users = 0;
            $stmtGet = $conn->prepare("SELECT id_users FROM orang_tua WHERE id_ortu = ? LIMIT 1");
            $stmtGet->bind_param('i', $id_ortu);
            $stmtGet->execute();
            $resGet = $stmtGet->get_result();
            if ($rowGet = $resGet->fetch_assoc()) {
                $id_users = (int) ($rowGet['id_users'] ?? 0);
            }
            $stmtGet->close();

            $stmtDel = $conn->prepare("DELETE FROM orang_tua WHERE id_ortu = ?");
            $stmtDel->bind_param('i', $id_ortu);

            if ($stmtDel->execute()) {
                if ($id_users > 0) {
                    $stmtDelUser = $conn->prepare("DELETE FROM users WHERE id_users = ?");
                    $stmtDelUser->bind_param('i', $id_users);
                    $stmtDelUser->execute();
                    $stmtDelUser->close();
                }
                $flash_success = 'Data orang tua berhasil dihapus.';
            } else {
                $flash_error = 'Gagal menghapus data orang tua.';
            }
            $stmtDel->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menghapus data orang tua: ' . $e->getMessage();
        }
    }
}

// 4. EXPORT EXCEL
if (isset($run_export_excel) && $run_export_excel === true) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_orang_tua_7kaih_' . date('Ymd_His') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "<table border='1'>";
    echo "<tr>
            <th>No</th>
            <th>Nama Orang Tua / Wali</th>
            <th>Username</th>
            <th>No. HP</th>
            <th>Nama Siswa</th>
            <th>Status Akun</th>
          </tr>";

    foreach ($rows_ortu as $i => $o) {
        $statusLabel = ((int) ($o['status_akun'] ?? 1) === 1) ? 'Aktif' : 'Nonaktif';
        echo "<tr>
                <td>" . ($i + 1) . "</td>
                <td>" . e((string) ($o['nama_ortu'] ?? '-')) . "</td>
                <td>" . e((string) ($o['username'] ?? '-')) . "</td>
                <td>" . e((string) ($o['no_hp'] ?: '-')) . "</td>
                <td>" . e((string) ($o['nama_siswa'] ?: '-')) . "</td>
                <td>" . e($statusLabel) . "</td>
              </tr>";
    }

    echo "</table>";
    exit;
}