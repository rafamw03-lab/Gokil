<?php
require_once __DIR__ . '/auth.php';
require_login();

// Memuat koneksi database yang diperlukan untuk membaca dan memperbarui pengguna.
require_once __DIR__ . '/../konektor.php';

// Mengambil dan memvalidasi ID dari form atau alamat halaman.
$id = filter_var($_POST['id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    die('ID pengguna tidak valid.');
}

// Mencari data pengguna yang akan ditampilkan pada form edit.
$stmt = mysqli_prepare($konektor, 'SELECT nama, username, kode, email FROM user WHERE id = ?');
if (!$stmt) {
    die('Gagal menyiapkan pencarian data: ' . mysqli_error($konektor));
}

// Menjalankan query pencarian dan mengambil satu baris pengguna.
mysqli_stmt_bind_param($stmt, 'i', $id);
if (!mysqli_stmt_execute($stmt)) {
    die('Gagal mengambil data: ' . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    die('Data pengguna tidak ditemukan.');
}

// Mengisi nilai awal form dari data yang ditemukan.
$nama = $user['nama'];
$username = $user['username'];
$kode = $user['kode'] ?? '';
$email = $user['email'];
$pesan = '';

// Menyimpan perubahan jika form edit dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $kode = trim($_POST['kode'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Memvalidasi kolom wajib dan format alamat email.
    if ($nama === '' || $username === '' || $kode === '' || $email === '') {
        $pesan = 'Nama, username, kode, dan email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
    } else {
        // Jika password kosong, data akun diperbarui tanpa mengubah password lama.
        if ($password === '') {
            $stmt = mysqli_prepare(
                $konektor,
                'UPDATE user SET nama = ?, username = ?, kode = ?, email = ?, `update` = NOW() WHERE id = ?'
            );
            if (!$stmt) {
                die('Gagal menyiapkan perubahan data: ' . mysqli_error($konektor));
            }
            mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $username, $kode, $email, $id);
        } else {
            // Jika password diisi, hash password baru sebelum disimpan.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare(
                $konektor,
                'UPDATE user SET nama = ?, username = ?, kode = ?, email = ?, password = ?, `update` = NOW() WHERE id = ?'
            );
            if (!$stmt) {
                die('Gagal menyiapkan perubahan data: ' . mysqli_error($konektor));
            }
            mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $username, $kode, $email, $passwordHash, $id);
        }

        // Menjalankan perubahan dan memberi pesan setelah berhasil.
        if (!mysqli_stmt_execute($stmt)) {
            die('Gagal mengubah data: ' . mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
        $pesan = 'Data pengguna berhasil diperbarui.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Pengaturan halaman dan gaya sederhana untuk form edit popup. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pengguna</title>
    <style>
        /* Menempatkan kartu form di tengah jendela. */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f2f2f2;
        }
        /* Membuat kartu form rapi dan menyesuaikan ukuran layar. */
        main {
            box-sizing: border-box;
            width: min(460px, calc(100% - 32px));
            padding: 24px;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 8px 28px rgba(0, 0, 0, .18);
        }

        /* Membuat input memenuhi lebar kartu. */
        input {
            box-sizing: border-box;
            width: 100%;
            padding: 8px;
        }
    </style>
</head>
<body>
    <!-- Form menampilkan nilai pengguna saat ini dan menerima perubahan. -->
    <main>
        <h1>Edit Pengguna</h1>
        <?php if ($pesan !== ''): ?>
            <p><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <!-- ID disertakan tersembunyi agar server tahu baris yang diperbarui. -->
        <form method="post" action="edit_user.php">
            <input type="hidden" name="id" value="<?= (int) $id; ?>">
            <p>
                <label for="nama">Nama</label><br>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    required
                    value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                >
            </p>
            <p>
                <label for="username">Username</label><br>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                >
            </p>
            <p>
                <label for="kode">Kode</label><br>
                <input
                    type="text"
                    id="kode"
                    name="kode"
                    required
                    value="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8'); ?>"
                >
            </p>
            <p>
                <label for="email">Email</label><br>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                >
            </p>
            <p>
                <label for="password">Password baru (kosongkan jika tidak diubah)</label><br>
                <input
                    type="password"
                    id="password"
                    name="password"
                >
            </p>
            <button type="submit">Simpan Perubahan</button>
        </form>
        <p><a href="data_user.php">Kembali ke Data Pengguna</a></p>
    </main>
</body>
</html>

<?php if ($pesan === 'Data pengguna berhasil diperbarui.'): ?>
<script>
    // Memuat ulang daftar di halaman induk setelah data berhasil diperbarui.
    if (window.parent !== window) {
        window.parent.location.reload();
    } else if (window.opener && !window.opener.closed) {
        window.opener.location.reload();
    }
</script>
<?php endif; ?>

<?php
// Menutup koneksi database setelah selesai.
mysqli_close($konektor);
?>
