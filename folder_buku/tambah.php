<?php
require_once __DIR__ . '/../user_data/auth.php';
require_login();
require_once __DIR__ . '/cover_helper.php';

// Memuat koneksi database tanpa mencetak pesan konektor ke halaman.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

// Menghentikan proses jika koneksi database gagal.
if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Menyediakan nilai awal formulir dan pesan validasi.
$judul = '';
$jenis = '';
$penulis = '';
$penerbit = '';
$pesan = '';

// Membaca dan memproses data ketika formulir tambah dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul'] ?? '');
    $jenis = trim($_POST['jenis'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');

    // Memastikan data utama buku sudah diisi.
    if ($judul === '' || $jenis === '' || $penulis === '' || $penerbit === '') {
        $pesan = 'Judul, jenis, penulis, dan penerbit wajib diisi.';
    } else {
        try {
            $cover = save_book_cover(is_array($_FILES['cover'] ?? null) ? $_FILES['cover'] : []);
        } catch (RuntimeException $exception) {
            $pesan = $exception->getMessage();
        }

        if ($pesan === '') {
            $stmt = mysqli_prepare(
                $konektor,
                'INSERT INTO books (judul, jenis, penulis, penerbit, cover) VALUES (?, ?, ?, ?, ?)'
            );
            if (!$stmt) {
                delete_book_cover($cover);
                die('Gagal menyiapkan penyimpanan buku: ' . mysqli_error($konektor));
            }

            mysqli_stmt_bind_param($stmt, 'sssss', $judul, $jenis, $penulis, $penerbit, $cover);
            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                delete_book_cover($cover);
                die('Gagal menambahkan buku: ' . $error);
            }
            mysqli_stmt_close($stmt);
            mysqli_close($konektor);
            header('Location: buku.php?status=ditambah');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Metadata halaman dan pustaka Tailwind untuk gaya form. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Buku</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 px-4 py-8 text-slate-800">
    <!-- Kartu formulir tambah buku. -->
    <main class="mx-auto max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <!-- Judul dan penjelasan singkat halaman. -->
        <div class="bg-gradient-to-r from-indigo-700 to-violet-600 px-6 py-5 text-white">
            <p class="text-xs font-semibold uppercase tracking-widest text-indigo-100">Koleksi</p>
            <h1 class="mt-1 text-2xl font-bold">Tambah Buku</h1>
            <p class="mt-1 text-sm text-indigo-100">Lengkapi informasi dan cover buku.</p>
        </div>
        <!-- Input informasi buku dan tombol batal/simpan. -->
        <div class="p-6">
            <?php if ($pesan !== ''): ?>
                <p class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>
            <form method="post" action="tambah.php" enctype="multipart/form-data" class="space-y-5">
                <div>
                    <label
                        for="judul"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Judul buku</label>
                    <input
                        id="judul"
                        name="judul"
                        type="text"
                        maxlength="200"
                        required
                        autofocus
                        value="<?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>
                <div>
                    <label
                        for="jenis"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Jenis buku</label>
                    <input
                        id="jenis"
                        name="jenis"
                        type="text"
                        maxlength="100"
                        required
                        value="<?= htmlspecialchars($jenis, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Contoh: Novel, Pendidikan"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>
                <div>
                    <label
                        for="penulis"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Penulis</label>
                    <input
                        id="penulis"
                        name="penulis"
                        type="text"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($penulis, ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>
                <div>
                    <label
                        for="penerbit"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Penerbit</label>
                    <input
                        id="penerbit"
                        name="penerbit"
                        type="text"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($penerbit, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Nama penerbit"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>
                <div>
                    <label
                        for="cover"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Cover buku <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input
                        id="cover"
                        name="cover"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                    >
                    <p class="mt-1.5 text-xs text-slate-500">Format JPG, PNG, atau WebP. Maksimal 5 MB.</p>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
                    <a
                        href="buku.php"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >Batal</a>
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                    >Simpan Buku</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
<?php
// Menutup koneksi setelah halaman selesai diproses.
mysqli_close($konektor);
?>
