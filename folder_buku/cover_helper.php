<?php

function save_book_cover(array $file): ?string
{
    $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload cover gagal. Silakan pilih ulang file cover.');
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('File cover tidak valid.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran cover maksimal 5 MB.');
    }

    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($fileInfo === false) {
        throw new RuntimeException('Validasi tipe file cover tidak tersedia di server.');
    }

    $mimeType = finfo_file($fileInfo, $temporaryPath);
    finfo_close($fileInfo);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageInfo = @getimagesize($temporaryPath);
    if (!is_string($mimeType) || !isset($extensions[$mimeType]) || $imageInfo === false) {
        throw new RuntimeException('Cover harus berupa gambar JPG, PNG, atau WebP.');
    }

    $directory = __DIR__ . '/uploads/covers';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder penyimpanan cover tidak dapat dibuat.');
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($temporaryPath, $directory . '/' . $fileName)) {
        throw new RuntimeException('Cover tidak dapat disimpan ke server.');
    }

    return 'uploads/covers/' . $fileName;
}

function delete_book_cover(?string $coverPath): void
{
    if (!is_string($coverPath)
        || preg_match('~\Auploads/covers/[a-f0-9]{32}\.(?:jpg|png|webp)\z~', $coverPath) !== 1) {
        return;
    }

    $absolutePath = __DIR__ . '/' . $coverPath;
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Unable to remove book cover: ' . $coverPath);
    }
}
