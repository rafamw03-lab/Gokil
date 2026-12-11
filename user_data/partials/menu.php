<!-- Lapisan gelap yang menutup menu seluler saat diklik. -->
<div id="sidebarOverlay" class="fixed inset-0 z-30 hidden bg-slate-950/40 lg:hidden"></div>

<!-- Sidebar navigasi yang berisi tautan halaman aplikasi. -->
<aside id="dashboardSidebar"
       class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0">
    <!-- Nama aplikasi pada bagian atas sidebar. -->
    <div class="flex h-16 items-center border-b border-slate-100 px-6">
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-lg font-bold text-white">D</span>
        <span class="ml-3 text-lg font-bold tracking-tight text-slate-900">Datacoding</span>
    </div>

    <!-- Tautan halaman dan penanda menu yang sedang aktif. -->
    <nav class="flex-1 space-y-1 px-3 py-5" aria-label="Menu utama">
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Menu</p>
        <a href="<?= htmlspecialchars(($dashboardBasePath ?? '') . 'index.php', ENT_QUOTES, 'UTF-8'); ?>"
           class="<?= ($activeMenu ?? '') === 'dashboard'
               ? 'bg-indigo-50 text-indigo-700'
               : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?> flex items-center rounded-lg px-3 py-2.5 text-sm font-medium"
           <?= ($activeMenu ?? '') === 'dashboard' ? 'aria-current="page"' : ''; ?>>
            Dashboard
        </a>
        <a href="<?= htmlspecialchars(($dashboardBasePath ?? '') . 'data_user.php', ENT_QUOTES, 'UTF-8'); ?>"
           class="<?= ($activeMenu ?? '') === 'users'
               ? 'bg-indigo-50 text-indigo-700'
               : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?> flex items-center rounded-lg px-3 py-2.5 text-sm font-medium"
           <?= ($activeMenu ?? '') === 'users' ? 'aria-current="page"' : ''; ?>>
            Data Pengguna
        </a>
        <a href="<?= htmlspecialchars(($dashboardBasePath ?? '') . '../folder_buku/buku.php', ENT_QUOTES, 'UTF-8'); ?>"
           class="<?= ($activeMenu ?? '') === 'books'
               ? 'bg-indigo-50 text-indigo-700'
               : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?> flex items-center rounded-lg px-3 py-2.5 text-sm font-medium"
           <?= ($activeMenu ?? '') === 'books' ? 'aria-current="page"' : ''; ?>>
            Data Buku
        </a>
        <a href="<?= htmlspecialchars(($dashboardBasePath ?? '') . 'peminjaman.php', ENT_QUOTES, 'UTF-8'); ?>"
           class="<?= ($activeMenu ?? '') === 'peminjaman'
               ? 'bg-indigo-50 text-indigo-700'
               : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'; ?> flex items-center rounded-lg px-3 py-2.5 text-sm font-medium"
           <?= ($activeMenu ?? '') === 'peminjaman' ? 'aria-current="page"' : ''; ?>>
            Data Peminjaman
        </a>
    </nav>

    <!-- Informasi singkat di bagian bawah sidebar. -->
    <div class="border-t border-slate-100 px-6 py-4 text-xs text-slate-500">
        Panel Administrasi
    </div>
</aside>
