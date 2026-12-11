<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
require_once __DIR__ . '/../koneksi.php';

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid.');
    }

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    if ($title === '' || strlen($title) > 50 || $author === '' || strlen($author) > 50) {
        $error = 'Judul dan kode buku wajib diisi, maksimal 50 karakter.';
    } else {
        $stmt = mysqli_prepare($koneksi, 'INSERT INTO buku (`Judul`, `Kode Buku`) VALUES (?, ?)');
        if (!$stmt) { die('Gagal menyiapkan data: ' . mysqli_error($koneksi)); }
        mysqli_stmt_bind_param($stmt, 'ss', $title, $author);
        if (!mysqli_stmt_execute($stmt)) { die('Gagal menyimpan buku: ' . mysqli_stmt_error($stmt)); }
        mysqli_stmt_close($stmt);
        mysqli_close($koneksi);
        header('Location: ../data_user.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Tambah Buku</title>
    <style>body { font-family: 'DM Sans', sans-serif; }</style>
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#eef2ff,_#f8fafc_60%,_#e0e7ff)] p-4 text-slate-900 sm:p-8">
    <main class="mx-auto max-w-xl overflow-hidden rounded-3xl border border-white/80 bg-white shadow-[0_24px_70px_rgba(79,70,229,.16)]">
        <header class="relative overflow-hidden bg-gradient-to-br from-indigo-700 via-indigo-600 to-violet-600 px-7 py-7 text-white">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-100">Koleksi Buku</p>
            <h1 class="mt-2 text-2xl font-bold">Tambah Buku Baru</h1>
        </header>
        <form method="post" class="grid gap-5 p-7">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($error): ?><div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <div><label for="title" class="mb-2 block text-sm font-bold text-slate-700">Judul Buku</label><input id="title" name="title" maxlength="50" required value="<?= htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"></div>
            <div><label for="author" class="mb-2 block text-sm font-bold text-slate-700">Kode Buku</label><input id="author" name="author" maxlength="50" required value="<?= htmlspecialchars($_POST['author'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"></div>
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="../data_user.php" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-sm font-bold text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 hover:bg-indigo-700">Simpan Buku</button>
            </div>
        </form>
    </main>
</body>
</html>