<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/../koneksi.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(400); die('ID buku tidak valid.'); }
$stmt = mysqli_prepare($koneksi, 'SELECT `ID` AS id, `Judul` AS title, `Kode Buku` AS author FROM buku WHERE `ID` = ?');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
if (!$book) { http_response_code(404); die('Buku tidak ditemukan.'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Edit Buku</title>
    <style>body { font-family: 'DM Sans', sans-serif; }</style>
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#eef2ff,_#f8fafc_60%,_#e0e7ff)] p-4 text-slate-900 sm:p-8">
    <main class="mx-auto max-w-xl overflow-hidden rounded-3xl border border-white/80 bg-white shadow-[0_24px_70px_rgba(79,70,229,.16)]">
        <header class="bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-600 px-7 py-7 text-white"><p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-100">Koleksi Buku</p><h1 class="mt-2 text-2xl font-bold">Edit Buku</h1></header>
        <form action="update.php" method="post" class="grid gap-5 p-7">
            <input type="hidden" name="id" value="<?= (int) $book['id']; ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div><label for="title" class="mb-2 block text-sm font-bold text-slate-700">Judul Buku</label><input id="title" name="title" maxlength="50" required value="<?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"></div>
            <div><label for="author" class="mb-2 block text-sm font-bold text-slate-700">Kode Buku</label><input id="author" name="author" maxlength="50" required value="<?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"></div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><a href="buku.php" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-bold text-slate-600">Batal</a><button type="submit" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200">Simpan Perubahan</button></div>
        </form>
    </main>
</body>
</html>
<?php mysqli_close($koneksi); ?>