<?php
require_once __DIR__ . '/auth.php';
require_login();

// Menetapkan judul halaman dan menu yang sedang aktif untuk layout bersama.
$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

// Memuat bagian kepala halaman dan menu navigasi dashboard.
require __DIR__ . '/partials/header.php';
require __DIR__ . '/partials/menu.php';
?>

<!-- Konten utama dashboard berisi pintasan ke fitur perpustakaan. -->
<main class="min-h-[calc(100vh-9rem)] px-4 py-8 sm:px-6 lg:ml-64 lg:px-8">
    <section class="mx-auto max-w-7xl">
        <!-- Sapaan dan petunjuk singkat penggunaan dashboard. -->
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Ringkasan</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Selamat datang</h2>
            <p class="mt-2 text-slate-600">Pilih menu untuk mulai mengelola data.</p>
        </div>

        <!-- Kartu pintasan untuk membuka halaman pengguna, buku, dan peminjaman. -->
        <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            <!-- Pintasan untuk mengelola akun pengguna. -->
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m16 0v-2a4 4 0 0 0-3-3.87M14 3.13a4 4 0 0 1 0 7.75M14 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"/>
                    </svg>
                </div>
                <h3 class="mt-5 text-lg font-semibold text-slate-900">Data Pengguna</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Buka daftar pengguna untuk melihat, menambah, mengedit, atau menghapus data.
                </p>
                <a href="data_user.php"
                   class="mt-5 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Buka Data Pengguna
                    <span class="ml-2" aria-hidden="true">&rarr;</span>
                </a>
            </article>

            <!-- Pintasan untuk mengelola koleksi buku. -->
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M5 4.75A1.75 1.75 0 0 1 6.75 3H20v17H6.75A1.75 1.75 0 0 1 5 18.25v-13.5ZM5 17h15M8 7h8M8 10h8"/>
                    </svg>
                </div>
                <h3 class="mt-5 text-lg font-semibold text-slate-900">Data Buku</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Kelola koleksi buku dan informasi penulis.</p>
                <a href="../folder_buku/buku.php"
                   class="mt-5 inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                    Buka Data Buku <span class="ml-2" aria-hidden="true">&rarr;</span>
                </a>
            </article>

            <!-- Pintasan untuk mencatat dan mengelola peminjaman. -->
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 7h12m0 0-3-3m3 3-3 3M16 17H4m0 0 3 3m-3-3 3-3"/>
                    </svg>
                </div>
                <h3 class="mt-5 text-lg font-semibold text-slate-900">Data Peminjaman</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Catat peminjam, buku, dan tanggal pengembalian.</p>
                <a href="peminjaman.php"
                   class="mt-5 inline-flex items-center rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                    Buka Peminjaman <span class="ml-2" aria-hidden="true">&rarr;</span>
                </a>
            </article>
        </div>
    </section>
</main>


<!-- Memuat footer sebagai penutup layout dashboard. -->
<?php require __DIR__ . '/partials/footer.php'; ?>