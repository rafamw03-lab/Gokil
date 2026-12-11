<?php
require_once __DIR__ . '/auth.php';
require_login();

// Menahan keluaran konektor agar pesan koneksi tidak tercetak di atas halaman.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

// Memeriksa koneksi sebelum menjalankan query.
if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Menyiapkan pesan dan kata kunci pencarian.
$pesan = '';
$jenisPesan = 'success';
$search = trim($_GET['q'] ?? '');

// Memproses penghapusan ketika formulir hapus dikirim.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    // Memastikan ID yang diterima adalah bilangan bulat positif.
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($id === false || $id === null || $id < 1) {
        $pesan = 'ID pengguna tidak valid.';
        $jenisPesan = 'error';
    } else {
        // Menghapus pengguna dengan query terparameter.
        $stmt = mysqli_prepare($konektor, 'DELETE FROM user WHERE id = ?');
        if (!$stmt) {
            die('Gagal menyiapkan penghapusan data: ' . mysqli_error($konektor));
        }

        // Menjalankan penghapusan dan menangani pengguna yang masih terkait peminjaman.
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (!mysqli_stmt_execute($stmt)) {
            if (mysqli_stmt_errno($stmt) === 1451) {
                $pesan = 'Pengguna tidak dapat dihapus karena masih memiliki catatan peminjaman.';
            } else {
                die('Gagal menghapus data: ' . mysqli_stmt_error($stmt));
            }
            $jenisPesan = 'error';
        }

        // Menetapkan pesan sesuai hasil hapus.
        if ($pesan === '') {
            $pesan = mysqli_stmt_affected_rows($stmt) > 0
                ? 'Data pengguna berhasil dihapus.'
                : 'Data pengguna tidak ditemukan.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Mengambil data pengguna berdasarkan kata kunci pencarian.
if ($search !== '') {
    $stmt = mysqli_prepare(
        $konektor,
        'SELECT id, nama, username, kode, email, password, `update`
         FROM user
         WHERE nama LIKE ? OR username LIKE ? OR kode LIKE ? OR email LIKE ?
         ORDER BY id DESC'
    );
    if (!$stmt) {
        die('Gagal menyiapkan pencarian data: ' . mysqli_error($konektor));
    }

    // Menambahkan wildcard agar kata kunci cocok di bagian mana pun.
    $searchPattern = '%' . $search . '%';
    mysqli_stmt_bind_param($stmt, 'ssss', $searchPattern, $searchPattern, $searchPattern, $searchPattern);
    if (!mysqli_stmt_execute($stmt)) {
        die('Gagal mencari data: ' . mysqli_stmt_error($stmt));
    }
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);
// Jika tidak ada kata kunci, ambil seluruh data terbaru.
} else {
    $result = mysqli_query(
        $konektor,
        'SELECT id, nama, username, kode, email, password, `update` FROM user ORDER BY id DESC'
    );
}

// Menghentikan proses dengan pesan jika query daftar gagal.
if (!$result) {
    die('Gagal mengambil data pengguna: ' . mysqli_error($konektor));
}

// Menyiapkan judul dan menu aktif untuk layout dashboard.
$jumlahPengguna = mysqli_num_rows($result);
$pageTitle = 'Data Pengguna';
$activeMenu = 'users';

require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/menu.php';
?>

<!-- Bagian utama daftar pengguna dengan layout dashboard. -->
<main class="min-h-[calc(100vh-9rem)] px-4 py-8 sm:px-6 lg:ml-64 lg:px-8">
    <section class="mx-auto max-w-7xl">
        <!-- Judul halaman dan tombol membuka formulir tambah pengguna. -->
        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Manajemen</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Data Pengguna</h2>
                <p class="mt-2 text-slate-600">Kelola informasi akun pengguna.</p>
            </div>
            <a
                href="tambah_user.php"
                target="tambahPengguna"
                onclick="if (!window.open(this.href, this.target, 'width=520,height=650')) return true; return false;"
                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
            >
                <span class="mr-2 text-lg leading-none" aria-hidden="true">+</span>
                Tambah Pengguna
            </a>
        </div>

        <!-- Menampilkan hasil hapus atau pesan kesalahan. -->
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

        <!-- Ringkasan jumlah hasil dan catatan keamanan password. -->
        <div class="mb-6 grid gap-4 sm:grid-cols-2">
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">
                    <?= $search !== '' ? 'Hasil ditemukan' : 'Total pengguna'; ?>
                </p>
                <p class="mt-2 text-3xl font-bold text-slate-900">
                    <?= number_format($jumlahPengguna); ?>
                </p>
                <?php if ($search !== ''): ?>
                    <p class="mt-1 truncate text-sm text-slate-500">
                        Pencarian: “<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>”
                    </p>
                <?php endif; ?>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">Informasi keamanan</p>
                <p class="mt-2 text-sm leading-6 text-slate-700">
                    Password tidak ditampilkan. Kolom password hanya menunjukkan status tersimpan.
                </p>
            </article>
        </div>

        <!-- Daftar pengguna beserta formulir pencarian. -->
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div
                class="flex flex-col gap-4 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <div>
                    <h3 class="font-semibold text-slate-900">Daftar pengguna</h3>
                    <p class="mt-1 text-sm text-slate-500">Informasi akun yang tersimpan di sistem.</p>
                </div>
                <!-- Form GET menjalankan pencarian tanpa mengubah data. -->
                <form
                    method="get"
                    action="data_user.php"
                    class="flex w-full gap-2 sm:w-auto"
                >
                    <label class="sr-only" for="searchUser">Cari pengguna</label>
                    <input
                        id="searchUser"
                        type="search"
                        name="q"
                        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Cari nama, username, kode, email"
                        class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 sm:w-72"
                    >
                    <button
                        type="submit"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cari
                    </button>
                    <?php if ($search !== ''): ?>
                        <a
                            href="data_user.php"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-slate-500 hover:bg-slate-100"
                        >
                            Reset
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="overflow-x-auto">
                <!-- Tabel responsif menampilkan data dan aksi tiap pengguna. -->
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Pengguna</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Kode</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Email</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Password</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Terdaftar</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <!-- Menampilkan baris data satu per satu atau pesan daftar kosong. -->
                        <?php if ($jumlahPengguna > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="hover:bg-slate-50/80">
                                    <!-- Password tidak ditampilkan; hanya status keberadaannya. -->
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <div class="font-medium text-slate-900">
                                            <?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="mt-1 text-xs text-slate-500">
                                            @<?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8'); ?>
                                            <span class="ml-1 text-slate-400">#<?= (int) $row['id']; ?></span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">
                                        <?= htmlspecialchars($row['kode'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        <?php if (!empty($row['password'])): ?>
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">
                                                Tersimpan
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">
                                                Belum diisi
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($row['update'] ?? '-', ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                    <!-- Aksi edit membuka halaman di popup; hapus memakai POST dan konfirmasi. -->
                                    <td class="whitespace-nowrap px-5 py-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                class="edit-button rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                                                data-edit-url="edit_user.php?id=<?= (int) $row['id']; ?>"
                                            >
                                                Edit
                                            </button>
                                            <form
                                                method="post"
                                                action="data_user.php<?= $search !== '' ? '?q=' . rawurlencode($search) : ''; ?>"
                                                onsubmit="return confirm('Yakin ingin menghapus pengguna ini?');"
                                            >
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                                                <button type="submit"
                                                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-sm font-medium text-rose-700 hover:bg-rose-50">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <p class="font-medium text-slate-700">
                                        <?= $search !== '' ? 'Pengguna tidak ditemukan.' : 'Belum ada data pengguna.'; ?>
                                    </p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        <?= $search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan pengguna untuk mulai mengisi daftar.'; ?>
                                    </p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-5 py-3 text-sm text-slate-500">
                Menampilkan <?= number_format($jumlahPengguna); ?> pengguna
            </div>
        </section>
    </section>
</main>

<!-- Dialog untuk memuat form edit tanpa meninggalkan daftar. -->
<dialog id="editDialog" class="w-[min(560px,calc(100%-2rem))] rounded-2xl border-0 p-3 shadow-2xl backdrop:bg-slate-950/50">
    <div class="mb-2 flex justify-end">
        <button type="button" id="closeEditDialog"
                class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
            Tutup
        </button>
    </div>
    <iframe
        id="editFrame"
        title="Form edit pengguna"
        class="h-[min(680px,75vh)] w-full rounded-lg border-0"
    ></iframe>
</dialog>

<script>
    // Mengambil elemen dialog dan iframe yang akan memuat halaman edit.
    const editDialog = document.getElementById('editDialog');
    const editFrame = document.getElementById('editFrame');

    // Membuka dialog saat tombol Edit pada salah satu baris ditekan.
    document.querySelectorAll('.edit-button').forEach((button) => {
        button.addEventListener('click', () => {
            editFrame.src = button.dataset.editUrl;
            editDialog.showModal();
        });
    });

    // Menutup dialog dan mengosongkan iframe agar halaman edit tidak tertinggal.
    document.getElementById('closeEditDialog').addEventListener('click', () => {
        editDialog.close();
        editFrame.src = 'about:blank';
    });
</script>

<?php
// Memuat footer, lalu membersihkan hasil query dan koneksi.
require __DIR__ . '/partials/footer.php';
mysqli_free_result($result);
mysqli_close($konektor);
?>