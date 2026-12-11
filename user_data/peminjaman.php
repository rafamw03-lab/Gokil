<?php
require_once __DIR__ . '/auth.php';
require_login();

// Memuat koneksi database tanpa mencetak pesan konektor ke halaman.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

// Memastikan database tersedia sebelum membaca atau mengubah peminjaman.
if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Pesan hasil aksi yang akan ditampilkan setelah halaman dimuat kembali.
$statusMessages = [
    'created' => 'Peminjaman berhasil dicatat.',
    'updated' => 'Data peminjaman berhasil diperbarui.',
    'deleted' => 'Data peminjaman berhasil dihapus.',
];
// Menetapkan pesan, ID edit, dan nilai awal form.
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$pesan = $statusMessages[$status] ?? '';
$jenisPesan = 'success';
$editingId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
$editingId = $editingId && $editingId > 0 ? $editingId : null;
$form = [
    'user_id' => '',
    'book_id' => '',
    'borrowed_at' => date('Y-m-d\TH:i'),
    'returned_at' => '',
];

// Menangani permintaan POST untuk menambah, mengubah, atau menghapus transaksi.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['aksi'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    // Menghapus catatan transaksi berdasarkan ID.
    if ($action === 'delete') {
        if ($id === false || $id === null || $id < 1) {
            $pesan = 'ID peminjaman tidak valid.';
            $jenisPesan = 'error';
        } else {
            $stmt = mysqli_prepare($konektor, 'DELETE FROM peminjaman WHERE id = ?');
            if (!$stmt) {
                die('Gagal menyiapkan penghapusan peminjaman: ' . mysqli_error($konektor));
            }
            mysqli_stmt_bind_param($stmt, 'i', $id);
            if (!mysqli_stmt_execute($stmt)) {
                die('Gagal menghapus peminjaman: ' . mysqli_stmt_error($stmt));
            }
            $deleted = mysqli_stmt_affected_rows($stmt) > 0;
            mysqli_stmt_close($stmt);
            header('Location: peminjaman.php?status=' . ($deleted ? 'deleted' : 'missing'));
            exit;
        }
    // Membaca nilai form untuk pembuatan atau perubahan transaksi.
    } elseif ($action === 'create' || $action === 'update') {
        $form['user_id'] = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $form['book_id'] = filter_var($_POST['book_id'] ?? null, FILTER_VALIDATE_INT);
        $form['borrowed_at'] = trim($_POST['borrowed_at'] ?? '');
        $form['returned_at'] = trim($_POST['returned_at'] ?? '');

        // Mengubah teks tanggal menjadi objek agar format dan urutannya dapat diperiksa.
        $borrowedDate = DateTime::createFromFormat('Y-m-d\TH:i', $form['borrowed_at']);
        $borrowedErrors = DateTime::getLastErrors();
        $returnedDate = $form['returned_at'] === ''
            ? null
            : DateTime::createFromFormat('Y-m-d\TH:i', $form['returned_at']);
        $returnedErrors = $form['returned_at'] === '' ? false : DateTime::getLastErrors();

        // Memvalidasi pilihan dan tanggal; tanggal pengembalian boleh dikosongkan.
        if (!$form['user_id'] || $form['user_id'] < 1 || !$form['book_id'] || $form['book_id'] < 1) {
            $pesan = 'Pilih pengguna dan buku yang valid.';
            $jenisPesan = 'error';
        } elseif (
            !$borrowedDate ||
            ($borrowedErrors && ($borrowedErrors['warning_count'] || $borrowedErrors['error_count']))
        ) {
            $pesan = 'Tanggal peminjaman tidak valid.';
            $jenisPesan = 'error';
        } elseif (
            $form['returned_at'] !== '' &&
            (!$returnedDate || ($returnedErrors && ($returnedErrors['warning_count'] || $returnedErrors['error_count'])))
        ) {
            $pesan = 'Tanggal pengembalian tidak valid.';
            $jenisPesan = 'error';
        } elseif ($returnedDate && $returnedDate < $borrowedDate) {
            $pesan = 'Tanggal pengembalian tidak boleh lebih awal dari tanggal peminjaman.';
            $jenisPesan = 'error';
        } elseif ($action === 'update' && ($id === false || $id === null || $id < 1)) {
            $pesan = 'ID peminjaman tidak valid.';
            $jenisPesan = 'error';
        } else {
            // Menyiapkan format tanggal database dan query tambah atau edit.
            $borrowedAt = $borrowedDate->format('Y-m-d H:i:s');
            $returnedAt = $returnedDate ? $returnedDate->format('Y-m-d H:i:s') : null;
            $sql = $action === 'create'
                ? 'INSERT INTO peminjaman (user_id, buku_id, dipinjam_pada, dikembalikan_pada) VALUES (?, ?, ?, ?)'
                : 'UPDATE peminjaman SET user_id = ?, buku_id = ?, dipinjam_pada = ?, dikembalikan_pada = ? WHERE id = ?';
            $stmt = mysqli_prepare($konektor, $sql);
            if (!$stmt) {
                die('Gagal menyiapkan penyimpanan peminjaman: ' . mysqli_error($konektor));
            }

            if ($action === 'create') {
                mysqli_stmt_bind_param($stmt, 'iiss', $form['user_id'], $form['book_id'], $borrowedAt, $returnedAt);
            } else {
                mysqli_stmt_bind_param($stmt, 'iissi', $form['user_id'], $form['book_id'], $borrowedAt, $returnedAt, $id);
            }

            // Menjalankan query, lalu kembali ke daftar saat berhasil.
            if (!mysqli_stmt_execute($stmt)) {
                $pesan = 'Gagal menyimpan peminjaman: ' . mysqli_stmt_error($stmt);
                $jenisPesan = 'error';
                $editingId = $action === 'update' ? $id : null;
            } else {
                mysqli_stmt_close($stmt);
                header('Location: peminjaman.php?status=' . ($action === 'create' ? 'created' : 'updated'));
                exit;
            }
            mysqli_stmt_close($stmt);
        }

        if ($jenisPesan === 'error' && $action === 'update' && $id > 0) {
            $editingId = $id;
        }
    }
}

