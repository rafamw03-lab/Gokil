<?php
require_once __DIR__ . '/auth.php';
require_login();

// Memuat koneksi database dan menahan keluaran konektor agar tidak mengganggu halaman.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

// Menolak proses jika koneksi database tidak tersedia.
if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Menyiapkan nilai awal form serta pesan validasi.
$pesan = '';
$jenisPesan = '';
$nama = '';
$username = '';
$kode = '';
$email = '';

// Membaca dan memvalidasi data ketika form dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $kode = trim($_POST['kode'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Memastikan semua kolom wajib terisi dan email memiliki format yang benar.
    if ($nama === '' || $username === '' || $kode === '' || $email === '' || $password === '') {
        $pesan = 'Nama, username, kode, email, dan password wajib diisi.';
        $jenisPesan = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = 'Format email tidak valid.';
        $jenisPesan = 'error';
    } else {
        // Membuat hash password agar password asli tidak disimpan di database.
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Menyiapkan perintah INSERT dengan parameter untuk menyimpan pengguna baru.
        $stmt = mysqli_prepare(
            $konektor,
            'INSERT INTO user (nama, username, kode, email, password, `update`) VALUES (?, ?, ?, ?, ?, NOW())'
        );

        if (!$stmt) {
            die("Gagal menyiapkan penyimpanan data: " . mysqli_error($konektor));
        }

        // Mengikat nilai form ke query dan menjalankan penyimpanan.
        mysqli_stmt_bind_param($stmt, 'sssss', $nama, $username, $kode, $email, $passwordHash);

        if (!mysqli_stmt_execute($stmt)) {
            die("Gagal menyimpan data: " . mysqli_stmt_error($stmt));
        }

        // Menutup query dan menyiapkan pesan sukses serta form kosong.
        mysqli_stmt_close($stmt);
        $pesan = 'Data pengguna berhasil ditambahkan.';
        $jenisPesan = 'success';
        $nama = '';
        $username = '';
        $kode = '';
        $email = '';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Menyiapkan halaman responsif dan memuat kelas Tailwind CSS dari CDN. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pengguna</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 p-3 font-sans text-slate-800 sm:p-5">
    <!-- Kartu form tambah pengguna yang dirancang agar nyaman di popup. -->
    <main class="mx-auto w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-xl shadow-slate-900/10">
        <!-- Bagian judul dan ikon untuk memperkenalkan form. -->
        <div class="bg-gradient-to-r from-indigo-700 to-violet-600 px-6 py-5 text-white sm:px-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-indigo-100">Manajemen akun</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight">Tambah Pengguna</h1>
                    <p class="mt-1 text-sm text-indigo-100">Lengkapi informasi untuk membuat akun baru.</p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15">
                    <svg
                        class="h-6 w-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M14 3.13a4 4 0 0 1 0 7.75M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"
                        />
                    </svg>
                </span>
            </div>
        </div>

        <!-- Isi form dan pesan validasi atau sukses. -->
        <div class="p-5 sm:p-7">
            <?php if ($pesan !== ''): ?>
                <div
                    class="mb-5 flex gap-3 rounded-xl border px-4 py-3 text-sm <?= $jenisPesan === 'success'
                        ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                        : 'border-rose-200 bg-rose-50 text-rose-800'; ?>"
                    role="status"
                >
                    <span class="font-semibold">
                        <?= $jenisPesan === 'success' ? 'Berhasil:' : 'Periksa kembali:'; ?>
                    </span>
                    <span><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <!-- Form POST mengirim data baru untuk divalidasi dan disimpan. -->
            <form method="post" action="" class="space-y-4">
                <div>
                    <label
                        for="nama"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Nama lengkap</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        required
                        autocomplete="name"
                        placeholder="Contoh: Budi Santoso"
                        value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="username"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            required
                            autocomplete="username"
                            placeholder="username"
                            value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                            class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                        >
                    </div>
                    <div>
                        <label
                            for="kode"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >Kode pengguna</label>
                        <input
                            type="text"
                            id="kode"
                            name="kode"
                            required
                            placeholder="Masukkan kode"
                            value="<?= htmlspecialchars($kode, ENT_QUOTES, 'UTF-8'); ?>"
                            class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                        >
                    </div>
                </div>

                <div>
                    <label
                        for="email"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Alamat email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        autocomplete="email"
                        placeholder="nama@email.com"
                        value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>

                <div>
                    <label
                        for="password"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Password</label>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            autocomplete="new-password"
                            placeholder="Buat password"
                            class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-16 text-sm text-slate-900 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                        >
                        <button
                            type="button"
                            id="togglePassword"
                            class="absolute inset-y-0 right-0 px-3 text-xs font-semibold text-indigo-600 hover:text-indigo-800"
                        >
                            Tampilkan
                        </button>
                    </div>
                    <p class="mt-1.5 text-xs text-slate-500">Password disimpan dalam bentuk hash, bukan teks asli.</p>
                </div>

                <!-- Tombol batal kembali ke daftar dan tombol submit menyimpan data. -->
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                    <a
                        href="data_user.php"
                        class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Kembali
                    </a>
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200"
                    >
                        Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
        <!-- Catatan singkat untuk membantu pengguna memeriksa data sebelum menyimpan. -->
        <div class="border-t border-slate-100 bg-slate-50 px-6 py-3 text-center text-xs text-slate-500">
            Pastikan informasi pengguna sudah benar sebelum disimpan.
        </div>
    </main>

    <script>
        // Mengubah tampilan password antara teks biasa dan karakter tersembunyi.
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('togglePassword');

        togglePassword.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            togglePassword.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
        });
    </script>
</body>
</html>

<?php if ($pesan === 'Data pengguna berhasil ditambahkan.'): ?>
<script>
    // Memuat ulang halaman daftar setelah penyimpanan berhasil.
    if (window.parent !== window) {
        window.parent.location.reload();
    } else if (window.opener && !window.opener.closed) {
        window.opener.location.reload();
    }
</script>
<?php endif; ?>

<?php
// Menutup koneksi database setelah seluruh proses selesai.
mysqli_close($konektor);
?>
