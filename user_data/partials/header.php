<?php
require_once __DIR__ . '/../auth.php';
require_login();

// Mengamankan judul sebelum digunakan pada elemen HTML.
$title = htmlspecialchars($pageTitle ?? 'Dashboard', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <!-- Metadata halaman dan pustaka Tailwind untuk tampilan dashboard. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title; ?> | Datacoding</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
<div class="min-h-screen">
    <!-- Header atas menampilkan judul halaman dan tombol menu di layar kecil. -->
    <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:pl-72 lg:pr-8">
            <div class="flex items-center gap-3">
                <!-- Tombol ini membuka sidebar pada perangkat kecil. -->
                <button id="menuToggle" type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden"
                        aria-label="Buka menu" aria-expanded="false" aria-controls="dashboardSidebar">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Datacoding</p>
                    <h1 class="text-lg font-semibold text-slate-900"><?= $title; ?></h1>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="hidden text-sm font-medium text-slate-600 sm:inline">
                    <?= htmlspecialchars($_SESSION['user_name'] ?? 'Pengguna', ENT_QUOTES, 'UTF-8'); ?>
                </span>
                <form method="post" action="<?= htmlspecialchars(($dashboardBasePath ?? '') . 'logout.php', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit"
                            class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </header>
