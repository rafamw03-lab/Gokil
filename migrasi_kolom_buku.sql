USE latihan1;

-- Jalankan satu kali untuk menambahkan metadata buku pada database yang sudah ada.
ALTER TABLE `books`
    ADD COLUMN `jenis` VARCHAR(100) NOT NULL DEFAULT 'Umum' AFTER `judul`,
    ADD COLUMN `penerbit` VARCHAR(150) NOT NULL DEFAULT '' AFTER `penulis`,
    ADD COLUMN `cover` VARCHAR(255) NULL DEFAULT NULL AFTER `penerbit`;
