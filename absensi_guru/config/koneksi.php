<?php
 $DB_HOST = 'localhost';
 $DB_NAME = 'absensi_guru';
 $DB_USER = 'root';
 $DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("<div style='padding:40px;text-align:center;font-family:sans-serif'><h2>Koneksi Gagal</h2><p>Buat database <b>$DB_NAME</b> dulu di phpMyAdmin!</p><p style='color:red'>" . $e->getMessage() . "</p></div>");
}
?>