// Menampilkan pesan jika transaksi yang diminta tidak ditemukan.
if ($status === 'missing') {
    $pesan = 'Data peminjaman tidak ditemukan.';
}

// Mengambil nilai transaksi yang dipilih untuk mengisi form edit.
if ($editingId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = mysqli_prepare(
        $konektor,
        'SELECT user_id, buku_id AS book_id,
                dipinjam_pada AS borrowed_at, dikembalikan_pada AS returned_at
         FROM peminjaman WHERE id = ?'
    );
    if (!$stmt) {
        die('Gagal menyiapkan data peminjaman: ' . mysqli_error($konektor));
    }
    mysqli_stmt_bind_param($stmt, 'i', $editingId);
    if (!mysqli_stmt_execute($stmt)) {
        die('Gagal mengambil data peminjaman: ' . mysqli_stmt_error($stmt));
    }
    $hasilPeminjaman = mysqli_stmt_get_result($stmt);
    $dataPeminjaman = mysqli_fetch_assoc($hasilPeminjaman);
    mysqli_stmt_close($stmt);

    if (!$dataPeminjaman) {
        $pesan = 'Data peminjaman tidak ditemukan.';
        $jenisPesan = 'error';
        $editingId = null;
    } else {
        $form['user_id'] = (int) $dataPeminjaman['user_id'];
        $form['book_id'] = (int) $dataPeminjaman['book_id'];
        $form['borrowed_at'] = date('Y-m-d\TH:i', strtotime($dataPeminjaman['borrowed_at']));
        $form['returned_at'] = $dataPeminjaman['returned_at']
            ? date('Y-m-d\TH:i', strtotime($dataPeminjaman['returned_at']))
            : '';
    }
}

