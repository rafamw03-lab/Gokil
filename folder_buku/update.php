<?php
require_once __DIR__ . '/../user_data/auth.php';
require_login();
require_once __DIR__ . '/cover_helper.php';

// Handler ini hanya menerima pengiriman formulir dengan metode POST.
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

// Mengambil dan memvalidasi data buku dari formulir.
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$judul = trim($_POST['judul'] ?? '');
$jenis = trim($_POST['jenis'] ?? '');
$penulis = trim($_POST['penulis'] ?? '');
$penerbit = trim($_POST['penerbit'] ?? '');

if ($id === false || $id === null || $id < 1) {
    die('ID buku tidak valid.');
}

if ($judul === '' || $jenis === '' || $penulis === '' || $penerbit === '') {
    die('Judul, jenis, penulis, dan penerbit wajib diisi.');
}

// Memastikan buku ada dan menyimpan cover lama bila tidak ada cover baru.
$currentStmt = mysqli_prepare($konektor, 'SELECT cover FROM books WHERE id = ?');
if (!$currentStmt) {
    die('Gagal menyiapkan pencarian buku: ' . mysqli_error($konektor));
}
mysqli_stmt_bind_param($currentStmt, 'i', $id);
if (!mysqli_stmt_execute($currentStmt)) {
    die('Gagal mengambil data buku: ' . mysqli_stmt_error($currentStmt));
}
$currentResult = mysqli_stmt_get_result($currentStmt);
$currentBook = mysqli_fetch_assoc($currentResult);
mysqli_stmt_close($currentStmt);
if (!$currentBook) {
    die('Data buku tidak ditemukan.');
}

try {
    $newCover = save_book_cover(is_array($_FILES['cover'] ?? null) ? $_FILES['cover'] : []);
} catch (RuntimeException $exception) {
    http_response_code(422);
    die(htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
}
$cover = $newCover ?? $currentBook['cover'];

// Menyiapkan query update dengan parameter agar nilai aman diproses.
$stmt = mysqli_prepare(
    $konektor,
    'UPDATE books SET judul = ?, jenis = ?, penulis = ?, penerbit = ?, cover = ? WHERE id = ?'
);
if (!$stmt) {
    delete_book_cover($newCover);
    die('Gagal menyiapkan perubahan buku: ' . mysqli_error($konektor));
}

// Mengikat informasi buku dan cover ke query perubahan.
mysqli_stmt_bind_param($stmt, 'sssssi', $judul, $jenis, $penulis, $penerbit, $cover, $id);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    delete_book_cover($newCover);
    die('Gagal memperbarui buku: ' . $error);
}

// Menutup query dan koneksi sebelum kembali ke daftar buku.
mysqli_stmt_close($stmt);
if ($newCover !== null) {
    delete_book_cover($currentBook['cover']);
}
mysqli_close($konektor);

header('Location: buku.php?status=diubah');
exit;
