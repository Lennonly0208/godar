<?php
session_start();
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/login/auth.php';

// Create loans table
$createLoans = "CREATE TABLE IF NOT EXISTS loans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_peminjam VARCHAR(100) NOT NULL,
    jenis_buku VARCHAR(100) NOT NULL,
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali DATE NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
if (!mysqli_query($koneksi, $createLoans)) {
    die('Gagal menyiapkan tabel peminjaman: ' . mysqli_error($koneksi));
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        http_response_code(400);
        die('ID pengguna tidak valid.');
    }

    $delete = mysqli_prepare($koneksi, 'DELETE FROM user WHERE id = ?');
    if (!$delete) {
        die('Gagal menyiapkan penghapusan data: ' . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($delete, 'i', $id);
    if (!mysqli_stmt_execute($delete)) {
        die('Gagal menghapus data: ' . mysqli_stmt_error($delete));
    }

    mysqli_stmt_close($delete);
    header('Location: data_user.php');
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'add_book') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $judul = trim($_POST['judul'] ?? '');
    $kodeBuku = trim($_POST['kode_buku'] ?? '');
    if ($judul === '' || strlen($judul) > 50 || $kodeBuku === '' || strlen($kodeBuku) > 50) {
        http_response_code(422);
        die('Judul dan kode buku wajib diisi, maksimal 50 karakter.');
    }

    $insertBook = mysqli_prepare($koneksi, 'INSERT INTO buku (`Judul`, `Kode Buku`) VALUES (?, ?)');
    mysqli_stmt_bind_param($insertBook, 'ss', $judul, $kodeBuku);
    if (!mysqli_stmt_execute($insertBook)) {
        die('Gagal menambah buku: ' . mysqli_stmt_error($insertBook));
    }
    mysqli_stmt_close($insertBook);
    header('Location: data_user.php?tab=book');
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'update_book') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $judul = trim($_POST['judul'] ?? '');
    $kodeBuku = trim($_POST['kode_buku'] ?? '');
    if (!$id || $judul === '' || strlen($judul) > 50 || $kodeBuku === '' || strlen($kodeBuku) > 50) {
        http_response_code(422);
        die('Data buku tidak valid.');
    }

    $updateBook = mysqli_prepare($koneksi, 'UPDATE buku SET `Judul` = ?, `Kode Buku` = ? WHERE `ID` = ?');
    mysqli_stmt_bind_param($updateBook, 'ssi', $judul, $kodeBuku, $id);
    if (!mysqli_stmt_execute($updateBook)) {
        die('Gagal memperbarui buku: ' . mysqli_stmt_error($updateBook));
    }
    mysqli_stmt_close($updateBook);
    header('Location: data_user.php?tab=book');
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'delete_book') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) {
        http_response_code(400);
        die('ID buku tidak valid.');
    }

    $deleteBook = mysqli_prepare($koneksi, 'DELETE FROM buku WHERE `ID` = ?');
    mysqli_stmt_bind_param($deleteBook, 'i', $id);
    if (!mysqli_stmt_execute($deleteBook)) {
        die('Gagal menghapus buku: ' . mysqli_stmt_error($deleteBook));
    }
    mysqli_stmt_close($deleteBook);
    header('Location: data_user.php?tab=book');
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'add_loan') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $namaPeminjam = trim($_POST['nama_peminjam'] ?? '');
    $jenisBuku = trim($_POST['jenis_buku'] ?? '');
    $tanggalPinjam = trim($_POST['tanggal_pinjam'] ?? '');
    $tanggalKembali = trim($_POST['tanggal_kembali'] ?? '');

    if ($namaPeminjam === '' || $jenisBuku === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPinjam)) {
        http_response_code(422);
        die('Nama peminjam, jenis buku, dan tanggal pinjam wajib diisi.');
    }

    $tanggalKembaliValue = $tanggalKembali !== '' ? $tanggalKembali : null;
    $insertLoan = mysqli_prepare($koneksi, 'INSERT INTO loans (nama_peminjam, jenis_buku, tanggal_pinjam, tanggal_kembali) VALUES (?, ?, ?, ?)');
    mysqli_stmt_bind_param($insertLoan, 'ssss', $namaPeminjam, $jenisBuku, $tanggalPinjam, $tanggalKembaliValue);
    if (!mysqli_stmt_execute($insertLoan)) {
        die('Gagal menambah data peminjaman: ' . mysqli_stmt_error($insertLoan));
    }
    mysqli_stmt_close($insertLoan);
    header('Location: data_user.php?tab=loan');
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'return_loan') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    $tanggalKembali = trim($_POST['tanggal_kembali'] ?? date('Y-m-d'));
    if (!$id || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalKembali)) {
        http_response_code(422);
        die('Data pengembalian tidak valid.');
    }

    $returnLoan = mysqli_prepare($koneksi, 'UPDATE loans SET tanggal_kembali = ? WHERE id = ?');
    mysqli_stmt_bind_param($returnLoan, 'si', $tanggalKembali, $id);
    if (!mysqli_stmt_execute($returnLoan)) {
        die('Gagal menyimpan pengembalian: ' . mysqli_stmt_error($returnLoan));
    }
    mysqli_stmt_close($returnLoan);
    header('Location: data_user.php?tab=loan');
    exit;
}