// Mengambil daftar pengguna dan buku untuk pilihan form.
$users = mysqli_query($konektor, 'SELECT id, nama, username FROM user ORDER BY nama ASC');
if (!$users) {
    die('Gagal mengambil daftar pengguna: ' . mysqli_error($konektor));
}
$books = mysqli_query($konektor, 'SELECT id, judul AS title, penulis AS author FROM books ORDER BY judul ASC');
if (!$books) {
    die('Gagal mengambil daftar buku: ' . mysqli_error($konektor));
}
// Menggabungkan data pengguna dan buku untuk menampilkan riwayat peminjaman.
$peminjaman = mysqli_query(
    $konektor,
    'SELECT l.id, l.dipinjam_pada AS borrowed_at, l.dikembalikan_pada AS returned_at,
            u.nama, u.username, b.judul AS title, b.penulis AS author
     FROM peminjaman l
     INNER JOIN `user` u ON u.id = l.user_id
     INNER JOIN books b ON b.id = l.buku_id
     ORDER BY l.id DESC'
);
if (!$peminjaman) {
    die('Gagal mengambil daftar peminjaman: ' . mysqli_error($konektor));
}
// Menetapkan judul halaman dan menu aktif sebelum memuat bagian dashboard.
$totalPeminjaman = mysqli_num_rows($peminjaman);

$pageTitle = 'Data Peminjaman';
$activeMenu = 'peminjaman';
require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/menu.php';
?>

