<?php
// 1. TAMBAH SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_siswa') {
    $nisn          = trim($_POST['nisn'] ?? '');
    $nama_siswa    = trim($_POST['nama_siswa'] ?? '');
    $id_kelas      = (int) ($_POST['id_kelas'] ?? 0);       
    $id_ortu       = (int) ($_POST['id_orang_tua'] ?? 0);
    $jenis_kelamin = strtolower(trim($_POST['jenis_kelamin'] ?? 'l'));

    if (!in_array($jenis_kelamin, ['l', 'p'], true)) {
        $jenis_kelamin = 'l';
    }

    // BARU: NISN harus 10 digit angka, kelas dan ortu wajib dipilih
    if (!preg_match('/^[0-9]{10}$/', $nisn) || $nama_siswa === '') {
        $flash_error = 'NISN harus 10 digit angka, dan nama wajib diisi.';
    } elseif ($id_kelas <= 0 || $id_ortu <= 0) {
        $flash_error = 'Kelas dan orang tua wajib dipilih.';
    } else {
        try {
            $conn->begin_transaction();                      

            $username_akun = $nisn;                           
            $password_awal = bin2hex(random_bytes(4));        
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
            $stmtSiswa->execute();                            
            $stmtSiswa->close();

            $conn->commit();                                  
            $flash_success = 'Data siswa "' . $nama_siswa . '" berhasil ditambahkan. Username: ' . $username_akun . ' | Password: ' . $password_awal;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();                                
            error_log('tambah_siswa: ' . $e->getMessage());   
            $flash_error = ((int) $e->getCode() === 1062)
                ? 'NISN sudah terdaftar.'
                : 'Gagal menambah data siswa. Coba lagi.';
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
    $pass_baru = isset($_POST['reset_password']) ? bin2hex(random_bytes(4)) : '';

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
    error_log('edit_siswa: ' . $e->getMessage());
    $flash_error = 'Gagal memperbarui data siswa. Coba lagi.';
        }
    }
}

// 3. NONAKTIFKAN SISWA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'nonaktif_siswa') {
    $id_siswa = (int) ($_POST['id_siswa'] ?? 0);

    if ($id_siswa <= 0) {
        $flash_error = 'ID siswa tidak valid.';
    } else {
        try {
            $stmt = $conn->prepare("
            UPDATE siswa
            SET id_kelas = ?, id_ortu = ?, nama = ?, jenis_kelamin = ?, aktif = ?
            WHERE id_siswa = ?
            ");
            $stmt->bind_param('iissii', $id_kelas, $id_ortu, $nama_siswa, $jenis_kelamin, $aktif, $id_siswa);
            $stmt->execute();
            $stmt->close();
            $flash_success = 'Siswa dinonaktifkan. Riwayat jurnal tetap tersimpan.';
        } catch (mysqli_sql_exception $e) {
            error_log('nonaktif_siswa: ' . $e->getMessage());
            $flash_error = 'Gagal menonaktifkan siswa.';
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