if ($requestMethod === 'POST' && ($_POST['action'] ?? '') === 'delete_loan') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        die('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id) {
        http_response_code(400);
        die('ID peminjaman tidak valid.');
    }

    $deleteLoan = mysqli_prepare($koneksi, 'DELETE FROM loans WHERE id = ?');
    mysqli_stmt_bind_param($deleteLoan, 'i', $id);
    if (!mysqli_stmt_execute($deleteLoan)) {
        die('Gagal menghapus peminjaman: ' . mysqli_stmt_error($deleteLoan));
    }
    mysqli_stmt_close($deleteLoan);
    header('Location: data_user.php?tab=loan');
    exit;
}

$query = 'SELECT id, nama, username, email, `password`, `update` FROM user ORDER BY id ASC';
$result = mysqli_query($koneksi, $query);
if (!$result) {
    die('Query gagal: ' . mysqli_error($koneksi));
}

$activeTab = match ($_GET['tab'] ?? 'dashboard') {
    'user' => 'user',
    'book' => 'book',
    'loan' => 'loan',
    default => 'dashboard',
};

$bookEditId = filter_var($_GET['edit_book'] ?? null, FILTER_VALIDATE_INT);
$bookToEdit = null;
if ($bookEditId) {
    $editBookStmt = mysqli_prepare($koneksi, 'SELECT `ID` AS id, `Judul` AS judul, `Kode Buku` AS kode_buku FROM buku WHERE `ID` = ?');
    mysqli_stmt_bind_param($editBookStmt, 'i', $bookEditId);
    mysqli_stmt_execute($editBookStmt);
    $editBookResult = mysqli_stmt_get_result($editBookStmt);
    $bookToEdit = mysqli_fetch_assoc($editBookResult);
    mysqli_stmt_close($editBookStmt);
}

$bookQuery = 'SELECT `ID` AS id, `Judul` AS judul, `Kode Buku` AS kode_buku FROM buku ORDER BY `ID` ASC';
$bookResult = mysqli_query($koneksi, $bookQuery);
if (!$bookResult) {
    die('Query buku gagal: ' . mysqli_error($koneksi));
}
$totalBuku = mysqli_num_rows($bookResult);
$totalPengguna = mysqli_num_rows($result);

// Fetch loans data
$loanQuery = 'SELECT id, nama_peminjam, jenis_buku, tanggal_pinjam, tanggal_kembali FROM loans ORDER BY id DESC';
$loanResult = mysqli_query($koneksi, $loanQuery);
if (!$loanResult) {
    die('Query peminjaman gagal: ' . mysqli_error($koneksi));
}
$totalPeminjaman = mysqli_num_rows($loanResult);

$borrowerQuery = 'SELECT id, nama FROM user ORDER BY nama ASC';
$borrowerResult = mysqli_query($koneksi, $borrowerQuery);

