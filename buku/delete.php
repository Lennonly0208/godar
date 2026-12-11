<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: buku.php');
    exit;
}
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    http_response_code(403);
    die('Permintaan tidak valid.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    die('ID buku tidak valid.');
}

$stmt = mysqli_prepare($koneksi, 'DELETE FROM buku WHERE `ID` = ?');
if (!$stmt) { die('Gagal menyiapkan penghapusan: ' . mysqli_error($koneksi)); }
mysqli_stmt_bind_param($stmt, 'i', $id);
if (!mysqli_stmt_execute($stmt)) { die('Gagal menghapus buku: ' . mysqli_stmt_error($stmt)); }
mysqli_stmt_close($stmt);
mysqli_close($koneksi);
header('Location: buku.php');
exit;
