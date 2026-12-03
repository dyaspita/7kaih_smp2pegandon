<?php
// 1. TAMBAH SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_siswa') {
    $nisn          = trim($_POST['nisn'] ?? '');
    $nama_siswa    = trim($_POST['nama_siswa'] ?? '');
    $id_kelas      = !empty($_POST['id_kelas']) ? (int) $_POST['id_kelas'] : 0;
    $id_ortu       = !empty($_POST['id_orang_tua']) ? (int) $_POST['id_orang_tua'] : 0;
    $jenis_kelamin = strtolower(trim($_POST['jenis_kelamin'] ?? 'l'));
    $pass_in       = trim($_POST['password'] ?? '');

    if (!in_array($jenis_kelamin, ['l', 'p'], true)) {
        $jenis_kelamin = 'l';
    }

    if ($nisn === '' || $nama_siswa === '') {
        $flash_error = 'NISN dan Nama Lengkap Siswa wajib diisi.';
    } else {
        try {
            $username_akun = preg_replace('/[^a-zA-Z0-9_]/', '', $nisn);
            if ($username_akun === '') {
                $username_akun = 'siswa_' . rand(100, 999);
            }

            $password_awal = $pass_in !== '' ? $pass_in : 'siswa123';
            $password_hash = password_hash($password_awal, PASSWORD_DEFAULT);

            $stmtUser = $conn->prepare("INSERT INTO users (username, password, role, aktif) VALUES (?, ?, 'siswa', 1)");
            $stmtUser->bind_param('ss', $username_akun, $password_hash);
            $stmtUser->execute();
            $id_users = (int) $conn->insert_id;
            $stmtUser->close();

            $stmtSiswa = $conn->prepare("
                INSERT INTO siswa (id_users, id_kelas, id_ortu, nisn, nama, jenis_kelamin, aktif)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");
            $stmtSiswa->bind_param('iiisss', $id_users, $id_kelas, $id_ortu, $nisn, $nama_siswa, $jenis_kelamin);

            if ($stmtSiswa->execute()) {
                $flash_success = 'Data siswa "' . $nama_siswa . '" berhasil ditambahkan. Username: ' . $username_akun . ' | Password: ' . $password_awal;
            } else {
                $flash_error = 'Gagal menambah data siswa.';
            }
            $stmtSiswa->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menambah data siswa: ' . $e->getMessage();
        }
    }
}

// 2. EDIT SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_siswa') {
    $id_siswa      = (int) ($_POST['id_siswa'] ?? 0);
    $nisn          = trim($_POST['nisn'] ?? '');
    $nama_siswa    = trim($_POST['nama_siswa'] ?? '');
    $id_kelas      = !empty($_POST['id_kelas']) ? (int) $_POST['id_kelas'] : 0;
    $id_ortu       = !empty($_POST['id_orang_tua']) ? (int) $_POST['id_orang_tua'] : 0;
    $jenis_kelamin = strtolower(trim($_POST['jenis_kelamin'] ?? 'l'));
    $aktif         = isset($_POST['aktif']) ? 1 : 0;
    $pass_baru     = trim($_POST['password_baru'] ?? '');

    if (!in_array($jenis_kelamin, ['l', 'p'], true)) {
        $jenis_kelamin = 'l';
    }

    if ($id_siswa <= 0 || $nisn === '' || $nama_siswa === '') {
        $flash_error = 'Data edit tidak valid. NISN dan Nama Siswa wajib diisi.';
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE siswa
                SET id_kelas = ?, id_ortu = ?, nisn = ?, nama = ?, jenis_kelamin = ?, aktif = ?
                WHERE id_siswa = ?
            ");
            $stmt->bind_param('iisssii', $id_kelas, $id_ortu, $nisn, $nama_siswa, $jenis_kelamin, $aktif, $id_siswa);
            $stmt->execute();
            $stmt->close();

            $stmtGet = $conn->prepare("SELECT id_users FROM siswa WHERE id_siswa = ? LIMIT 1");
            $stmtGet->bind_param('i', $id_siswa);
            $stmtGet->execute();
            $resGet = $stmtGet->get_result();
            if ($rowGet = $resGet->fetch_assoc()) {
                $id_users = (int) ($rowGet['id_users'] ?? 0);
                if ($id_users > 0) {
                    if ($pass_baru !== '') {
                        $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
                        $stmtUser = $conn->prepare("UPDATE users SET password = ?, aktif = ? WHERE id_users = ?");
                        $stmtUser->bind_param('sii', $hash_baru, $aktif, $id_users);
                    } else {
                        $stmtUser = $conn->prepare("UPDATE users SET aktif = ? WHERE id_users = ?");
                        $stmtUser->bind_param('ii', $aktif, $id_users);
                    }
                    $stmtUser->execute();
                    $stmtUser->close();
                }
            }
            $stmtGet->close();

            $msg = 'Data siswa "' . $nama_siswa . '" berhasil diperbarui.';
            if ($pass_baru !== '') {
                $msg .= ' Password baru: ' . $pass_baru;
            }
            $flash_success = $msg;
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal memperbarui data siswa: ' . $e->getMessage();
        }
    }
}

