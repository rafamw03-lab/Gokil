<?php
require_once __DIR__ . '/auth.php';
app_start_session();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pesan = '';
$nama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaValue = $_POST['nama'] ?? '';
    $passwordValue = $_POST['password'] ?? '';
    $nama = is_string($namaValue) ? trim($namaValue) : '';
    $password = is_string($passwordValue) ? $passwordValue : '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!is_string($csrfToken) || !hash_equals(app_csrf_token(), $csrfToken)) {
        $pesan = 'Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($nama === '' || $password === '') {
        $pesan = 'Nama dan password wajib diisi.';
    } else {
        require_once __DIR__ . '/../konektor.php';
        if (!$konektor) {
            $pesan = 'Koneksi database gagal. Periksa konfigurasi koneksi.';
        } else {
            $stmt = mysqli_prepare(
                $konektor,
                'SELECT id, nama, password FROM user WHERE nama = ?'
            );
            if (!$stmt) {
                die('Gagal menyiapkan autentikasi: ' . mysqli_error($konektor));
            }

            mysqli_stmt_bind_param($stmt, 's', $nama);
            if (!mysqli_stmt_execute($stmt)) {
                die('Gagal memeriksa akun: ' . mysqli_stmt_error($stmt));
            }

            $result = mysqli_stmt_get_result($stmt);
            $authenticatedUser = null;
            $needsPasswordHash = false;
            while ($user = mysqli_fetch_assoc($result)) {
                $storedPassword = (string) $user['password'];
                if (password_verify($password, $storedPassword)) {
                    $authenticatedUser = $user;
                    break;
                }

                if (!password_get_info($storedPassword)['algo'] && hash_equals($storedPassword, $password)) {
                    $authenticatedUser = $user;
                    $needsPasswordHash = true;
                    break;
                }
            }
            mysqli_stmt_close($stmt);

            if ($authenticatedUser !== null && $needsPasswordHash) {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $updateStmt = mysqli_prepare($konektor, 'UPDATE user SET password = ? WHERE id = ?');
                if (!$updateStmt) {
                    die('Gagal menyiapkan pembaruan password: ' . mysqli_error($konektor));
                }

                $userId = (int) $authenticatedUser['id'];
                mysqli_stmt_bind_param($updateStmt, 'si', $passwordHash, $userId);
                if (!mysqli_stmt_execute($updateStmt)) {
                    die('Gagal memperbarui keamanan password: ' . mysqli_stmt_error($updateStmt));
                }
                mysqli_stmt_close($updateStmt);
            }

            mysqli_close($konektor);

            if ($authenticatedUser !== null) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $authenticatedUser['id'];
                $_SESSION['user_name'] = $authenticatedUser['nama'];
                header('Location: index.php');
                exit;
            }

            $pesan = 'Nama atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Datacoding</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="grid min-h-screen place-items-center bg-slate-100 px-4 py-10 text-slate-800">
    <main class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl shadow-slate-900/10">
        <div class="mb-7 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-600 text-xl font-bold text-white">D</span>
            <h1 class="mt-4 text-2xl font-bold tracking-tight text-slate-900">Masuk ke Datacoding</h1>
            <p class="mt-2 text-sm text-slate-500">Masuk menggunakan nama dan password Anda.</p>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <div>
                <label for="nama" class="mb-1.5 block text-sm font-medium text-slate-700">Nama</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                    class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                >
            </div>
            <button type="submit"
                    class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                Masuk
            </button>
            <a href="../index.php"
               class="block rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-100">
                Kembali ke Beranda
            </a>
        </form>
    </main>
</body>
</html>