<!-- Konten utama berisi formulir transaksi dan daftar riwayat. -->
<main class="min-h-[calc(100vh-9rem)] px-4 py-8 sm:px-6 lg:ml-64 lg:px-8">
    <section class="mx-auto max-w-7xl">
        <!-- Judul halaman dan petunjuk pengelolaan peminjaman. -->
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-amber-600">Sirkulasi</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Data Peminjaman</h2>
            <p class="mt-2 text-slate-600">Catat pengguna, buku yang dipinjam, dan tanggal pengembalian.</p>
        </div>

        <!-- Menampilkan hasil simpan atau pesan validasi. -->
        <?php if ($pesan !== ''): ?>
            <div class="mb-5 rounded-lg border px-4 py-3 text-sm <?= $jenisPesan === 'error'
                ? 'border-rose-200 bg-rose-50 text-rose-800'
                : 'border-emerald-200 bg-emerald-50 text-emerald-800'; ?>" role="status">
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- Memberi tahu jika belum tersedia pengguna atau buku untuk dipilih. -->
        <?php if (mysqli_num_rows($users) === 0 || mysqli_num_rows($books) === 0): ?>
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Tambahkan setidaknya satu pengguna dan satu buku sebelum membuat peminjaman.
                <a href="data_user.php" class="ml-1 font-semibold underline">Kelola pengguna</a>
                <span class="mx-1">·</span>
                <a href="../folder_buku/buku.php" class="font-semibold underline">Kelola buku</a>
            </div>
        <?php endif; ?>

        <!-- Form untuk memilih peminjam, buku, dan tanggal pinjam/kembali. -->
        <div class="mb-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h3 class="font-semibold text-slate-900">
                <?= $editingId ? 'Edit Peminjaman' : 'Catat Peminjaman'; ?>
            </h3>
            <p class="mt-1 text-sm text-slate-500">Tanggal dikembalikan opsional. Kosongkan jika buku belum dikembalikan.</p>
            <!-- Form POST memakai nilai awal berbeda untuk tambah dan edit. -->
            <form
                method="post"
                action="peminjaman.php<?= $editingId ? '?edit=' . (int) $editingId : ''; ?>"
                class="mt-5 grid gap-4 sm:grid-cols-2"
            >
                <input type="hidden" name="aksi" value="<?= $editingId ? 'update' : 'create'; ?>">
                <?php if ($editingId): ?>
                    <input type="hidden" name="id" value="<?= (int) $editingId; ?>">
                <?php endif; ?>
                <div>
                    <label
                        for="user_id"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Peminjam</label>
                    <select
                        id="user_id"
                        name="user_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                        <option value="">Pilih pengguna</option>
                        <?php while ($user = mysqli_fetch_assoc($users)): ?>
                            <option
                                value="<?= (int) $user['id']; ?>"
                                <?= (int) $form['user_id'] === (int) $user['id'] ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($user['nama'] . ' (@' . $user['username'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label
                        for="book_id"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Buku</label>
                    <select
                        id="book_id"
                        name="book_id"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                        <option value="">Pilih buku</option>
                        <?php while ($book = mysqli_fetch_assoc($books)): ?>
                            <option
                                value="<?= (int) $book['id']; ?>"
                                <?= (int) $form['book_id'] === (int) $book['id'] ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($book['title'] . ' — ' . $book['author'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label
                        for="borrowed_at"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Tanggal dipinjam</label>
                    <input
                        id="borrowed_at"
                        name="borrowed_at"
                        type="datetime-local"
                        required
                        value="<?= htmlspecialchars($form['borrowed_at'], ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                </div>
                <!-- Tanggal kembali opsional; kosong berarti buku masih dipinjam. -->
                <div>
                    <label
                        for="returned_at"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >Tanggal dikembalikan</label>
                    <input
                        id="returned_at"
                        name="returned_at"
                        type="datetime-local"
                        value="<?= htmlspecialchars($form['returned_at'], ENT_QUOTES, 'UTF-8'); ?>"
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                    >
                    <p class="mt-1.5 text-xs text-slate-500">Boleh dikosongkan selama buku belum dikembalikan.</p>
                </div>
                <div class="flex gap-2 sm:col-span-2 sm:justify-end">
                    <?php if ($editingId): ?>
                        <a
                            href="peminjaman.php"
                            class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                        >Batal</a>
                    <?php endif; ?>
                    <button
                        type="submit"
                        class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        <?= $editingId ? 'Simpan Perubahan' : 'Catat Peminjaman'; ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Riwayat menampilkan siapa meminjam buku, tanggal, status, dan aksi. -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Riwayat peminjaman</h3>
                <p class="mt-1 text-sm text-slate-500"><?= number_format($totalPeminjaman); ?> transaksi tercatat</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Peminjam</th>
                            <th class="px-5 py-3 font-semibold">Buku</th>
                            <th class="px-5 py-3 font-semibold">Dipinjam</th>
                            <th class="px-5 py-3 font-semibold">Dikembalikan</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <!-- Setiap baris menampilkan satu transaksi peminjaman. -->
                    <tbody class="divide-y divide-slate-100">
                        <?php if ($totalPeminjaman > 0): ?>
                            <?php while ($itemPeminjaman = mysqli_fetch_assoc($peminjaman)): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="font-medium text-slate-900">
                                            <?= htmlspecialchars($itemPeminjaman['nama'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            @<?= htmlspecialchars($itemPeminjaman['username'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="font-medium text-slate-900">
                                            <?= htmlspecialchars($itemPeminjaman['title'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            <?= htmlspecialchars($itemPeminjaman['author'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($itemPeminjaman['borrowed_at'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        <?= $itemPeminjaman['returned_at']
                                            ? htmlspecialchars($itemPeminjaman['returned_at'], ENT_QUOTES, 'UTF-8')
                                            : '—'; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium <?= $itemPeminjaman['returned_at']
                                            ? 'bg-emerald-50 text-emerald-700'
                                            : 'bg-amber-50 text-amber-700'; ?>">
                                            <?= $itemPeminjaman['returned_at'] ? 'Dikembalikan' : 'Dipinjam'; ?>
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <a
                                            href="peminjaman.php?edit=<?= (int) $itemPeminjaman['id']; ?>"
                                            class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50"
                                        >Edit</a>
                                        <form
                                            method="post"
                                            action="peminjaman.php"
                                            class="ml-1 inline"
                                            onsubmit="return confirm('Yakin ingin menghapus catatan peminjaman ini?');"
                                        >
                                            <input type="hidden" name="aksi" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $itemPeminjaman['id']; ?>">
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
                                <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                    Belum ada catatan peminjaman.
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
// Memuat footer dan membersihkan semua hasil query serta koneksi.
require __DIR__ . '/partials/footer.php';
mysqli_free_result($users);
mysqli_free_result($books);
mysqli_free_result($peminjaman);
mysqli_close($konektor);
?>
