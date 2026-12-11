<?php
require_once __DIR__ . '/konektor.php';

$books = [];
$databaseError = false;

if ($konektor) {
    $result = mysqli_query(
        $konektor,
        'SELECT judul, jenis, penulis, penerbit, cover FROM books ORDER BY id DESC LIMIT 8'
    );
    if ($result) {
        while ($book = mysqli_fetch_assoc($result)) {
            $books[] = $book;
        }
        mysqli_free_result($result);
    } else {
        $databaseError = true;
    }

    mysqli_close($konektor);
} else {
    $databaseError = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Jelajahi koleksi buku dan pengumuman Datacoding.">
    <title>Beranda | Datacoding</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-50 text-slate-800 antialiased">
    <header class="sticky top-0 z-20 border-b border-stone-200 bg-stone-50/95 backdrop-blur">
        <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-4 sm:px-8"
             aria-label="Navigasi utama">
            <a href="#beranda" class="flex items-center gap-3" aria-label="Datacoding, beranda">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-700 text-lg font-bold text-white">D</span>
                <span class="text-lg font-bold tracking-tight text-slate-900">Datacoding</span>
            </a>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm font-medium">
                <a href="#beranda" class="text-slate-600 hover:text-indigo-700">Beranda</a>
                <a href="#koleksi" class="text-slate-600 hover:text-indigo-700">Koleksi Buku</a>
                <a href="#pengumuman" class="text-slate-600 hover:text-indigo-700">Pengumuman</a>
                <a href="user_data/login.php"
                   class="rounded-lg bg-indigo-700 px-4 py-2.5 text-white hover:bg-indigo-800 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                    Masuk
                </a>
            </div>
        </nav>
    </header>

    <main>
        <section id="beranda" class="relative overflow-hidden bg-indigo-950">
            <div class="absolute -right-24 -top-32 h-96 w-96 rounded-full bg-indigo-700/40 blur-3xl" aria-hidden="true"></div>
            <div class="relative mx-auto grid max-w-7xl gap-12 px-5 py-20 sm:px-8 sm:py-28 lg:grid-cols-[1.2fr_0.8fr] lg:items-center">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-indigo-300">Ruang untuk membaca</p>
                    <h1 class="mt-5 max-w-3xl text-4xl font-bold leading-tight tracking-tight text-white sm:text-6xl">
                        Temukan bacaan yang membuka wawasan.
                    </h1>
                    <p class="mt-6 max-w-2xl text-lg leading-8 text-indigo-100/80">
                        Jelajahi koleksi buku Datacoding dan ikuti informasi terbaru dari perpustakaan.
                    </p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <a href="#koleksi"
                           class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-indigo-950 hover:bg-indigo-50">
                            Jelajahi koleksi
                        </a>
                        <a href="#pengumuman"
                           class="rounded-lg border border-white/30 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10">
                            Lihat pengumuman
                        </a>
                    </div>
                </div>
                <div class="hidden justify-center lg:flex" aria-hidden="true">
                    <div class="relative flex h-72 w-72 items-center justify-center rounded-full border border-white/15 bg-white/5">
                        <div class="absolute h-56 w-40 -rotate-12 rounded-lg bg-amber-200 shadow-2xl">
                            <div class="m-4 flex h-[calc(100%-2rem)] items-end border-l-4 border-amber-700/30 p-4">
                                <span class="text-lg font-bold leading-tight text-amber-950">Buka<br>halaman<br>baru.</span>
                            </div>
                        </div>
                        <div class="absolute ml-28 mt-8 h-48 w-32 rotate-12 rounded-lg bg-indigo-300 shadow-xl">
                            <div class="m-3 flex h-[calc(100%-1.5rem)] items-end border-l-4 border-indigo-700/30 p-3">
                                <span class="text-sm font-bold text-indigo-950">Temukan<br>cerita.</span>
                            </div>
                        </div>
                        <span class="absolute bottom-5 left-5 rounded-full bg-white px-4 py-2 text-xs font-semibold text-indigo-950">
                            Baca. Belajar. Bertumbuh.
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section id="koleksi" class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-[0.16em] text-indigo-700">Pilihan bacaan</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Koleksi Buku</h2>
                    <p class="mt-2 text-slate-600">Lihat buku yang tersedia di perpustakaan.</p>
                </div>
                <a href="folder_buku/buku.php"
                   class="text-sm font-semibold text-indigo-700 hover:text-indigo-900">
                    Kelola koleksi <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <?php if ($databaseError): ?>
                <div class="mt-8 rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800" role="status">
                    Koleksi buku belum dapat dimuat. Silakan coba kembali nanti.
                </div>
            <?php elseif ($books === []): ?>
                <div class="mt-8 rounded-xl border border-dashed border-stone-300 bg-white px-5 py-12 text-center">
                    <p class="font-semibold text-slate-800">Belum ada buku dalam koleksi.</p>
                    <p class="mt-2 text-sm text-slate-500">Koleksi buku akan ditampilkan di sini.</p>
                </div>
            <?php else: ?>
                <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <?php foreach ($books as $index => $book): ?>
                        <article class="group overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                            <?php if (!empty($book['cover'])): ?>
                                <img
                                    src="folder_buku/<?= htmlspecialchars($book['cover'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="Cover <?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy"
                                    class="h-52 w-full bg-slate-100 object-cover"
                                >
                            <?php else: ?>
                                <div class="flex h-52 items-center justify-center <?= $index % 2 === 0 ? 'bg-indigo-100' : 'bg-amber-100'; ?>">
                                    <svg class="h-14 w-14 text-slate-400/80" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                         stroke-width="1.4" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M5 4.75A1.75 1.75 0 0 1 6.75 3H20v17H6.75A1.75 1.75 0 0 1 5 18.25v-13.5ZM5 17h15M8 7h8M8 10h8"/>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <div class="p-5">
                                <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                                    <?= htmlspecialchars($book['jenis'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <h3 class="mt-3 line-clamp-2 text-lg font-semibold text-slate-900">
                                    <?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8'); ?>
                                </h3>
                                <dl class="mt-3 space-y-1 text-sm text-slate-500">
                                    <div><dt class="inline font-medium text-slate-600">Penulis: </dt><dd class="inline"><?= htmlspecialchars($book['penulis'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
                                    <div><dt class="inline font-medium text-slate-600">Penerbit: </dt><dd class="inline"><?= htmlspecialchars($book['penerbit'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
                                </dl>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section id="pengumuman" class="border-y border-stone-200 bg-white">
            <div class="mx-auto max-w-7xl px-5 py-16 sm:px-8 sm:py-20">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-indigo-700">Informasi</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Pengumuman</h2>
                <div class="mt-7 rounded-xl border border-stone-200 bg-stone-50 p-6 sm:p-8">
                    <p class="font-semibold text-slate-800">Belum ada pengumuman terbaru.</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">
                        Informasi dari perpustakaan akan ditampilkan di bagian ini.
                    </p>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-indigo-950 px-5 py-8 text-center text-sm text-indigo-100/70">
        &copy; <?= date('Y'); ?> Datacoding. Hak cipta dilindungi.
    </footer>
</body>
</html>
