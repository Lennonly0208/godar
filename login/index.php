<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../data_user.php');
    exit;
}

require_once __DIR__ . '/../koneksi.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') !== 'reset_password') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        $error = 'Sesi login tidak valid. Muat ulang halaman.';
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $error = 'Masukkan username atau email dan password.';
        } else {
            $statement = mysqli_prepare($koneksi, 'SELECT id, nama, username, email, `password` FROM user WHERE username = ? OR email = ? LIMIT 1');
            mysqli_stmt_bind_param($statement, 'ss', $identifier, $identifier);
            mysqli_stmt_execute($statement);
            $result = mysqli_stmt_get_result($statement);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($statement);

            $validPassword = false;
            if ($user) {
                $storedPassword = (string) ($user['password'] ?? '');
                if (str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$argon')) {
                    $validPassword = password_verify($password, $storedPassword);
                } else {
                    $validPassword = hash_equals($storedPassword, $password);
                }
            }

            if (!$validPassword) {
                $error = 'Username/email atau password tidak sesuai.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ../data_user.php?tab=dashboard');
                exit;
            }
        }
    }
}

$totalUsers = 0;
$userCount = mysqli_query($koneksi, 'SELECT COUNT(*) AS total FROM user');
if ($userCount) {
    $totalUsers = (int) (mysqli_fetch_assoc($userCount)['total'] ?? 0);
}

$totalBooks = 0;
$bookCount = mysqli_query($koneksi, 'SELECT COUNT(*) AS total FROM buku');
if ($bookCount) {
    $totalBooks = (int) (mysqli_fetch_assoc($bookCount)['total'] ?? 0);
}

$totalLoans = 0;
$activeLoans = 0;
$loanCount = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'loans'");
if ($loanCount) {
    $loanTableExists = (int) (mysqli_fetch_assoc($loanCount)['total'] ?? 0);
    if ($loanTableExists > 0) {
        $loanStats = mysqli_query($koneksi, 'SELECT COUNT(*) AS total, SUM(CASE WHEN tanggal_kembali IS NULL THEN 1 ELSE 0 END) AS active FROM loans');
        if ($loanStats) {
            $stats = mysqli_fetch_assoc($loanStats);
            $totalLoans = (int) ($stats['total'] ?? 0);
            $activeLoans = (int) ($stats['active'] ?? 0);
        }
    }
}

$publicBooks = mysqli_query($koneksi, 'SELECT `ID` AS id, `Judul` AS judul, `Kode Buku` AS kode_buku FROM buku ORDER BY `ID` ASC LIMIT 8');

