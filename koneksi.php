<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default XAMPP/Laragon kosong
$db   = "db_keuangan";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi Gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>