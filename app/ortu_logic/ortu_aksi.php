<?php
// 1. TAMBAH ORANG TUA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_ortu') {
    $nama_ortu = trim($_POST['nama_ortu'] ?? '');

    $no_hp = preg_replace('/[^0-9+]/', '', trim($_POST['no_hp'] ?? ''));
    if (str_starts_with($no_hp, '+62')) {
        $no_hp = '0' . substr($no_hp, 3);
    } elseif (str_starts_with($no_hp, '62')) {
        $no_hp = '0' . substr($no_hp, 2);
    }

    if ($nama_ortu === '' || !preg_match('/^08[0-9]{8,12}$/', $no_hp)) {
        $flash_error = 'Nama wajib diisi, dan no. HP harus berformat 08xxxxxxxxxx.';
    } else {
        try {
            $conn->begin_transaction();

            $username_akun = $no_hp;                          // BARU: username = no HP, tanpa "ortu_"
            $password_awal = bin2hex(random_bytes(4));        // BARU
            $password_hash = password_hash($password_awal, PASSWORD_DEFAULT);

            $stmtUser = $conn->prepare("INSERT INTO users (username, password, role, aktif) VALUES (?, ?, 'orang_tua', 1)");
            $stmtUser->bind_param('ss', $username_akun, $password_hash);
            $stmtUser->execute();
            $id_users = (int) $conn->insert_id;
            $stmtUser->close();

            $stmtOrtu = $conn->prepare("INSERT INTO orang_tua (id_users, nama_ortu, no_hp) VALUES (?, ?, ?)");
            $stmtOrtu->bind_param('iss', $id_users, $nama_ortu, $no_hp);
            $stmtOrtu->execute();
            $stmtOrtu->close();

            $conn->commit();
            $flash_success = 'Data orang tua "' . $nama_ortu . '" berhasil ditambahkan. Username: ' . $username_akun . ' | Password: ' . $password_awal;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log('tambah_ortu: ' . $e->getMessage());
            $flash_error = ((int) $e->getCode() === 1062)
                ? 'No. HP sudah terdaftar.'
                : 'Gagal menambah data orang tua. Coba lagi.';
        }
    }
}

// 2. EDIT ORANG TUA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_ortu') {
    $id_ortu    = (int) ($_POST['id_ortu'] ?? 0);
    $nama_ortu  = trim($_POST['nama_ortu'] ?? '');
    $no_hp      = trim($_POST['no_hp'] ?? '');
    $pass_baru = isset($_POST['reset_password']) ? bin2hex(random_bytes(4)) : '';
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
    error_log('edit_ortu: ' . $e->getMessage());
    $flash_error = 'Gagal memperbarui data orang tua. Coba lagi.';
        }
        }
    }


// 3. NONAKTIFKAN SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'nonaktif_ortu') {
    $id_ortu = (int) ($_POST['id_ortu'] ?? 0);

    if ($id_siswa <= 0) {
        $flash_error = 'ID ortu tidak valid.';
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE users u JOIN orang_tua o ON o.id_users = u.id_users
                SET u.aktif = 0
                WHERE o.id_ortu = ?
            ");
            $stmt->bind_param('i', $id_siswa);
            $stmt->execute();
            $stmt->close();
            $flash_success = 'Orang tua dinonaktifkan';
        } catch (mysqli_sql_exception $e) {
            error_log('nonaktif_ortu: ' . $e->getMessage());
            $flash_error = 'Gagal menonaktifkan orang tua.';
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