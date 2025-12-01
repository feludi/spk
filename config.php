<?php
// config.php
// Sesuaikan kredensial DB Anda di sini
$db_host = '127.0.0.1';
$db_name = 'spk';
$db_user = 'root';
$db_pass = ''; // isi password jika ada
$dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // tampilkan error sederhana
    echo "Koneksi database gagal: " . htmlspecialchars($e->getMessage());
    exit;
}
