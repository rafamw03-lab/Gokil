<?php
require_once __DIR__ . '/../user_data/auth.php';
require_login();
require_once __DIR__ . '/cover_helper.php';

// Penghapusan hanya dilakukan melalui formulir POST, bukan tautan GET.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: buku.php');
    exit;
}

// Memuat koneksi database dan menahan keluaran konektor.
ob_start();
require_once __DIR__ . '/../konektor.php';
$connectionOutput = trim(ob_get_clean());

if (!$konektor) {
    die('Koneksi database gagal: ' . htmlspecialchars($connectionOutput, ENT_QUOTES, 'UTF-8'));
}

// Mengambil dan memvalidasi ID buku dari formulir.
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    die('ID buku tidak valid.');
}

// Membaca lokasi cover agar file terkait dapat dibersihkan setelah buku terhapus.
$coverStmt = mysqli_prepare($konektor, 'SELECT cover FROM books WHERE id = ?');
if (!$coverStmt) {
    die('Gagal menyiapkan pencarian cover: ' . mysqli_error($konektor));
}
mysqli_stmt_bind_param($coverStmt, 'i', $id);
if (!mysqli_stmt_execute($coverStmt)) {
    die('Gagal mengambil cover buku: ' . mysqli_stmt_error($coverStmt));
}
$coverResult = mysqli_stmt_get_result($coverStmt);
$bookToDelete = mysqli_fetch_assoc($coverResult);
mysqli_stmt_close($coverStmt);

// Menyiapkan penghapusan dengan query berparameter.
$stmt = mysqli_prepare($konektor, 'DELETE FROM books WHERE id = ?');
if (!$stmt) {
    die('Gagal menyiapkan penghapusan buku: ' . mysqli_error($konektor));
}

mysqli_stmt_bind_param($stmt, 'i', $id);

// Menangani buku yang masih terhubung ke transaksi peminjaman.
if (!mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_errno($stmt) === 1451) {
        mysqli_stmt_close($stmt);
        mysqli_close($konektor);
        header('Location: buku.php?status=terkait');
        exit;
    }
    die('Gagal menghapus buku: ' . mysqli_stmt_error($stmt));
}

// Menutup query/koneksi dan kembali ke daftar dengan pesan hasil.
$deleted = mysqli_stmt_affected_rows($stmt) > 0;
mysqli_stmt_close($stmt);
if ($deleted && $bookToDelete) {
    delete_book_cover($bookToDelete['cover']);
}
mysqli_close($konektor);
header('Location: buku.php?status=' . ($deleted ? 'dihapus' : 'tidak_ditemukan'));
exit;