$resetError = '';
$resetSuccess = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'reset_password') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        $resetError = 'Sesi reset tidak valid. Muat ulang halaman.';
    } else {
        $identifier = trim($_POST['reset_identifier'] ?? '');
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($identifier === '' || $newPassword === '' || $confirmPassword === '') {
            $resetError = 'Lengkapi username/email dan password baru.';
        } elseif (strlen($newPassword) < 6) {
            $resetError = 'Password baru minimal 6 karakter.';
        } elseif (!hash_equals($newPassword, $confirmPassword)) {
            $resetError = 'Konfirmasi password baru tidak sama.';
        } else {
            $resetStatement = mysqli_prepare($koneksi, 'UPDATE user SET `password` = ? WHERE username = ? OR email = ? LIMIT 1');
            if (!$resetStatement) {
                $resetError = 'Reset password tidak dapat diproses.';
            } else {
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                mysqli_stmt_bind_param($resetStatement, 'sss', $passwordHash, $identifier, $identifier);
                if (!mysqli_stmt_execute($resetStatement)) {
                    $resetError = 'Password baru gagal disimpan.';
                } elseif (mysqli_stmt_affected_rows($resetStatement) < 1) {
                    $resetError = 'Username atau email tidak ditemukan.';
                } else {
                    $resetSuccess = 'Password berhasil diperbarui. Silakan login dengan password baru.';
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                }
                mysqli_stmt_close($resetStatement);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#12372e">
    <meta name="description" content="Masuk ke sistem administrasi Perpustakaan Digital Pesut Mahakam.">
    <title>Masuk — Pesut Mahakam</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --cyan: #77daf5;
            --cyan-bright: #bdeeff;
            --ink: #07111a;
            --panel: rgba(8, 22, 32, .78);
            --line: rgba(178, 228, 247, .18);
            --orange: #f2a75d;
        }
        * { box-sizing: border-box; }
        html { scrollbar-width: thin; scrollbar-color: rgba(119,218,245,.38) #071017; }
        body::-webkit-scrollbar { width: 8px; }
        body::-webkit-scrollbar-track { background: #071017; }
        body::-webkit-scrollbar-thumb { background: linear-gradient(#77daf5, #315a70); border-radius: 999px; }
        body {
            margin: 0;
            min-height: 100vh;
            overflow-y: auto;
            overflow-x: hidden;
            font-family: 'Manrope', sans-serif;
            color: #ecf8fc;
            background:
                radial-gradient(circle at 72% 18%, rgba(97, 190, 224, .17), transparent 24rem),
                linear-gradient(135deg, #02070b 0%, #091820 58%, #071017 100%);
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            background:
                linear-gradient(rgba(130, 207, 235, .035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(130, 207, 235, .035) 1px, transparent 1px);
            background-size: 44px 44px;
            mask-image: linear-gradient(to bottom, black 20%, transparent 92%);
        }
        .interface {
            position: relative;
            min-height: 100vh;
            display: block;
            grid-template-columns: none;
        }
        .scene {
            position: relative;
            min-height: max(100vh, 820px);
            overflow: hidden;
            border-right: 0;
            border-bottom: 1px solid var(--line);
        }
        .scene::before {
            content: '';
            position: absolute;
            z-index: 1;
            inset: 0;
            background:
                linear-gradient(90deg, transparent 49.9%, rgba(119,218,245,.08) 50%, transparent 50.1%),
                linear-gradient(transparent 49.9%, rgba(119,218,245,.05) 50%, transparent 50.1%),
                radial-gradient(circle at 50% 52%, rgba(119,218,245,.10), transparent 24rem);
            background-size: 100% 100%, 100% 100%, 100% 100%;
            pointer-events: none;
        }
        .scene::after {
            content: '';
            position: absolute;
            z-index: 2;
            inset: 0;
            background: linear-gradient(90deg, transparent 60%, rgba(2, 8, 12, .58)), linear-gradient(0deg, rgba(2, 8, 12, .72), transparent 45%);
        }
        .orb {
            position: absolute;
            width: 520px;
            height: 520px;
            left: 50%;
            top: 47%;
            transform: translate(-50%, -50%);
            border: 1px solid rgba(151, 220, 245, .24);
            border-radius: 50%;
            box-shadow: 0 0 100px rgba(91, 191, 225, .08), inset 0 0 80px rgba(91, 191, 225, .035);
            width: 360px;
            height: 360px;
            z-index: 3;
        }
        .orb::before, .orb::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            border: 1px dashed rgba(151, 220, 245, .16);
        }
        .orb::before { inset: 54px; }
        .orb::after { inset: 116px; border-style: solid; }
        .android-mark {
            position: absolute;
            z-index: 4;
            left: 50%;
            top: 50%;
            width: 230px;
            height: 300px;
            transform: translate(-50%, -50%);
            opacity: .88;
            transform: translate(-50%, -50%) scale(.68);
        }
        .head {
            position: absolute;
            left: 50%;
            top: 24px;
            width: 128px;
            height: 164px;
            transform: translateX(-50%);
            border: 2px solid rgba(189, 238, 255, .72);
            border-radius: 48% 48% 42% 42%;
            background: linear-gradient(135deg, rgba(170, 226, 246, .12), transparent 60%);
            box-shadow: 0 0 38px rgba(119, 218, 245, .12);
        }
        .head::before {
            content: '';
            position: absolute;
            left: 50%;
            top: -19px;
            width: 3px;
            height: 19px;
            background: var(--cyan);
            box-shadow: 0 0 12px var(--cyan);
        }
        .head::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 43px;
            width: 6px;
            height: 6px;
            transform: translateX(-50%);
            border-radius: 50%;
            background: var(--cyan-bright);
            box-shadow: 0 0 22px 7px rgba(119, 218, 245, .25);
        }
        .torso {
            position: absolute;
            left: 50%;
            bottom: 0;
            width: 210px;
            height: 155px;
            transform: translateX(-50%);
            border: 2px solid rgba(189, 238, 255, .38);
            border-bottom: 0;
            clip-path: polygon(25% 0, 75% 0, 100% 100%, 0 100%);
            background: linear-gradient(150deg, rgba(170, 226, 246, .09), transparent 65%);
        }
        .brand {
            position: absolute;
            z-index: 3;
            left: 44px;
            top: 38px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .brand-glyph {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border: 1px solid rgba(189, 238, 255, .5);
            clip-path: polygon(50% 0, 100% 25%, 100% 75%, 50% 100%, 0 75%, 0 25%);
            color: var(--cyan-bright);
            font-family: 'Space Grotesk', sans-serif;
            font-size: 12px;
            letter-spacing: .12em;
        }
        .brand-name { font-family: 'Space Grotesk', sans-serif; font-size: 14px; letter-spacing: .22em; text-transform: uppercase; }
        .system-status { position: absolute; z-index: 3; left: 44px; bottom: 38px; }
        .system-status small { display: block; margin-bottom: 7px; color: rgba(207, 237, 248, .54); font-size: 10px; letter-spacing: .24em; text-transform: uppercase; }
        .system-status strong { display: flex; align-items: center; color: var(--cyan-bright); font-family: 'Space Grotesk', sans-serif; font-size: 13px; letter-spacing: .08em; }
        .status-dot { display: inline-block; width: 7px; height: 7px; margin-right: 8px; border-radius: 50%; background: #77dba8; box-shadow: 0 0 12px #77dba8; }
        .system-clock { display: none; }
        .system-clock small { display: block; color: rgba(207,237,248,.42); font-size: 9px; letter-spacing: .18em; text-transform: uppercase; }
        .system-clock strong { display: block; margin-top: 5px; color: var(--cyan-bright); font-family: 'Space Grotesk', sans-serif; font-size: 18px; letter-spacing: .08em; }
        .login-panel {
            position: fixed;
            z-index: 50;
            top: 50%;
            right: 54px;
            width: 430px;
            min-height: 520px;
            display: none;
            flex-direction: column;
            justify-content: center;
            padding: 58px 54px;
            border: 1px solid rgba(189, 238, 255, .18);
            background: rgba(3, 10, 15, .94);
            backdrop-filter: blur(24px);
            box-shadow: -30px 30px 80px rgba(0, 0, 0, .38);
            transform: translateY(-50%);
        }
        .login-panel.open { display: flex; animation: loginReveal .28s ease both; }
        @keyframes loginReveal { from { opacity: 0; transform: translate(24px, -50%) scale(.98); } to { opacity: 1; transform: translate(0, -50%) scale(1); } }
        .login-backdrop {
            position: fixed;
            z-index: 49;
            inset: 0;
            display: none;
            background: rgba(1, 7, 11, .58);
            backdrop-filter: blur(4px);
        }
        .login-backdrop.open { display: block; }
        .close-login {
            position: absolute;
            top: 18px;
            right: 18px;
            width: 34px;
            height: 34px;
            border: 1px solid rgba(189, 238, 255, .18);
            background: rgba(119, 218, 245, .04);
            color: #dff6ff;
            cursor: pointer;
        }
        .panel-code { margin-bottom: 30px; color: rgba(196, 232, 244, .42); font-family: 'Space Grotesk', monospace; font-size: 10px; letter-spacing: .22em; }
        h1 { margin: 0; font-family: 'Space Grotesk', sans-serif; font-size: 46px; line-height: 1; letter-spacing: -.04em; }
        .subtitle { margin: 14px 0 38px; color: rgba(213, 235, 243, .58); font-size: 13px; }
        .field { margin-bottom: 18px; }
        .field label { display: block; margin-bottom: 9px; color: rgba(213, 235, 243, .72); font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .field input {
            width: 100%;
            height: 54px;
            border: 1px solid rgba(176, 225, 243, .16);
            border-radius: 2px;
            outline: none;
            background: rgba(3, 13, 19, .72);
            color: #effaff;
            padding: 0 18px;
            font: 500 14px 'Manrope', sans-serif;
            transition: .25s ease;
        }
        .field input::placeholder { color: rgba(213, 235, 243, .28); }
        .field input:focus { border-color: rgba(119, 218, 245, .72); box-shadow: 0 0 0 3px rgba(119, 218, 245, .07), inset 3px 0 0 var(--cyan); }
        .error { margin: 0 0 18px; border-left: 2px solid #f09c83; background: rgba(239, 145, 113, .08); color: #ffc7b4; padding: 12px 14px; font-size: 12px; }
        .password-wrap { position: relative; }
        .password-wrap input { padding-right: 58px; }
        .toggle-password { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: rgba(189, 238, 255, .58); cursor: pointer; font-size: 11px; }
        .submit {
            position: relative;
            width: 100%;
            height: 56px;
            margin-top: 8px;
            border: 1px solid rgba(189, 238, 255, .42);
            border-radius: 2px;
            overflow: hidden;
            background: linear-gradient(100deg, rgba(96, 191, 221, .16), rgba(96, 191, 221, .07));
            color: #e8f8fd;
            font: 800 12px 'Manrope', sans-serif;
            letter-spacing: .16em;
            text-transform: uppercase;
            cursor: pointer;
            transition: .25s ease;
        }
        .submit::before { content: ''; position: absolute; left: 0; top: 0; width: 3px; height: 100%; background: var(--cyan-bright); box-shadow: 0 0 14px var(--cyan); }
        .submit:hover { background: rgba(119, 218, 245, .18); border-color: var(--cyan); transform: translateY(-2px); box-shadow: 0 14px 30px rgba(24, 136, 172, .12); }
        .corner { position: absolute; width: 26px; height: 26px; border-color: rgba(189, 238, 255, .32); }
        .corner.tl { left: 24px; top: 24px; border-left: 1px solid; border-top: 1px solid; }
        .corner.br { right: 24px; bottom: 24px; border-right: 1px solid; border-bottom: 1px solid; }
        .top-nav {
            position: fixed;
            z-index: 20;
            left: 44px;
            right: 44px;
            top: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 6px;
        }
        .top-nav a, .top-nav button {
            border: 0;
            background: transparent;
            color: rgba(225, 243, 249, .62);
            text-decoration: none;
            padding: 10px 12px;
            font: 700 10px 'Manrope', sans-serif;
            letter-spacing: .11em;
            text-transform: uppercase;
            cursor: pointer;
            transition: .2s ease;
        }
        .top-nav a:hover, .top-nav a.active, .top-nav button:hover { color: var(--cyan-bright); }
        .top-nav a.active { border-bottom: 1px solid var(--cyan); }
        .top-nav .enter-button {
            margin-left: 8px;
            border: 1px solid rgba(189, 238, 255, .38);
            color: #edfaff;
            background: rgba(119, 218, 245, .08);
        }
        .public-content {
            position: absolute;
            z-index: 5;
            left: 44px;
            top: 158px;
            bottom: auto;
            width: min(780px, calc(100% - 88px));
        }
        .public-kicker { display: flex; align-items: center; gap: 12px; color: var(--orange); font-size: 10px; font-weight: 800; letter-spacing: .22em; text-transform: uppercase; }
        .public-kicker::before { content: ''; width: 44px; height: 1px; background: var(--orange); }
        .public-title { margin: 14px 0 12px; max-width: 650px; font-family: 'Space Grotesk', sans-serif; font-size: clamp(42px, 5.4vw, 74px); line-height: .92; letter-spacing: -.06em; }
        .public-text { max-width: 560px; margin: 0; color: rgba(220, 241, 248, .64); font-size: 14px; line-height: 1.8; }
        .public-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; width: min(620px, 100%); margin-top: 22px; }
        .public-card { min-height: 94px; border-radius: 3px; box-shadow: inset 0 1px rgba(255,255,255,.025), 0 18px 40px rgba(0,0,0,.08); }
        .public-card::after { content: ''; position: absolute; right: -18px; bottom: -18px; width: 58px; height: 58px; border: 1px solid rgba(119, 218, 245, .12); border-radius: 50%; }
        .public-card small { display: block; color: rgba(213, 235, 243, .42); font-size: 9px; letter-spacing: .12em; text-transform: uppercase; }
        .public-card small::before { content: '●'; margin-right: 7px; color: var(--cyan); font-size: 7px; }
        .public-card strong { display: block; margin-top: 8px; color: #eaf8fc; font-family: 'Space Grotesk', sans-serif; font-size: 13px; }
        .public-view { display: none; }
        .public-view.active { display: block; animation: publicReveal .38s cubic-bezier(.2,.75,.25,1) both; }
        @keyframes publicReveal { from { opacity: 0; transform: translateY(18px); filter: blur(5px); } to { opacity: 1; transform: translateY(0); filter: blur(0); } }
        .city-lights { position: absolute; z-index: 3; left: 0; right: 0; bottom: 0; height: 38%; pointer-events: none; overflow: hidden; }
        .city-lights::before {
            content: '';
            position: absolute;
            left: 58%;
            bottom: -80px;
            width: 760px;
            height: 260px;
            transform: perspective(500px) rotateX(58deg);
            background:
                linear-gradient(90deg, transparent 8%, rgba(119,218,245,.18) 8.5%, transparent 9.2%) 0 0 / 92px 100%,
                linear-gradient(rgba(119,218,245,.10) 1px, transparent 1px) 0 0 / 100% 22px;
            mask-image: linear-gradient(to right, transparent, black 12%, black 88%, transparent);
            animation: cityGrid 4s linear infinite;
        }
        @keyframes cityGrid { to { background-position: 92px 0, 0 22px; } }
        .light-beam { position: absolute; bottom: 0; width: 1px; height: 72%; background: linear-gradient(to top, rgba(119,218,245,.55), transparent); box-shadow: 0 0 12px rgba(119,218,245,.5); opacity: .38; animation: beamPulse 3.8s ease-in-out infinite; }
        .light-beam.one { left: 31%; height: 48%; animation-delay: -.8s; }
        .light-beam.two { left: 56%; height: 62%; animation-delay: -2.2s; }
        .light-beam.three { left: 78%; height: 40%; animation-delay: -1.4s; }
        @keyframes beamPulse { 0%,100% { opacity:.12; transform:scaleY(.72); } 50% { opacity:.58; transform:scaleY(1); } }
        .data-particle { position:absolute; z-index:4; color:rgba(189,238,255,.34); font-family:'Space Grotesk',monospace; font-size:9px; letter-spacing:.18em; pointer-events:none; animation:dataFloat 9s linear infinite; }
        .data-particle.p1 { left:47%; top:18%; }
        .data-particle.p2 { left:72%; top:28%; animation-delay:-3.5s; }
        .data-particle.p3 { left:63%; top:68%; animation-delay:-6s; }
        @keyframes dataFloat { 0% { opacity:0; transform:translateY(18px); } 20%,70% { opacity:.7; } 100% { opacity:0; transform:translateY(-42px); } }
        .orb { animation: orbFloat 6s ease-in-out infinite; }
        @keyframes orbFloat { 0%,100% { margin-top:-8px; } 50% { margin-top:8px; } }
        @media (max-width: 900px) {
            body { overflow-y: auto; }
            .interface { grid-template-columns: 1fr; }
            .scene { display: block; min-height: 100vh; border-right: 0; border-bottom: 1px solid var(--line); }
            .top-nav {
                position: fixed;
                left: 0;
                right: 0;
                top: 0;
                height: 58px;
                padding: 10px 12px;
                justify-content: center;
                background: rgba(3, 10, 15, .94);
                border-bottom: 1px solid var(--line);
            }
            .top-nav a, .top-nav button { padding: 8px 7px; font-size: 9px; }
            .top-nav .enter-button { margin-left: 2px; }
            .login-panel { top: 70px; right: 12px; left: 12px; width: auto; min-height: 0; max-height: calc(100vh - 82px); padding: 52px 24px 30px; transform: none; overflow-y: auto; }
            .login-panel.open { animation: loginRevealMobile .25s ease both; }
            @keyframes loginRevealMobile { from { opacity: 0; transform: translateY(12px) scale(.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
            h1 { font-size: 38px; }
            .brand { left: 24px; top: 78px; }
            .brand-name { font-size: 11px; }
            .public-content { top: 130px; bottom: auto; width: calc(100% - 48px); }
            .public-title { font-size: 34px; }
            .public-grid { grid-template-columns: repeat(3, minmax(130px, 1fr)); width: calc(100vw - 48px); overflow-x: auto; }
            .orb { width: 360px; height: 360px; }
            .android-mark { transform: translate(-50%, -50%) scale(.68); }
        }
        .public-kicker b { color: rgba(189,238,255,.28); }
        .interactive-card {
            position: relative;
            appearance: none;
            -webkit-appearance: none;
            border: 1px solid rgba(119, 218, 245, .18);
            background: linear-gradient(145deg, rgba(12, 42, 55, .92), rgba(5, 18, 27, .88));
            color: #eaf8fc;
            text-align: left;
            cursor: pointer;
            font-family: inherit;
            backdrop-filter: blur(12px);
            box-shadow: inset 0 1px rgba(189, 238, 255, .04), 0 16px 36px rgba(0, 0, 0, .16);
            transition: .25s cubic-bezier(.2,.75,.25,1);
        }
        .card-index { position:absolute; right:12px; top:10px; color:rgba(189,238,255,.18); font-family:'Space Grotesk',sans-serif; font-size:10px; }
        .interactive-card em { display:block; margin-top:10px; color:var(--cyan); font-size:9px; font-style:normal; font-weight:800; letter-spacing:.06em; text-transform:uppercase; }
        .home-status-row { display:flex; align-items:center; gap:24px; width:min(620px,100%); margin-top:16px; color:rgba(213,235,243,.42); font-size:9px; letter-spacing:.09em; text-transform:uppercase; }
        .home-status-row span { border-right:1px solid rgba(189,238,255,.10); padding-right:22px; }
        .home-status-row span:last-child { border-right:0; }
        .home-status-row i { display:inline-block; width:6px; height:6px; margin-right:7px; border-radius:50%; background:#77dba8; box-shadow:0 0 10px #77dba8; }
        .home-status-row b { color:var(--cyan-bright); }
        /* Library publication theme */
        body:has(.library-home) { background: #f4eddd !important; color: #1f2d27; }
        body:has(.library-home) .interface .scene,
        body:has(.library-home) .top-nav { display: none !important; }
        body:has(.library-home) .login-backdrop.open { display: block !important; }
        .lib-trending button { border:0; background:transparent; color:#657268; cursor:pointer; font:800 12px 'Manrope',sans-serif; }
        .lib-trending button:hover { color:#9a5437; }
        .lib-catalog { margin-top:22px; }
        .lib-catalog-head { display:flex; align-items:end; justify-content:space-between; margin-bottom:14px; }
        .lib-catalog-head h2 { margin:0; color:#18372f; font-family:Georgia,serif; font-size:26px; }
        .lib-catalog-head span { color:#7a806b; font-size:12px; }
        .lib-books { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
        .lib-book { position:relative; min-height:174px; border:1px solid #dfd3b7; border-radius:14px; background:#fffaf0; padding:18px; cursor:pointer; box-shadow:0 10px 24px rgba(63,48,27,.05); transition:.2s ease; }
        .lib-book:hover { transform:translateY(-5px); border-color:#c49a48; box-shadow:0 16px 30px rgba(63,48,27,.10); }
        .lib-book::before { content:''; position:absolute; left:0; top:18px; bottom:18px; width:5px; border-radius:0 4px 4px 0; background:#8a4b32; }
        .lib-book-code { color:#9a8060; font-size:10px; font-weight:900; letter-spacing:.12em; text-transform:uppercase; }
        .lib-book h3 { margin:14px 0 8px; color:#18372f; font-family:Georgia,serif; font-size:18px; line-height:1.25; }
        .lib-book p { margin:0; color:#718076; font-size:12px; }
        .lib-book-status { position:absolute; right:14px; top:14px; width:8px; height:8px; border-radius:50%; background:#68a56f; box-shadow:0 0 0 4px rgba(104,165,111,.12); }
        .lib-empty { display:none; grid-column:1/-1; border:1px dashed #d6c79f; border-radius:12px; padding:30px; text-align:center; color:#718076; }
        body:has(.library-home) .login-panel { position:fixed; z-index:100; top:50%; right:38px; width:420px; min-height:500px; display:none; border:1px solid #d9caab; border-radius:18px; background:#fffaf0; color:#22352d; box-shadow:0 30px 70px rgba(52,42,25,.28); transform:translateY(-50%); }
        body:has(.library-home) .login-panel.open { display:flex; }
        body:has(.library-home) .login-backdrop.open { display: block !important; }
        @media(max-width:900px){
            .lib-books { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .lib-trending { overflow-x:auto; }
        }
        @media(max-width:600px){.lib-side{grid-template-columns:1fr}.lib-feature-actions{flex-wrap:wrap}.lib-feature{min-height:430px}.lib-brand small{display:none}}
        /* Login visibility fix: keep the modal outside the hidden legacy scene */
        body.library-page .interface { display: block !important; }
        body.library-page .interface .scene { display: none !important; }
        body.library.page .top-nav { display: none !important; }
        body.library-page .login-backdrop { z-index: 98 !important; }
        body.library-page .login-panel {
            display: none !important;
            z-index: 99 !important;
            top: 20px !important;
            right: 20px !important;
            bottom: 20px !important;
            width: 430px !important;
            height: auto !important;
            min-height: 0 !important;
            padding: 54px 48px 44px !important;
            border-radius: 18px !important;
            overflow-y: auto !important;
            transform: none !important;
            justify-content: center !important;
        }
        body.library-page .login-panel.open { display: flex !important; animation: loginDrawerIn .32s cubic-bezier(.2,.75,.25,1) both; }
        body.library.page .login-backdrop.open { background: rgba(24,55,47,.18) !important; backdrop-filter: blur(3px) !important; }
        body.library-page .login-panel .panel-code {
            margin-bottom: 26px !important;
            color: #a68c5d !important;
            font-size: 10px !important;
        }
        body.library-page .login-panel h1 {
            font-family: Georgia, 'Times New Roman', serif !important;
            color: #18372f !important;
            font-size: 44px !important;
            line-height: 1 !important;
        }
        body.library-page .login-panel .subtitle {
            margin: 12px 0 32px !important;
            color: #718077 !important;
            font-size: 14px !important;
            line-height: 1.7 !important;
        }
        body.library-page .login-panel .field { margin-bottom: 16px !important; }
        body.library-page .login-panel .field label {
            color: #526158 !important;
            font-size: 10px !important;
            letter-spacing: .14em !important;
        }
        body.library-page .login-panel .field input {
            height: 56px !important;
            border: 1px solid #ddd2b7 !important;
            border-radius: 10px !important;
            background: #fff !important;
            color: #26362e !important;
            padding: 0 16px !important;
            font-size: 14px !important;
        }
        body.library-page .login-panel .field input:focus {
            border-color: #9a5a3c !important;
            box-shadow: 0 0 0 4px rgba(154,90,60,.10), inset 3px 0 0 #9a5a3c !important;
        }
        body.library-page .login-panel .toggle-password { color: #9a5a3c !important; font-weight: 800 !important; }
        body.library-page .login-panel .submit {
            height: 58px !important;
            border: 0 !important;
            border-radius: 10px !important;
            background: #18372f !important;
            color: #fff !important;
            box-shadow: 0 12px 24px rgba(24,55,47,.16) !important;
        }
        body.library-page .login-panel .submit:hover { background: #23483d !important; }
        body.library-page .login-panel .submit::before { background: #dcc48f !important; }
        body.library-page .login-panel .close-login {
            width: 38px !important;
            height: 38px !important;
            border: 1px solid #ded4bd !important;
            border-radius: 50% !important;
            background: #fff !important;
            color: #18372f !important;
        }
        body.library-page .login-panel .error {
            border: 1px solid #e9bdae !important;
            border-left: 3px solid #9a5a3c !important;
            border-radius: 8px !important;
            background: #fbefea !important;
            color: #7d4936 !important;
        }
        body.library-page .auth-reset { margin-top:18px; border-top:1px solid #e2dbc7; padding-top:14px; }
        body.library-page .auth-reset summary { color:#7d503f; font-size:12px; font-weight:900; cursor:pointer; user-select:none; }
        body.library.page .auth-reset[open] { padding-bottom:4px; }
        body.library-page .auth-reset form { margin-top:14px; }
        body.library-page .auth-reset-submit { margin-top:2px; }
        body.library-page .auth-success { margin:12px 0 14px; border:1px solid #bcd0bb; border-left:3px solid #4f8059; border-radius:9px; background:#edf6ed; color:#466d4d; padding:12px 14px; font-size:12px; }
        body.library-page .auth-footer { margin-top:20px; padding-top:16px; border-top:1px solid #e2dbc7; display:flex; justify-content:space-between; color:#92998f; font-size:11px; }
        body.library.page .auth-footer span:last-child { color:#587061; }
        @keyframes loginDrawerIn {
            from { opacity: 0; transform: translateX(28px) scale(.985) !important; }
            to { opacity: 1; transform: translateX(0) scale(1) !important; }
        }
        @media (max-width: 600px) {
            body.library-page .login-panel {
                top: 8px !important;
                right: 8px !important;
                bottom: 8px !important;
                left: 8px !important;
                width: auto !important;
                padding: 48px 24px 28px !important;
                border-radius: 14px !important;
            }
            body.library-page .login-panel h1 { font-size: 38px !important; }
        }
    </style>
    <style id="pesut-auth-final">
        :root { --pine:#12372e; --pine-2:#1d4a3d; --cream:#f3efdf; --paper:#fbf9f1; --gold:#d8c38d; --copper:#a85f43; }
        html, body.library-page { min-height:100%; margin:0 !important; }
        body.library-page { overflow-x:hidden !important; background:var(--cream) !important; color:#183128 !important; font-family:'Manrope',Arial,sans-serif !important; }
        body.library-page .auth-page { position:relative; min-height:100vh; display:grid; grid-template-columns:minmax(480px,1.12fr) minmax(390px,.88fr); }
        body.library-page .auth-visual { position:relative; min-height:100vh; overflow:hidden; display:flex; flex-direction:column; justify-content:space-between; padding:38px 54px 34px; isolation:isolate; background:linear-gradient(115deg,rgba(11,43,34,.98),rgba(24,66,53,.94) 58%,rgba(105,75,55,.78)),#14382e; }
        body.library.page .auth-visual::before { content:''; position:absolute; z-index:-1; inset:0; background:radial-gradient(circle at 82% 68%,rgba(225,193,123,.22),transparent 19rem),linear-gradient(rgba(255,255,255,.025) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.025) 1px,transparent 1px); background-size:auto,44px 44px,44px 44px; }
        body.library.page .auth-visual::after { content:'PM'; position:absolute; z-index:-1; right:-28px; bottom:-86px; color:rgba(255,255,255,.035); font:700 280px/1 Georgia,serif; letter-spacing:-.12em; }
        body.library-page .auth-brand { display:flex; align-items:center; gap:13px; }
        body.library-page .auth-mark { width:50px; height:50px; display:grid; place-items:center; border:1px solid rgba(239,220,170,.38); border-radius:50%; background:rgba(247,239,210,.10); color:#ead89f; font:700 16px Georgia,serif; box-shadow:inset 0 0 0 5px rgba(255,255,255,.025); }
        body.library.page .auth-brand strong { display:block; color:#fff; font:700 20px Georgia,serif; }
        body.library-page .auth-brand small { display:block; margin-top:5px; color:#bfd0c7; font-size:9px; font-weight:800; letter-spacing:.17em; text-transform:uppercase; }
        body.library-page .auth-message { max-width:650px; margin:auto 0 38px; }
        body.library-page .auth-kicker { display:flex; align-items:center; gap:12px; margin-bottom:20px; color:#dfc889; font-size:10px; font-weight:900; letter-spacing:.19em; text-transform:uppercase; }
        body.library.page .auth-kicker::before { content:''; width:44px; height:1px; background:#dfc889; }
        body.library.page .auth-message h1 { max-width:620px; margin:0; color:#fff; font:700 clamp(44px,5vw,72px)/.98 Georgia,'Times New Roman',serif; letter-spacing:-.055em; }
        body.library.page .auth-message p { max-width:520px; margin:22px 0 0; color:#d3e0d8; font-size:15px; line-height:1.82; }
        body.library-page .auth-stats { display:flex; gap:38px; padding-top:18px; border-top:1px solid rgba(255,255,255,.10); }
        body.library-page .auth-stats span { color:#b4c7bc; font-size:9px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
        body.library.page .auth-stats strong { display:block; margin-bottom:5px; color:#fff; font:700 24px Georgia,serif; }
        body.library-page .auth-form-side { position:relative; min-height:100vh; display:grid; place-items:center; padding:48px 64px; background:radial-gradient(circle at 100% 0%,rgba(216,195,141,.18),transparent 19rem),linear-gradient(145deg,#fbf9f1,#f3efdf); }
        body.library-page .auth-form-side::before { content:''; position:absolute; top:26px; right:26px; width:58px; height:58px; border-top:1px solid rgba(18,55,46,.10); border-right:1px solid rgba(18,55,46,.10); }
        body.library-page .auth-card { width:min(430px,100%); animation:authEnter .55s cubic-bezier(.2,.75,.25,1) both; }
        @keyframes authEnter { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
        body.library-page .auth-card-head { margin-bottom:32px; }
        body.library-page .auth-card-head span { display:block; margin-bottom:10px; color:var(--copper); font-size:10px; font-weight:900; letter-spacing:.17em; text-transform:uppercase; }
        body.library-page .auth-card-head h2 { margin:0; color:var(--pine); font:700 44px/1 Georgia,'Times New Roman',serif; letter-spacing:-.045em; }
        body.library-page .auth-card-head p { margin:13px 0 0; color:#737f77; font-size:14px; line-height:1.65; }
        body.library-page .auth-field { margin-bottom:17px; }
        body.library.page .auth-field label { display:block; margin-bottom:8px; color:#53645b; font-size:10px; font-weight:900; letter-spacing:.10em; text-transform:uppercase; }
        body.library-page .auth-field input { width:100%; height:60px; border:1px solid #ddd5bf; border-radius:11px; outline:none; background:rgba(255,255,255,.92); color:#26382f; padding:0 17px; font:600 14px 'Manrope',Arial,sans-serif; box-shadow:0 6px 18px rgba(49,43,29,.025); transition:.18s ease; }
        body.library-page .auth-field input::placeholder { color:#aaa999; }
        body.library-page .auth-field input:focus { border-color:#a46a50; background:#fff; box-shadow:0 0 0 4px rgba(168,95,67,.09),0 10px 24px rgba(49,43,29,.05); }
        body.library-page .auth-password { position:relative; }
        body.library.page .auth-password input { padding-right:82px; }
        body.library-page .auth-password button { position:absolute; right:10px; top:50%; height:40px; transform:translateY(-50%); border:1px solid #e4dcc5; border-radius:8px; background:#f7f3e7; color:#7d503f; padding:0 11px; font-size:9px; font-weight:900; letter-spacing:.08em; cursor:pointer; }
        body.library-page .auth-error { margin:0 0 18px; border:1px solid #dfbaa9; border-left:3px solid var(--copper); border-radius:9px; background:#fdf1ec; color:#774332; padding:12px 14px; font-size:12px; }
        body.library-page .auth-submit { position:relative; width:100%; height:60px; margin-top:8px; overflow:hidden; border:0; border-radius:11px; background:var(--pine); color:#fff; font:900 11px 'Manrope',Arial,sans-serif; letter-spacing:.13em; text-transform:uppercase; cursor:pointer; box-shadow:0 14px 28px rgba(18,55,46,.16); transition:.22s ease; }
        body.library-page .auth-submit::after { content:'→'; position:absolute; right:20px; top:50%; color:#dfca96; font-size:18px; transform:translateY(-53%); }
        body.library-page .auth-submit:hover { transform:translateY(-2px); background:#1b4a3e; box-shadow:0 18px 34px rgba(18,55,46,.22); }
        body.library.page .auth-footer { margin-top:20px; padding-top:16px; border-top:1px solid #e2dbc7; display:flex; justify-content:space-between; color:#92998f; font-size:11px; }
        body.library.page .auth-footer span:last-child { color:#587061; }
        @media(max-width:980px){body.library-page .auth-page{grid-template-columns:minmax(360px,.85fr) minmax(390px,1.15fr)}body.library-page .auth-visual{padding:32px 38px}body.library-page .auth-message h1{font-size:48px}body.library-page .auth-form-side{padding:40px}}
        @media(max-width:760px){body.library-page .auth-page{display:block}body.library-page .auth-visual{display:none}body.library-page .auth-form-side{min-height:100vh;padding:28px 20px;background:radial-gradient(circle at 50% -5%,rgba(216,195,141,.34),transparent 17rem),linear-gradient(145deg,#fbf9f1,#f3efdf)}body.library-page .auth-form-side::before{display:none}body.library-page .auth-card{width:100%;max-width:430px;padding:28px 22px;border:1px solid #e2dac3;border-radius:18px;background:rgba(255,254,249,.82);box-shadow:0 18px 50px rgba(49,43,29,.09);backdrop-filter:blur(14px)}body.library-page .auth-card-head h2{font-size:38px}}
        @media(max-width:420px){body.library-page .auth-form-side{padding:14px}body.library-page .auth-card{padding:24px 18px}body.library-page .auth-card-head h2{font-size:34px}}
    </style>
</head>
<body class="library-page">
    <main class="auth-page">
        <section class="auth-visual" aria-label="Perpustakaan Digital Pesut Mahakam">
            <div class="auth-brand">
                <span class="auth-mark">PM</span>
                <span><strong>Pesut Mahakam</strong><small>Perpustakaan Digital</small></span>
            </div>
            <div class="auth-message">
                <span class="auth-kicker">Selamat datang kembali</span>
                <h1>Gerbang menuju ruang pengetahuan.</h1>
                <p>Kelola koleksi, pantau peminjaman, dan temukan informasi perpustakaan melalui satu ruang administrasi.</p>
            </div>
            <div class="auth-stats">
                <span><strong><?= number_format($totalBooks); ?></strong>Koleksi buku</span>
                <span><strong><?= number_format($activeLoans); ?></strong>Peminjaman aktif</span>
            </div>
        </section>

        <section class="auth-form-side">
            <div class="auth-card">
                <div class="auth-card-head">
                    <span>Masuk ke sistem</span>
                    <h2>Selamat datang</h2>
                    <p>Gunakan akun administrator Anda untuk melanjutkan.</p>
                </div>

                <?php if ($error !== ''): ?><div class="auth-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                <?php if ($resetError !== ''): ?><div class="auth-error" role="alert"><?= htmlspecialchars($resetError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                <?php if ($resetSuccess !== ''): ?><div class="auth-success" role="alert"><?= htmlspecialchars($resetSuccess, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

                <form method="post" autocomplete="on">
                    <div class="auth-field">
                        <label for="identifier">Username atau Email</label>
                        <input id="identifier" name="identifier" type="text" placeholder="Masukkan username atau email" required autofocus value="<?= htmlspecialchars($_POST['identifier'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="auth-field auth-password">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" placeholder="Masukkan password" required>
                        <button type="button" id="toggleAuthPassword" aria-label="Tampilkan password">LIHAT</button>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    <button class="auth-submit" type="submit">Masuk ke Dashboard</button>
                </form>

                <details class="auth-reset" <?= ($resetError !== '' || $resetSuccess !== '') ? 'open' : ''; ?>>
                    <summary>Reset password akun</summary>
                    <?php if ($resetError !== ''): ?><div class="auth-error" role="alert"><?= htmlspecialchars($resetError, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                    <?php if ($resetSuccess !== ''): ?><div class="auth-success" role="status"><?= htmlspecialchars($resetSuccess, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
                    <form method="post" autocomplete="off">
                        <input type="hidden" name="action" value="reset_password">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="auth-field">
                            <label for="reset_identifier">Username atau Email</label>
                            <input id="reset_identifier" name="reset_identifier" type="text" required placeholder="Masukkan username atau email">
                        </div>
                        <div class="auth-field">
                            <label for="new_password">Password Baru</label>
                            <input id="new_password" name="new_password" type="password" minlength="6" required placeholder="Minimal 6 karakter">
                        </div>
                        <div class="auth-field">
                            <label for="confirm_password">Konfirmasi Password</label>
                            <input id="confirm_password" name="confirm_password" type="password" minlength="6" required placeholder="Ulangi password baru">
                        </div>
                        <button class="auth-submit auth-reset-submit" type="submit">Reset Password</button>
                    </form>
                </details>

                <div class="auth-footer"><span>Pesut Mahakam</span><span>Akses Aman · Secure</span></div>
            </div>
        </section>
    </main>

    <script>
        const authPassword = document.getElementById('password');
        const authToggle = document.getElementById('toggleAuthPassword');
        authToggle?.addEventListener('click', () => {
            const visible = authPassword.type === 'text';
            authPassword.type = visible ? 'password' : 'text';
            authToggle.textContent = visible ? 'LIHAT' : 'SEMBUNYI';
            authToggle.setAttribute('aria-label', visible ? 'Tampilkan password' : 'Sembunyikan password');
        });

        const navLinks = document.querySelectorAll('.nav-link');
        navLinks.forEach((link) => {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                const viewName = link.dataset.view;
                navLinks.forEach((item) => item.classList.remove('active'));
                link.classList.add('active');
                document.querySelectorAll('.public-view').forEach((view) => view.classList.remove('active'));
                document.getElementById(`view-${viewName}`)?.classList.add('active');
                history.replaceState(null, '', `#${viewName}`);
            });
        });

        document.querySelectorAll('.interactive-card').forEach((card) => {
            card.addEventListener('click', () => {
                if (card.dataset.login) { openLogin(); return; }
                const target = card.dataset.nav;
                document.querySelector(`.nav-link[data-view="${target}"]`)?.click();
            });
        });

        const loginPanel = document.getElementById('loginPanel');
        const loginBackdrop = document.getElementById('loginBackdrop');

        function openLogin() {
            loginPanel?.classList.add('open');
            loginBackdrop?.classList.add('open');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('identifier')?.focus(), 200);
        }

        function closeLogin() {
            loginPanel?.classList.remove('open');
            loginBackdrop?.classList.remove('open');
            document.body.style.overflow = '';
        }

        document.getElementById('enterLogin')?.addEventListener('click', openLogin);
        document.getElementById('closeLogin')?.addEventListener('click', closeLogin);
        loginBackdrop?.addEventListener('click', closeLogin);
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeLogin();
        });

        const initialView = location.hash.replace('#', '') || 'beranda';
        const initialLink = document.querySelector(`[data-view="${initialView}"]`);
        if (initialLink) initialLink.click();

        <?php if ($error !== ''): ?>
        // Login error remains visible directly in the authentication card.
        <?php endif; ?>

        function updateClock() {
            const clock = document.getElementById('systemClock');
            if (clock) clock.textContent = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).format(new Date());
        }
        updateClock();
        setInterval(updateClock, 1000);

        document.getElementById('enterLibraryLogin')?.addEventListener('click', openLogin);

        const catalogSearch = document.querySelector('.lib-searchbar input');
        const catalogForm = document.querySelector('.lib-searchbar');
        const catalogCards = [...document.querySelectorAll('.lib-book')];
        const catalogCount = document.getElementById('catalogCount');
        const catalogEmpty = document.getElementById('catalogEmpty');

        function filterCatalog(keyword = '') {
            const query = keyword.toLowerCase().trim();
            let visible = 0;
            catalogCards.forEach((card) => {
                const match = card.dataset.title.includes(query) || card.textContent.toLowerCase().includes(query);
                card.hidden = !match;
                if (match) visible++;
            });
            if (catalogCount) catalogCount.textContent = `Menampilkan ${visible} judul`;
            if (catalogEmpty) catalogEmpty.style.display = visible === 0 ? 'block' : 'none';
        }

        catalogSearch?.addEventListener('input', (event) => filterCatalog(event.target.value));
        catalogForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            filterCatalog(catalogSearch?.value || '');
            document.getElementById('catalogSection')?.scrollIntoView({ behavior:'smooth', block:'start' });
        });

        document.querySelectorAll('.lib-trending button').forEach((button) => {
            button.addEventListener('click', () => {
                if (catalogSearch) catalogSearch.value = button.dataset.search || '';
                filterCatalog(button.dataset.search || '');
                document.getElementById('catalogSection')?.scrollIntoView({ behavior:'smooth', block:'start' });
            });
        });

        catalogCards.forEach((card) => {
            const showDetail = () => {
                const title = card.querySelector('h3')?.textContent || 'Buku';
                const code = card.querySelector('.lib-book-code')?.textContent || 'KOLEKSI';
                card.querySelector('p').textContent = `${title} · ${code.trim()} · Status: Tersedia`;
            };
            card.addEventListener('click', showDetail);
            card.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    showDetail();
                }
            });
        });

        document.querySelector('.lib-app')?.addEventListener('click', openLogin);
        document.querySelector('.lib-app')?.setAttribute('role', 'button');
        document.querySelector('.lib-app')?.setAttribute('tabindex', '0');
        document.querySelector('.lib-app')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') openLogin();
        });
    </script>
</body>
</html>