$bookOptionQuery = 'SELECT `Judul` AS judul FROM buku ORDER BY `Judul` ASC';
$bookOptionResult = mysqli_query($koneksi, $bookOptionQuery);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Data Pengguna</title>
    <style>
        :root { --pine:#18372f; --pine-2:#23483d; --copper:#9a5a3c; --gold:#c5a36a; --paper:#f7f3e8; --line:#e5dcc6; }
        body:has(.dashboard-shell) { background: radial-gradient(circle at 4% 0%, rgba(197,163,106,.14), transparent 28rem), radial-gradient(circle at 100% 100%, rgba(24,55,47,.06), transparent 30rem), #f4f0e5 !important; }
        body:has(.dashboard-shell)::before { background-image: radial-gradient(rgba(24,55,47,.10) 1px, transparent 1px); background-size:18px 18px; mask-image:linear-gradient(to bottom,black,transparent 70%) }
        body:has(.dashboard-shell) .dashboard-shell { max-width:1536px; padding:24px 28px 40px; }
        body:has(.dashboard-shell) .dashboard-shell > div:first-child { min-height:72px; border:1px solid rgba(213,202,174,.86)!important; border-radius:18px!important; background:rgba(255,252,244,.86)!important; box-shadow:0 12px 35px rgba(53,46,31,.06)!important; backdrop-filter:blur(18px); }
        body:has(.dashboard-shell) .dashboard-shell > div:first-child > div:first-child > div:first-child { border-radius:50%!important; background:var(--pine)!important; box-shadow:0 8px 18px rgba(24,55,47,.18)!important; }
        body:has(.dashboard-shell) .dashboard-shell > div:first-child a[href*="logout"] { border-color:#dfd4bc!important; border-radius:10px!important; }
        body:has(.dashboard-shell) .dashboard-shell > div.grid { grid-template-columns:224px minmax(0,1fr)!important; gap:18px!important; }
        body:has(.dashboard-shell) aside { position:sticky; top:24px; align-self:start; min-height:calc(100vh - 120px); border:1px solid rgba(213,202,174,.86)!important; border-radius:18px!important; background:rgba(255,252,244,.92)!important; box-shadow:0 14px 38px rgba(53,46,31,.06)!important; padding:10px!important; }
        body:has(.dashboard-shell) aside nav { gap:6px!important; }
        body:has(.dashboard-shell) aside nav a { min-height:48px; border-radius:11px!important; padding:12px 14px!important; color:#68746d!important; }
        body:has(.dashboard-shell) aside nav a svg { color:currentColor!important; }
        body:has(.dashboard-shell) aside nav a.bg-indigo-600 { background:var(--pine)!important; color:#fff!important; box-shadow:0 8px 18px rgba(24,55,47,.16)!important; }
        body:has(.dashboard-shell) aside nav a:not(.bg-indigo-600):hover { background:#eee7d5!important; color:var(--pine)!important; }
        body:has(.dashboard-shell) .dashboard-shell > div.grid > div:last-child { border:1px solid rgba(213,202,174,.86)!important; border-radius:18px!important; background:rgba(255,252,244,.76)!important; box-shadow:0 16px 44px rgba(53,46,31,.055)!important; padding:26px!important; }
        body:has(.dashboard-shell) header.mb-8 { margin-bottom:22px!important; padding-bottom:22px!important; border-bottom:1px solid #e7dec8!important; }
        body:has(.dashboard-shell) header.mb-8 h1 { font-family:Georgia,'Times New Roman',serif; font-size:38px!important; letter-spacing:-.025em!important; color:var(--pine)!important; }
        body:has(.dashboard-shell) header.mb-8 p.text-indigo-600 { color:var(--copper)!important; }
        body:has(.dashboard-shell) header.mb-8 a.bg-indigo-600 { background:var(--pine)!important; box-shadow:0 10px 22px rgba(24,55,47,.14)!important; }
        body:has(.dashboard-shell) header.mb-8 a:not(.bg-indigo-600) { color:var(--pine)!important; border-color:#dcd2ba!important; }
        body:has(.dashboard-shell) .glass-card { border:1px solid rgba(218,207,180,.90)!important; border-radius:16px!important; background:rgba(255,252,244,.94)!important; box-shadow:0 10px 30px rgba(53,46,31,.055)!important; }
        body:has(.dashboard-shell) .glass-card.group:hover { border-color:#c8b68f!important; box-shadow:0 18px 40px rgba(53,46,31,.10)!important; }
        body:has(.dashboard-shell) .glass-card .bg-indigo-50 { background:#ebe7d8!important; color:var(--pine)!important; }
        body:has(.dashboard-shell) .glass-card .bg-violet-50 { background:#f0e3d9!important; color:var(--copper)!important; }
        body:has(.dashboard-shell) .glass-card .bg-amber-50 { background:#f3e7c9!important; color:#9a7440!important; }
        body:has(.dashboard-shell) .glass-card p.text-indigo-600 { color:var(--copper)!important; }
        body:has(.dashboard-shell) .glass-card p.text-violet-600 { color:var(--copper)!important; }
        body:has(.dashboard-shell) .glass-card p.text-amber-600 { color:#9a7440!important; }
        body:has(.dashboard-shell) section.glass-card h2, body:has(.dashboard-shell) section.glass-card h3 { color:var(--pine)!important; }
        body:has(.dashboard-shell) input, body:has(.dashboard-shell) select { border-color:#ddd3bc!important; background:rgba(255,255,255,.72)!important; color:#26362e!important; }
        body:has(.dashboard-shell) input:focus, body:has(.dashboard-shell) select:focus { border-color:#a58a56!important; box-shadow:0 0 0 4px rgba(197,163,106,.12)!important; }
        body:has(.dashboard-shell) .premium-table thead { background:#f0ead8!important; color:#6c755f!important; }
        body:has(.dashboard-shell) .premium-table tbody tr { border-color:#ede5d3!important; }
        body:has(.dashboard-shell) .premium-table tbody tr:hover { background:linear-gradient(90deg,rgba(235,229,209,.82),rgba(255,252,244,.60))!important; }
        body:has(.dashboard-shell) .premium-table tbody tr:hover td:first-child { box-shadow:inset 3px 0 0 var(--gold)!important; }
        body:has(.dashboard-shell) .premium-table tbody td { color:#536158; }
        body:has(.dashboard-shell) .premium-table tbody td p.font-bold { color:var(--pine)!important; }
        body:has(.dashboard-shell) button.bg-indigo-600, body:has(.dashboard-shell) a.bg-indigo-600 { background:var(--pine)!important; }
        body:has(.dashboard-shell) .rounded-full.bg-emerald-50, body:has(.dashboard-shell) span.bg-emerald-50 { background:#edf4e9!important; color:#55795c!important; }
        body:has(.dashboard-shell) .rounded-full.bg-amber-50, body:has(.dashboard-shell) span.bg-amber-50 { background:#f7efd7!important; color:#8b6a38!important; }
        @media (max-width:1023px) { body:has(.dashboard-shell) .dashboard-shell { padding:16px!important;} body:has(.dashboard-shell) .dashboard-shell > div.grid { grid-template-columns:1fr!important;} body:has(.dashboard-shell) aside { position:static; min-height:auto; width:100%; } body:has(.dashboard-shell) aside nav { display:grid!important; grid-template-columns:repeat(4,minmax(0,1fr)); } body:has(.dashboard-shell) aside nav a { justify-content:center; } }
        @media (max-width:640px) { body:has(.dashboard-shell) .dashboard-shell > div.grid > div:last-child { padding:16px!important;} body:has(.dashboard-shell) aside nav { grid-template-columns:repeat(2,minmax(0,1fr)); } body:has(.dashboard-shell) header.mb-8 h1 { font-size:32px!important;} body:has(.dashboard-shell) header.mb-8 { align-items:flex-start!important;} body:has(.dashboard-shell) header.mb-8 .flex.flex-col { width:100%;} body:has(.dashboard-shell) header.mb-8 a { width:100%;} }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased">
    <main class="dashboard-shell mx-auto min-h-screen max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
        <div class="mb-7 flex items-center justify-between rounded-2xl border border-white/70 bg-white/65 px-4 py-3 shadow-[0_8px_30px_rgba(15,23,42,.04)] backdrop-blur-xl">
            <div class="flex items-center gap-3">
                <div class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-xs font-bold text-white shadow-lg shadow-indigo-200">PM</div>
                <div>
                    <p class="text-sm font-bold text-slate-900">Pesut Mahakam</p>
                    <p class="text-xs text-slate-400">Admin Workspace</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="hidden text-right md:block">
                    <p class="text-xs font-bold text-slate-700"><?= htmlspecialchars($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Administrator', ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="text-[11px] text-slate-400">Administrator</p>
                </div>
                <a href="login/logout.php" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs font-bold text-slate-600 shadow-sm transition hover:border-red-200 hover:bg-red-50 hover:text-red-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M15 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span class="hidden sm:inline">Log Out</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 sm:grid-cols-[250px_1fr]">
            <aside class="rounded-2xl border border-white/70 bg-white/65 p-4 shadow-[0_8px_30px_rgba(15,23,42,.04)] backdrop-blur-xl">
                <nav class="flex flex-col gap-4" aria-label="Navigasi utama">
                    <a href="?tab=dashboard"
                       class="flex items-center gap-3 rounded-xl p-3 text-sm font-semibold transition <?= $activeTab === 'dashboard' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50'; ?>">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12h18M3 6h18M3 18h18" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Dashboard
                    </a>
                    <a href="?tab=user"
                       class="flex items-center gap-3 rounded-xl p-3 text-sm font-semibold transition <?= $activeTab === 'user' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50'; ?>">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 12v9m-7-9v9a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-9m-7-9v9m-7-9h14" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Data Pengguna
                    </a>
                    <a href="?tab=book"
                       class="flex items-center gap-3 rounded-xl p-3 text-sm font-semibold transition <?= $activeTab === 'book' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50'; ?>">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Data Buku
                    </a>
                    <a href="?tab=loan"
                       class="flex items-center gap-3 rounded-xl p-3 text-sm font-semibold transition <?= $activeTab === 'loan' ? 'bg-indigo-600 text-white shadow-md' : 'text-slate-600 hover:bg-slate-50'; ?>">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8 2v6l4-2 4 2V2M4 3v18l8-3 8 3V3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Peminjaman Buku
                    </a>
                </nav>
            </aside>

            <div class="rounded-2xl border border-white/70 bg-white/65 p-6 shadow-[0_8px_30px_rgba(15,23,42,.04)] backdrop-blur-xl">
                <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="mb-1 flex items-center gap-2 text-sm font-bold uppercase tracking-[0.18em] text-indigo-600"><span class="h-px w-6 bg-indigo-500"></span><?= $activeTab === 'dashboard' ? 'Ringkasan' : 'Manajemen'; ?></p>
                        <h1 class="text-4xl font-bold tracking-tight text-slate-950"><?= $activeTab === 'dashboard' ? 'Dashboard' : ($activeTab === 'user' ? 'Data Pengguna' : ($activeTab === 'loan' ? 'Peminjaman Buku' : 'Data Buku')); ?></h1>
                        <p class="mt-2 text-sm text-slate-500"><?= $activeTab === 'dashboard' ? 'Pantau ringkasan pengguna, buku, dan status sistem.' : ($activeTab === 'user' ? 'Kelola akun pengguna dan informasi pendaftarannya dengan mudah.' : ($activeTab === 'loan' ? 'Kelola nama peminjam, jenis buku, dan tanggal pengembalian.' : 'Kelola koleksi buku dan kode bukunya dengan mudah.')); ?></p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <a href="tambah_user.php"
                           class="group inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-700 hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-indigo-200">
                            <svg class="h-5 w-5 transition-transform group-hover:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/></svg>
                            Tambah Pengguna
                        </a>
                        <a href="?tab=book&mode=add"
                           class="group inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 shadow-sm ring-1 ring-inset ring-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-50 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-indigo-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke-linecap="round"/><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Tambah Buku
                        </a>
                        <a href="?tab=loan&mode=add"
                           class="group inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 shadow-sm ring-1 ring-inset ring-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-50 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-indigo-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 8v8m4-4H8" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Tambah Peminjaman
                        </a>
                    </div>
                </header>

                <?php if ($activeTab === 'dashboard'): ?>
                <section class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <a href="?tab=user" class="glass-card group rounded-2xl border border-white/80 p-6 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60 transition hover:-translate-y-1 hover:shadow-xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Pengguna</p>
                                <p class="mt-2 text-4xl font-bold text-slate-950"><?= $totalPengguna; ?></p>
                            </div>
                            <div class="grid h-14 w-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                        </div>
                        <p class="mt-5 text-sm font-bold text-indigo-600">Kelola pengguna →</p>
                    </a>

                    <a href="?tab=book" class="glass-card group rounded-2xl border border-white/80 p-6 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60 transition hover:-translate-y-1 hover:shadow-xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Buku</p>
                                <p class="mt-2 text-4xl font-bold text-slate-950"><?= $totalBuku; ?></p>
                            </div>
                            <div class="grid h-14 w-14 place-items-center rounded-2xl bg-violet-50 text-violet-600 transition group-hover:bg-violet-600 group-hover:text-white">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                        </div>
                        <p class="mt-5 text-sm font-bold text-violet-600">Kelola koleksi →</p>
                    </a>

                    <a href="?tab=loan" class="glass-card group rounded-2xl border border-white/80 p-6 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60 transition hover:-translate-y-1 hover:shadow-xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Peminjaman</p>
                                <p class="mt-2 text-4xl font-bold text-slate-950"><?= $totalPeminjaman; ?></p>
                            </div>
                            <div class="grid h-14 w-14 place-items-center rounded-2xl bg-amber-50 text-amber-600 transition group-hover:bg-amber-500 group-hover:text-white">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M8 2v6l4-2 4 2V2M4 3v18l8-3 8 3V3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                        </div>
                        <p class="mt-5 text-sm font-bold text-amber-600">Kelola peminjaman →</p>
                    </a>
                </section>

                <section class="glass-card rounded-3xl border border-white/90 p-6 shadow-[0_18px_50px_rgba(15,23,42,.08)] ring-1 ring-slate-100/70">
                    <h2 class="text-lg font-bold text-slate-950">Ringkasan Manajemen</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan menu di sebelah kiri untuk mengelola data pengguna dan koleksi buku Pesut Mahakam.</p>
                </section>
                <?php elseif ($activeTab === 'user'): ?>
                <?php $totalPengguna = mysqli_num_rows($result); ?>
                <section class="mb-5 grid gap-4 sm:grid-cols-3">
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Pengguna</p>
                                <p class="mt-2 text-3xl font-bold text-slate-950"><?= $totalPengguna; ?></p>
                            </div>
                            <div class="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Status Data</p>
                        <p class="mt-3 flex items-center gap-2 text-base font-bold text-slate-950"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500 shadow-[0_0_0_4px_rgba(16,185,129,.12)]"></span>Database aktif</p>
                    </div>
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Tindakan</p>
                        <p class="mt-3 text-base font-bold text-slate-950">Tambah · Edit · Hapus</p>
                    </div>
                </section>

                <section class="glass-card overflow-hidden rounded-3xl border border-white/90 shadow-[0_18px_50px_rgba(15,23,42,.08)] ring-1 ring-slate-100/70">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <h2 class="font-bold text-slate-950">Daftar Akun</h2>
                        <label class="relative block sm:w-72">
                            <span class="sr-only">Cari pengguna</span>
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4" stroke-linecap="round"/></svg>
                            <input id="searchUser" type="search" placeholder="Cari nama atau email..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                        </label>
                    </div>

                    <div class="soft-scrollbar overflow-x-auto">
                        <table class="premium-table min-w-full text-left text-sm">
                            <thead class="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-6 py-4">Pengguna</th>
                                    <th class="px-5 py-4">Username</th>
                                    <th class="px-5 py-4">Email</th>
                                    <th class="px-5 py-4">Password</th>
                                    <th class="px-5 py-4">Terdaftar</th>
                                    <th class="px-6 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="userTableBody" class="divide-y divide-slate-100">
                                <?php if ($totalPengguna > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                        <?php
                                            $nama = htmlspecialchars($row['nama'] ?? '', ENT_QUOTES, 'UTF-8');
                                            $username = htmlspecialchars($row['username'] ?? '', ENT_QUOTES, 'UTF-8');
                                            $email = htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8');
                                            $initial = mb_substr(trim($row['nama'] ?? ''), 0, 1, 'UTF-8');
                                            $initial = htmlspecialchars(strtoupper($initial ?: 'U'), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="user-row transition hover:bg-indigo-50/40">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-sm font-bold text-white shadow-sm"><?= $initial; ?></div>
                                                    <div>
                                                        <p class="font-bold text-slate-900"><?= $nama; ?></p>
                                                        <p class="mt-0.5 text-xs text-slate-400">Pengguna #<?= $no++; ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-4"><span class="rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"><?= $username; ?></span></td>
                                            <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $email; ?></td>
                                            <td class="px-5 py-4"><span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span><?= !empty($row['password']) ? 'Terlindungi' : 'Belum diatur'; ?></span></td>
                                            <td class="whitespace-nowrap px-5 py-4 text-slate-500"><?= htmlspecialchars($row['update'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-6 py-4">
                                                <div class="flex justify-end gap-2">
                                                    <a href="edit_user.php?id=<?= (int) $row['id']; ?>"
                                                       class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700" title="Edit pengguna" aria-label="Edit <?= $nama; ?>">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    </a>
                                                    <form method="post" class="inline" onsubmit="return confirm('Yakin ingin menghapus pengguna <?= $nama; ?>?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600" title="Hapus pengguna" aria-label="Hapus <?= $nama; ?>">
                                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr id="emptyRow"><td colspan="6" class="px-6 py-16 text-center"><div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400"><svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round" stroke-linejoin="round"/></svg></div><p class="mt-4 font-bold text-slate-700">Belum ada pengguna</p><p class="mt-1 text-sm text-slate-400">Tambahkan pengguna pertama melalui tombol di atas.</p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php elseif ($activeTab === 'book'): ?>
                <section class="mb-5 grid gap-4 sm:grid-cols-3">
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Total Buku</p>
                                <p class="mt-2 text-3xl font-bold text-slate-950"><?= $totalBuku; ?></p>
                            </div>
                            <div class="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Status Data</p>
                        <p class="mt-3 flex items-center gap-2 text-base font-bold text-slate-950"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500 shadow-[0_0_0_4px_rgba(16,185,129,.12)]"></span>Database aktif</p>
                    </div>
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Tindakan</p>
                        <p class="mt-3 text-base font-bold text-slate-950">Tambah · Edit · Hapus</p>
                    </div>
                </section>

                <section class="glass-card overflow-hidden rounded-3xl border border-white/90 shadow-[0_18px_50px_rgba(15,23,42,.08)] ring-1 ring-slate-100/70">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <h2 class="font-bold text-slate-950">Daftar Buku</h2>
                        <label class="relative block sm:w-72">
                            <span class="sr-only">Cari buku</span>
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4" stroke-linecap="round"/></svg>
                            <input id="searchBook" type="search" placeholder="Cari judul atau kode buku..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                        </label>
                    </div>

                    <div class="soft-scrollbar overflow-x-auto">
                        <table class="premium-table min-w-full text-left text-sm">
                            <thead class="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-6 py-4">Judul Buku</th>
                                    <th class="px-5 py-4">Kode Buku</th>
                                    <th class="px-6 py-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="bookTableBody" class="divide-y divide-slate-100">
                                <?php
                                if ($bookResult && mysqli_num_rows($bookResult) > 0):
                                    while ($rowBuku = mysqli_fetch_assoc($bookResult)):
                                        $judulBuku = htmlspecialchars($rowBuku['judul'] ?? '', ENT_QUOTES, 'UTF-8');
                                        $kodeBuku = htmlspecialchars($rowBuku['kode_buku'] ?? '', ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="book-row transition hover:bg-indigo-50/40">
                                            <td class="px-6 py-4"><?= $judulBuku; ?></td>
                                            <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $kodeBuku; ?></td>
                                            <td class="px-6 py-4">
                                                <div class="flex justify-end gap-2">
                                                    <a href="?tab=book&edit_book=<?= (int) $rowBuku['id']; ?>" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700" title="Edit buku" aria-label="Edit <?= $judulBuku; ?>">
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                    </a>
                                                    <form method="post" class="inline" onsubmit="return confirm('Yakin ingin menghapus buku <?= $judulBuku; ?>?');">
                                                        <input type="hidden" name="action" value="delete_book">
                                                        <input type="hidden" name="id" value="<?= (int) $rowBuku['id']; ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600" title="Hapus buku" aria-label="Hapus <?= $judulBuku; ?>">
                                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr id="emptyRowBook"><td colspan="3" class="px-6 py-16 text-center"><div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-slate-100 text-slate-400"><svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/></svg></div><p class="mt-4 font-bold text-slate-700">Belum ada buku</p><p class="mt-1 text-sm text-slate-400">Tambahkan buku pertama melalui formulir di atas.</p></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-5">
                        <h3 class="mb-4 text-lg font-semibold text-slate-900"><?= $bookToEdit ? 'Edit Buku' : 'Tambah Buku Baru'; ?></h3>
                        <form method="post" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="judul" class="mb-2 block text-sm font-medium text-slate-700">Judul Buku</label>
                                <input type="text" name="judul" id="judul" required maxlength="50" value="<?= $bookToEdit ? htmlspecialchars($bookToEdit['judul'], ENT_QUOTES, 'UTF-8') : ''; ?>" class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                            </div>
                            <div>
                                <label for="kode_buku" class="mb-2 block text-sm font-medium text-slate-700">Kode Buku</label>
                                <input type="text" name="kode_buku" id="kode_buku" required maxlength="50" value="<?= $bookToEdit ? htmlspecialchars($bookToEdit['kode_buku'], ENT_QUOTES, 'UTF-8') : ''; ?>" class="block w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                            </div>
                            <div class="col-span-1 mt-4 sm:col-span-2 flex gap-3">
                                <input type="hidden" name="action" value="<?= $bookToEdit ? 'update_book' : 'add_book'; ?>">
                                <?php if ($bookToEdit): ?><input type="hidden" name="id" value="<?= (int) $bookToEdit['id']; ?>"><?php endif; ?>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                <button type="submit" class="inline-flex flex-1 justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-700 hover:shadow-xl focus:outline-none focus:ring-4 focus:ring-indigo-200">
                                    <?= $bookToEdit ? 'Simpan Perubahan' : 'Tambah Buku'; ?>
                                </button>
                                <?php if ($bookToEdit): ?><a href="?tab=book" class="inline-flex justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">Batal</a><?php endif; ?>
                            </div>
                        </form>
                    </div>
                </section>
                <?php elseif ($activeTab === 'loan'): ?>
                <section class="mb-5 grid gap-4 sm:grid-cols-3">
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Total Peminjaman</p>
                        <p class="mt-2 text-3xl font-bold text-slate-950"><?= $totalPeminjaman; ?></p>
                    </div>
                    <?php
                    $sedangDipinjam = 0;
                    mysqli_data_seek($loanResult, 0);
                    while ($loanCount = mysqli_fetch_assoc($loanResult)) {
                        if (empty($loanCount['tanggal_kembali'])) $sedangDipinjam++;
                    }
                    ?>
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Sedang Dipinjam</p>
                        <p class="mt-2 text-3xl font-bold text-amber-600"><?= $sedangDipinjam; ?></p>
                    </div>
                    <div class="glass-card rounded-2xl border border-white/80 p-5 shadow-[0_12px_35px_rgba(15,23,42,.06)] ring-1 ring-slate-100/60">
                        <p class="text-sm font-medium text-slate-500">Status</p>
                        <p class="mt-3 flex items-center gap-2 text-base font-bold text-slate-950"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Aktif</p>
                    </div>
                </section>

                <section class="glass-card mb-5 rounded-3xl border border-white/90 p-5 shadow-[0_18px_50px_rgba(15,23,42,.08)] ring-1 ring-slate-100/70 sm:p-6">
                    <h2 class="mb-4 text-lg font-bold text-slate-950">Tambah Peminjaman</h2>
                    <form method="post" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="nama_peminjam" class="mb-2 block text-sm font-medium text-slate-700">Nama Peminjam</label>
                            <select name="nama_peminjam" id="nama_peminjam" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                                <option value="">Pilih peminjam</option>
                                <?php if ($borrowerResult): while ($borrower = mysqli_fetch_assoc($borrowerResult)): ?>
                                    <option value="<?= htmlspecialchars($borrower['nama'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($borrower['nama'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div>
                            <label for="jenis_buku" class="mb-2 block text-sm font-medium text-slate-700">Jenis Buku</label>
                            <select name="jenis_buku" id="jenis_buku" required class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                                <option value="">Pilih buku</option>
                                <?php if ($bookOptionResult): while ($bookOption = mysqli_fetch_assoc($bookOptionResult)): ?>
                                    <option value="<?= htmlspecialchars($bookOption['judul'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($bookOption['judul'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endwhile; endif; ?>
                            </select>
                        </div>
                        <div>
                            <label for="tanggal_pinjam" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Pinjam</label>
                            <input type="date" name="tanggal_pinjam" id="tanggal_pinjam" required value="<?= date('Y-m-d'); ?>" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                        </div>
                        <div>
                            <label for="tanggal_kembali" class="mb-2 block text-sm font-medium text-slate-700">Tanggal Kembali</label>
                            <input type="date" name="tanggal_kembali" id="tanggal_kembali" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4">
                            <input type="hidden" name="action" value="add_loan">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" class="w-full rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-700">Simpan Peminjaman</button>
                        </div>
                    </form>
                </section>

                <section class="glass-card overflow-hidden rounded-3xl border border-white/90 shadow-[0_18px_50px_rgba(15,23,42,.08)] ring-1 ring-slate-100/70">
                    <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                        <h2 class="font-bold text-slate-950">Daftar Peminjaman</h2>
                        <label class="relative block sm:w-72">
                            <span class="sr-only">Cari peminjaman</span>
                            <input id="searchLoan" type="search" placeholder="Cari peminjam atau buku..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 px-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100">
                        </label>
                    </div>
                    <div class="soft-scrollbar overflow-x-auto">
                        <table class="premium-table min-w-full text-left text-sm">
                            <thead class="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                                <tr><th class="px-6 py-4">Nama Peminjam</th><th class="px-5 py-4">Jenis Buku</th><th class="px-5 py-4">Tanggal Pinjam</th><th class="px-5 py-4">Tanggal Kembali</th><th class="px-5 py-4">Status</th><th class="px-6 py-4 text-right">Aksi</th></tr>
                            </thead>
                            <tbody id="loanTableBody" class="divide-y divide-slate-100">
                                <?php mysqli_data_seek($loanResult, 0); if ($totalPeminjaman > 0): while ($loan = mysqli_fetch_assoc($loanResult)): ?>
                                    <tr class="loan-row transition hover:bg-indigo-50/40">
                                        <td class="px-6 py-4 font-bold text-slate-900"><?= htmlspecialchars($loan['nama_peminjam'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="px-5 py-4 text-slate-600"><?= htmlspecialchars($loan['jenis_buku'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= htmlspecialchars($loan['tanggal_pinjam'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $loan['tanggal_kembali'] ? htmlspecialchars($loan['tanggal_kembali'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                        <td class="px-5 py-4">
                                            <?php if ($loan['tanggal_kembali']): ?>
                                                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Sudah Dikembalikan</span>
                                            <?php else: ?>
                                                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700">Sedang Dipinjam</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex justify-end gap-2">
                                                <?php if (!$loan['tanggal_kembali']): ?>
                                                <form method="post" onsubmit="return confirm('Konfirmasi buku sudah dikembalikan?');">
                                                    <input type="hidden" name="action" value="return_loan">
                                                    <input type="hidden" name="id" value="<?= (int) $loan['id']; ?>">
                                                    <input type="hidden" name="tanggal_kembali" value="<?= date('Y-m-d'); ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <button type="submit" class="rounded-lg border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-50">Kembalikan</button>
                                                </form>
                                                <?php endif; ?>
                                                <form method="post" onsubmit="return confirm('Yakin ingin menghapus data peminjaman ini?');">
                                                    <input type="hidden" name="action" value="delete_loan">
                                                    <input type="hidden" name="id" value="<?= (int) $loan['id']; ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600" title="Hapus peminjaman"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; else: ?>
                                    <tr><td colspan="6" class="px-6 py-16 text-center text-slate-400">Belum ada data peminjaman.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        const searchUser = document.getElementById('searchUser');
        const userRows = [...document.querySelectorAll('.user-row')];
        searchUser?.addEventListener('input', (event) => {
            const keyword = event.target.value.toLowerCase().trim();
            userRows.forEach((row) => {
                row.hidden = !row.textContent.toLowerCase().includes(keyword);
            });
        });

        const searchBook = document.getElementById('searchBook');
        const bookRows = [...document.querySelectorAll('.book-row')];
        searchBook?.addEventListener('input', (event) => {
            const keyword = event.target.value.toLowerCase().trim();
            bookRows.forEach((row) => {
                row.hidden = !row.textContent.toLowerCase().includes(keyword);
            });
        });

        const searchLoan = document.getElementById('searchLoan');
        const loanRows = [...document.querySelectorAll('.loan-row')];
        searchLoan?.addEventListener('input', (event) => {
            const keyword = event.target.value.toLowerCase().trim();
            loanRows.forEach((row) => {
                row.hidden = !row.textContent.toLowerCase().includes(keyword);
            });
        });
    </script>
</body>
</html>
<?php
mysqli_free_result($result);
mysqli_free_result($bookResult);
mysqli_free_result($loanResult);
if ($borrowerResult) mysqli_free_result($borrowerResult);
if ($bookOptionResult) mysqli_free_result($bookOptionResult);
mysqli_close($koneksi);
?>