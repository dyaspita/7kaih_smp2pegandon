<?php
// 1. TAMBAH TAHUN AJARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_tahun_ajaran') {
    $nama_ta = trim($_POST['nama_tahun_ajaran'] ?? '');
    $mulai   = trim($_POST['tanggal_mulai'] ?? '');
    $selesai = trim($_POST['tanggal_selesai'] ?? '');
    $aktif   = isset($_POST['aktif']) ? 1 : 0;

    if ($nama_ta === '' || $mulai === '' || $selesai === '') {
        $flash_error = 'Nama tahun ajaran, tanggal mulai, dan tanggal selesai wajib diisi.';
    } else {
        try {
            if ($aktif === 1) {
                $conn->query("UPDATE tahun_ajaran SET aktif = 0");
            }
            $stmt = $conn->prepare("INSERT INTO tahun_ajaran (nama_tahun_ajaran, tanggal_mulai, tanggal_selesai, aktif) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('sssi', $nama_ta, $mulai, $selesai, $aktif);
            if ($stmt->execute()) {
                $flash_success = 'Tahun ajaran "' . $nama_ta . '" berhasil ditambahkan.';
            } else {
                $flash_error = 'Gagal menambah tahun ajaran.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menambah tahun ajaran: ' . $e->getMessage();
        }
    }
}

// 2. EDIT TAHUN AJARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_tahun_ajaran') {
    $id_ta   = (int) ($_POST['id_tahun_ajaran'] ?? 0);
    $nama_ta = trim($_POST['nama_tahun_ajaran'] ?? '');
    $mulai   = trim($_POST['tanggal_mulai'] ?? '');
    $selesai = trim($_POST['tanggal_selesai'] ?? '');
    $aktif   = isset($_POST['aktif']) ? 1 : 0;

    if ($id_ta <= 0 || $nama_ta === '' || $mulai === '' || $selesai === '') {
        $flash_error = 'Data edit tahun ajaran tidak lengkap.';
    } else {
        try {
            if ($aktif === 1) {
                $conn->query("UPDATE tahun_ajaran SET aktif = 0");
            }
            $stmt = $conn->prepare("UPDATE tahun_ajaran SET nama_tahun_ajaran = ?, tanggal_mulai = ?, tanggal_selesai = ?, aktif = ? WHERE id_tahun_ajaran = ?");
            $stmt->bind_param('sssii', $nama_ta, $mulai, $selesai, $aktif, $id_ta);
            if ($stmt->execute()) {
                $flash_success = 'Tahun ajaran "' . $nama_ta . '" berhasil diperbarui.';
            } else {
                $flash_error = 'Gagal memperbarui tahun ajaran.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal memperbarui tahun ajaran: ' . $e->getMessage();
        }
    }
}

// 3. HAPUS TAHUN AJARAN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_tahun_ajaran') {
    $id_ta = (int) ($_POST['id_tahun_ajaran'] ?? 0);
    if ($id_ta <= 0) {
        $flash_error = 'ID tahun ajaran tidak valid.';
    } else {
        try {
            $stmt = $conn->prepare("DELETE FROM tahun_ajaran WHERE id_tahun_ajaran = ?");
            $stmt->bind_param('i', $id_ta);
            if ($stmt->execute()) {
                $flash_success = 'Tahun ajaran berhasil dihapus.';
            } else {
                $flash_error = 'Gagal menghapus tahun ajaran.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menghapus tahun ajaran: ' . $e->getMessage();
        }
    }
}

// 4. TAMBAH KELAS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah_kelas') {
    $nama_kelas      = trim($_POST['nama_kelas'] ?? '');
    $id_tahun_ajaran = (int) ($_POST['id_tahun_ajaran'] ?? 0);
    $id_guru         = (int) ($_POST['id_guru'] ?? 0);

    if ($nama_kelas === '' || $id_tahun_ajaran <= 0) {
        $flash_error = 'Nama kelas dan tahun ajaran wajib dipilih.';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO kelas (id_tahun_ajaran, id_guru, nama_kelas) VALUES (?, ?, ?)");
            $stmt->bind_param('iis', $id_tahun_ajaran, $id_guru, $nama_kelas);
            if ($stmt->execute()) {
                $flash_success = 'Kelas "' . $nama_kelas . '" berhasil ditambahkan.';
            } else {
                $flash_error = 'Gagal menambah kelas.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menambah kelas: ' . $e->getMessage();
        }
    }
}