// 3. HAPUS SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_siswa') {
    $id_siswa = (int) ($_POST['id_siswa'] ?? 0);

    if ($id_siswa <= 0) {
        $flash_error = 'ID siswa tidak valid.';
    } else {
        try {
            $id_users = 0;
            $stmtGet = $conn->prepare("SELECT id_users FROM siswa WHERE id_siswa = ? LIMIT 1");
            $stmtGet->bind_param('i', $id_siswa);
            $stmtGet->execute();
            $resGet = $stmtGet->get_result();
            if ($rowGet = $resGet->fetch_assoc()) {
                $id_users = (int) ($rowGet['id_users'] ?? 0);
            }
            $stmtGet->close();

            $stmtDel = $conn->prepare("DELETE FROM siswa WHERE id_siswa = ?");
            $stmtDel->bind_param('i', $id_siswa);

            if ($stmtDel->execute()) {
                if ($id_users > 0) {
                    $stmtDelUser = $conn->prepare("DELETE FROM users WHERE id_users = ?");
                    $stmtDelUser->bind_param('i', $id_users);
                    $stmtDelUser->execute();
                    $stmtDelUser->close();
                }
                $flash_success = 'Data siswa berhasil dihapus.';
            } else {
                $flash_error = 'Gagal menghapus data siswa.';
            }
            $stmtDel->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menghapus data siswa: ' . $e->getMessage();
        }
    }
}

// 4. EXPORT EXCEL
if (isset($run_export_excel) && $run_export_excel === true) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_siswa_7kaih_' . date('Ymd_His') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "<table border='1'>";
    echo "<tr>
            <th>No</th>
            <th>NISN</th>
            <th>Nama Siswa</th>
            <th>Username</th>
            <th>Kelas</th>
            <th>JK</th>
            <th>Status</th>
          </tr>";

    foreach ($rows_siswa as $i => $s) {
        $statusLabel = ((int) ($s['aktif'] ?? 1) === 1) ? 'Aktif' : 'Nonaktif';
        $jkLabel     = strtoupper((string) ($s['jenis_kelamin'] ?? 'L'));
        echo "<tr>
                <td>" . ($i + 1) . "</td>
                <td>" . e((string) ($s['nisn'] ?? '-')) . "</td>
                <td>" . e((string) ($s['nama'] ?? '-')) . "</td>
                <td>" . e((string) ($s['username'] ?? '-')) . "</td>
                <td>" . e((string) ($s['nama_kelas'] ?? '-')) . "</td>
                <td>" . e($jkLabel) . "</td>
                <td>" . e($statusLabel) . "</td>
              </tr>";
    }

    echo "</table>";
    exit;
}