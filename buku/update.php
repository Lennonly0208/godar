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
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
if (!$id || $id < 1 || $title === '' || strlen($title) > 50 || $author === '' || strlen($author) > 50) {
    http_response_code(422);
    die('Data buku tidak valid.');
}

$stmt = mysqli_prepare($koneksi, 'UPDATE buku SET `Judul` = ?, `Kode Buku` = ? WHERE `ID` = ?');
if (!$stmt) { die('Gagal menyiapkan pembaruan: ' . mysqli_error($koneksi)); }
mysqli_stmt_bind_param($stmt, 'ssi', $title, $author, $id);
if (!mysqli_stmt_execute($stmt)) { die('Gagal memperbarui buku: ' . mysqli_stmt_error($stmt)); }
mysqli_stmt_close($stmt);
mysqli_close($koneksi);
header('Location: buku.php');
exit;
