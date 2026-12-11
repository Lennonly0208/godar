<?php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'latihan 3a';

mysqli_report(MYSQLI_REPORT_OFF);
$koneksi = mysqli_connect($host, $user, $password, $database);

if (!$koneksi) {
    http_response_code(500);
    die('Koneksi database gagal: ' . mysqli_connect_error());
}
?>