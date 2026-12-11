<?php
require_once __DIR__ . '/../user_data/auth.php';
require_login();

// Memuat koneksi database tanpa mencetak pesan konektor ke halaman.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

// Memastikan koneksi database tersedia.
if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Memvalidasi ID buku yang dikirim melalui alamat halaman.
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    die('ID buku tidak valid.');
}

// Mengambil informasi buku yang akan diedit.
$stmt = mysqli_prepare($konektor, 'SELECT judul, jenis, penulis, penerbit, cover FROM books WHERE id = ?');
if (!$stmt) {
    die('Gagal menyiapkan pencarian buku: ' . mysqli_error($konektor));
}

// Menjalankan pencarian lalu mengambil satu baris buku.
mysqli_stmt_bind_param($stmt, 'i', $id);

if (!mysqli_stmt_execute($stmt)) {
    die('Gagal mengambil data buku: ' . mysqli_stmt_error($stmt));
}

$result = mysqli_stmt_get_result($stmt);
$buku = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$buku) {
    die('Data buku tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Metadata halaman dan Tailwind untuk tampilan formulir. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 px-4 py-8 text-slate-800">
    <!-- Kartu form yang menampilkan data buku untuk diperbarui. -->
    <main class="mx-auto max-w-xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="bg-gradient-to-r from-indigo-700 to-violet-600 px-6 py-5 text-white">
            <p class="text-xs font-semibold uppercase tracking-widest text-indigo-100">Koleksi</p>
            <h1 class="mt-1 text-2xl font-bold">Edit Buku</h1>
            <p class="mt-1 text-sm text-indigo-100">Perbarui informasi dan cover buku.</p>
        </div>
        <!-- Form mengirim ID dan nilai baru ke handler update.php. -->
        <div class="p-6">
            <form method="post" action="update.php" enctype="multipart/form-data" class="space-y-5">
                <input type="hidden" name="id" value="<?= (int) $id; ?>">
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
                        value="<?= htmlspecialchars($buku['judul'], ENT_QUOTES, 'UTF-8'); ?>"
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
                        value="<?= htmlspecialchars($buku['jenis'], ENT_QUOTES, 'UTF-8'); ?>"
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
                        value="<?= htmlspecialchars($buku['penulis'], ENT_QUOTES, 'UTF-8'); ?>"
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
                        value="<?= htmlspecialchars($buku['penerbit'], ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>
                <div>
                    <label
                        for="cover"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Ganti cover buku <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input
                        id="cover"
                        name="cover"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100"
                    >
                    <p class="mt-1.5 text-xs text-slate-500">Kosongkan jika cover tidak ingin diubah. Format JPG, PNG, atau WebP, maksimal 5 MB.</p>
                    <?php if (!empty($buku['cover'])): ?>
                        <img
                            src="<?= htmlspecialchars($buku['cover'], ENT_QUOTES, 'UTF-8'); ?>"
                            alt="Cover <?= htmlspecialchars($buku['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                            class="mt-3 h-40 rounded-lg border border-slate-200 object-cover"
                        >
                    <?php endif; ?>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
                    <a
                        href="buku.php"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >Batal</a>
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                    >Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
<?php
// Menutup koneksi database setelah data selesai ditampilkan.
mysqli_close($konektor);
?>
