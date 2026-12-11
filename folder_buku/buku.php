<?php
require_once __DIR__ . '/../user_data/auth.php';
require_login();

// Memuat koneksi database sambil menahan pesan konektor agar tidak tercetak.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

// Memastikan koneksi tersedia sebelum membaca daftar buku.
if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Menyediakan pesan hasil aksi berdasarkan status pada alamat halaman.
$statusMessages = [
    'ditambah' => 'Buku berhasil ditambahkan.',
    'diubah' => 'Data buku berhasil diperbarui.',
    'dihapus' => 'Buku berhasil dihapus.',
    'terkait' => 'Buku tidak dapat dihapus karena masih tercatat dalam peminjaman.',
    'tidak_ditemukan' => 'Buku tidak ditemukan.',
];

$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$pesan = $statusMessages[$status] ?? '';
$jenisPesan = $status === 'terkait' || $status === 'tidak_ditemukan' ? 'error' : 'success';

// Mengambil seluruh buku dan menghitung jumlahnya untuk ringkasan.
$buku = mysqli_query(
    $konektor,
    'SELECT id, judul, jenis, penulis, penerbit, cover FROM books ORDER BY id DESC'
);
if (!$buku) {
    die('Gagal mengambil daftar buku: ' . mysqli_error($konektor));
}
$jumlahBuku = mysqli_num_rows($buku);
$pageTitle = 'Data Buku';
$activeMenu = 'books';
$dashboardBasePath = '../user_data/';
require __DIR__ . '/../user_data/partials/header.php';
require __DIR__ . '/../user_data/partials/menu.php';
?>
<!-- Konten utama halaman daftar buku dalam layout dashboard. -->
<main class="min-h-[calc(100vh-9rem)] px-4 py-8 sm:px-6 lg:ml-64 lg:px-8">
    <section class="mx-auto max-w-7xl">
        <!-- Judul, jumlah koleksi, dan pintasan aksi buku. -->
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-emerald-600">Koleksi</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Data Buku</h2>
                <p class="mt-2 text-slate-600">Terdapat <?= number_format($jumlahBuku); ?> buku dalam daftar.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <a
                    href="tambah.php"
                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-100"
                >
                    <span class="mr-2 text-lg leading-none" aria-hidden="true">+</span>Tambah Buku
                </a>
            </div>
        </div>

        <!-- Menampilkan hasil penyimpanan atau alasan penghapusan gagal. -->
        <?php if ($pesan !== ''): ?>
            <div
                class="mb-5 rounded-lg border px-4 py-3 text-sm <?= $jenisPesan === 'error'
                    ? 'border-rose-200 bg-rose-50 text-rose-800'
                    : 'border-emerald-200 bg-emerald-50 text-emerald-800'; ?>"
                role="status"
            >
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- Tabel koleksi buku beserta tombol edit dan hapus. -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Daftar buku</h3>
                <p class="mt-1 text-sm text-slate-500">Kelola metadata dan cover buku.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">ID</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Cover</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Judul</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Jenis</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Penulis</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Penerbit</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <!-- Baris setiap buku; jika daftar kosong, tampilkan petunjuk. -->
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($jumlahBuku > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($buku)): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                        #<?= (int) $row['id']; ?>
                                    </td>
                                    <td class="px-5 py-4">
                                        <?php if (!empty($row['cover'])): ?>
                                            <img
                                                src="<?= htmlspecialchars($row['cover'], ENT_QUOTES, 'UTF-8'); ?>"
                                                alt="Cover <?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                                                loading="lazy"
                                                class="h-16 w-12 rounded-md border border-slate-200 object-cover"
                                            >
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-5 py-4 font-medium text-slate-900">
                                        <?= htmlspecialchars($row['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($row['jenis'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($row['penulis'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($row['penerbit'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a
                                            href="edit.php?id=<?= (int) $row['id']; ?>"
                                            class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50"
                                        >Edit</a>
                                        <form
                                            method="post"
                                            action="delete.php"
                                            class="ml-1 inline"
                                            onsubmit="return confirm('Yakin ingin menghapus buku ini?');"
                                        >
                                            <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                                            <button
                                                type="submit"
                                                class="rounded-lg border border-rose-200 px-3 py-1.5 font-medium text-rose-700 hover:bg-rose-50"
                                            >Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <p class="font-medium text-slate-700">Belum ada data buku.</p>
                                    <p class="mt-1 text-sm text-slate-500">Klik “Tambah Buku” untuk memasukkan koleksi pertama.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</main>

<?php
// Memuat footer dashboard, lalu membersihkan hasil query dan koneksi.
require __DIR__ . '/../user_data/partials/footer.php';
mysqli_free_result($buku);
mysqli_close($konektor);
?>
