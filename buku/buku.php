<?php
session_start();
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../koneksi.php';

$query = "SELECT `ID` AS id, `Judul` AS title, `Kode Buku` AS author
          FROM buku
          ORDER BY `ID` ASC";
$result = mysqli_query($koneksi, $query);
if (!$result) {
    die('Query gagal: ' . mysqli_error($koneksi));
}
$total = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Data Buku</title>
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .row-hover { transition: .18s ease; }
        .row-hover:hover { background: linear-gradient(90deg, #eef2ff, #fafafa); }
    </style>
</head>
<body class="min-h-screen bg-[radial-gradient(circle_at_top_left,_#eef2ff,_#f8fafc_55%,_#e0e7ff)] text-slate-900">
    <main class="mx-auto max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-1 text-xs font-bold uppercase tracking-[0.2em] text-indigo-600">Perpustakaan</p>
                <h1 class="text-3xl font-bold tracking-tight text-slate-950">Data Buku</h1>
                <p class="mt-2 text-sm text-slate-500">Kelola koleksi judul, penulis, dan peminjaman buku.</p>
            </div>
            <a href="tambah.php" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-700">
                <span class="text-xl leading-none">+</span> Tambah Buku
            </a>
        </div>

        <section class="mb-5 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-white/80 bg-white/90 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)]">
                <p class="text-sm font-medium text-slate-500">Total Buku</p>
                <p class="mt-2 text-3xl font-bold"><?= $total; ?></p>
            </div>
            <div class="rounded-2xl border border-white/80 bg-white/90 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)]">
                <p class="text-sm font-medium text-slate-500">Status Koleksi</p>
                <p class="mt-3 flex items-center gap-2 font-bold"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Tersedia</p>
            </div>
            <div class="rounded-2xl border border-white/80 bg-white/90 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)]">
                <p class="text-sm font-medium text-slate-500">Relasi</p>
                <p class="mt-3 font-bold">Buku · Users</p>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-white/90 bg-white/90 shadow-[0_18px_50px_rgba(15,23,42,.08)]">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="font-bold">Daftar Koleksi</h2>
                <input id="searchBook" type="search" placeholder="Cari judul atau kode buku..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100 sm:w-72">
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <tr><th class="px-6 py-4">No</th><th class="px-5 py-4">Judul</th><th class="px-5 py-4">Kode Buku</th><th class="px-5 py-4">Status</th><th class="px-6 py-4 text-right">Aksi</th></tr>
                    </thead>
                    <tbody id="bookTable" class="divide-y divide-slate-100">
                        <?php if ($total > 0): ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="book-row row-hover">
                                    <td class="px-6 py-4 text-slate-400"><?= $no++; ?></td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5Z"/></svg>
                                            </div>
                                            <span class="font-bold text-slate-900"><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600"><?= htmlspecialchars($row['author'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="px-5 py-4"><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Tersedia</span></td>
                                    <td class="px-6 py-4">
                                        <div class="flex justify-end gap-2">
                                            <a href="edit.php?id=<?= (int) $row['id']; ?>" class="rounded-lg border border-slate-200 px-3 py-2 font-bold text-indigo-600 hover:border-indigo-200 hover:bg-indigo-50">Edit</a>
                                            <form action="delete.php" method="post" onsubmit="return confirm('Hapus buku ini?');">
                                                <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 font-bold text-red-600 hover:border-red-200 hover:bg-red-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="px-6 py-16 text-center text-slate-400">Belum ada data buku.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <script>
        const search = document.getElementById('searchBook');
        search?.addEventListener('input', () => {
            const keyword = search.value.toLowerCase();
            document.querySelectorAll('.book-row').forEach(row => {
                row.hidden = !row.textContent.toLowerCase().includes(keyword);
            });
        });
    </script>
</body>
</html>
<?php mysqli_free_result($result); mysqli_close($koneksi); ?>