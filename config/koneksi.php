<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_7kaih"; 
$conn = mysqli_connect($host, $user, $pass, $db);

// cek koneksi
if (!$conn) {
    die("Koneksi ke database gagal: " . mysqli_connect_error());
}
?>