// 5. EDIT KELAS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit_kelas') {
    $id_kelas        = (int) ($_POST['id_kelas'] ?? 0);
    $nama_kelas      = trim($_POST['nama_kelas'] ?? '');
    $id_tahun_ajaran = (int) ($_POST['id_tahun_ajaran'] ?? 0);
    $id_guru         = (int) ($_POST['id_guru'] ?? 0);

    if ($id_kelas <= 0 || $nama_kelas === '' || $id_tahun_ajaran <= 0) {
        $flash_error = 'Data edit kelas tidak valid. Nama kelas dan tahun ajaran wajib dipilih.';
    } else {
        try {
            $stmt = $conn->prepare("UPDATE kelas SET id_tahun_ajaran = ?, id_guru = ?, nama_kelas = ? WHERE id_kelas = ?");
            $stmt->bind_param('iisi', $id_tahun_ajaran, $id_guru, $nama_kelas, $id_kelas);
            if ($stmt->execute()) {
                $flash_success = 'Kelas "' . $nama_kelas . '" berhasil diperbarui.';
            } else {
                $flash_error = 'Gagal memperbarui kelas.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal memperbarui kelas: ' . $e->getMessage();
        }
    }
}

// 6. HAPUS KELAS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus_kelas') {
    $id_kelas = (int) ($_POST['id_kelas'] ?? 0);
    if ($id_kelas <= 0) {
        $flash_error = 'ID kelas tidak valid.';
    } else {
        try {
            $stmt = $conn->prepare("DELETE FROM kelas WHERE id_kelas = ?");
            $stmt->bind_param('i', $id_kelas);
            if ($stmt->execute()) {
                $flash_success = 'Data kelas berhasil dihapus.';
            } else {
                $flash_error = 'Gagal menghapus data kelas.';
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            $flash_error = 'Gagal menghapus data kelas: ' . $e->getMessage();
        }
    }
}

// 7. EXPORT EXCEL
if (isset($run_export_excel) && $run_export_excel === true) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="data_kelas_ta_7kaih_' . date('Ymd_His') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "<table border='1'>";
    echo "<tr><th>No</th><th>Nama Kelas</th><th>Tahun Ajaran</th><th>Wali Kelas</th></tr>";
    foreach ($kelas_rows as $i => $k) {
        echo "<tr>
                <td>" . ($i + 1) . "</td>
                <td>" . e((string) ($k['nama_kelas'] ?? '-')) . "</td>
                <td>" . e((string) ($k['nama_tahun_ajaran'] ?? '-')) . "</td>
                <td>" . e((string) ($k['nama_guru'] ?? '-')) . "</td>
              </tr>";
    }
    echo "</table><br>";

    echo "<table border='1'>";
    echo "<tr><th>No</th><th>Tahun Ajaran</th><th>Tanggal Mulai</th><th>Tanggal Selesai</th><th>Status</th></tr>";
    foreach ($ta_list as $i => $t) {
        $st = ((int) ($t['aktif'] ?? 0) === 1) ? 'Aktif' : 'Nonaktif';
        echo "<tr>
                <td>" . ($i + 1) . "</td>
                <td>" . e((string) ($t['nama_tahun_ajaran'] ?? '-')) . "</td>
                <td>" . e((string) ($t['tanggal_mulai'] ?? '-')) . "</td>
                <td>" . e((string) ($t['tanggal_selesai'] ?? '-')) . "</td>
                <td>" . e($st) . "</td>
              </tr>";
    }
    echo "</table>";
    exit;
}