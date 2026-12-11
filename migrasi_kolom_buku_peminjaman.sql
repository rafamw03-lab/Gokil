USE latihan1;

-- Menyiapkan tabel buku yang menjadi tujuan relasi peminjaman.
CREATE TABLE IF NOT EXISTS `books` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `judul` VARCHAR(200) NOT NULL,
    `penulis` VARCHAR(150) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Mengganti nama kolom buku lama jika masih memakai title dan author.
SET @ubah_kolom_buku = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = 'books'
          AND column_name = 'title'
    ),
    'ALTER TABLE `books`
        CHANGE COLUMN `title` `judul` VARCHAR(200) NOT NULL,
        CHANGE COLUMN `author` `penulis` VARCHAR(150) NOT NULL',
    'SELECT ''Kolom buku sudah menggunakan bahasa Indonesia'' AS hasil'
);
PREPARE pernyataan FROM @ubah_kolom_buku;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

-- Memindahkan tabel terdahulu beserta seluruh datanya ke nama baru.
SET @ubah_nama_tabel = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'loans'
    )
    AND NOT EXISTS (
        SELECT 1
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
    ),
    'RENAME TABLE `loans` TO `peminjaman`',
    'SELECT ''Tidak ada tabel lama yang perlu dipindahkan'' AS hasil'
);
PREPARE pernyataan FROM @ubah_nama_tabel;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

-- Membuat tabel peminjaman untuk instalasi baru.
CREATE TABLE IF NOT EXISTS `peminjaman` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT NOT NULL,
    `buku_id` BIGINT UNSIGNED NOT NULL,
    `dipinjam_pada` DATETIME NOT NULL,
    `dikembalikan_pada` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_peminjaman_user_id` (`user_id`),
    KEY `idx_peminjaman_buku_id` (`buku_id`),
    CONSTRAINT `fk_peminjaman_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT `fk_peminjaman_book`
        FOREIGN KEY (`buku_id`) REFERENCES `books` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB
  DEFAULT CHARACTER SET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

-- Melepas relasi lama sementara agar kolom dan tipe datanya bisa disesuaikan.
SET @hapus_fk_user_lama = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.table_constraints
        WHERE constraint_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND constraint_name = 'fk_loans_user'
          AND constraint_type = 'FOREIGN KEY'
    ),
    'ALTER TABLE `peminjaman` DROP FOREIGN KEY `fk_loans_user`',
    'SELECT 1'
);
PREPARE pernyataan FROM @hapus_fk_user_lama;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @hapus_fk_buku_lama = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.table_constraints
        WHERE constraint_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND constraint_name = 'fk_loans_book'
          AND constraint_type = 'FOREIGN KEY'
    ),
    'ALTER TABLE `peminjaman` DROP FOREIGN KEY `fk_loans_book`',
    'SELECT 1'
);
PREPARE pernyataan FROM @hapus_fk_buku_lama;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

-- Mengubah nama kolom dari skema lama jika masih menggunakan istilah Inggris.
SET @ubah_kolom_buku_id = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND column_name = 'book_id'
    ),
    'ALTER TABLE `peminjaman` CHANGE COLUMN `book_id` `buku_id` BIGINT UNSIGNED NOT NULL',
    'SELECT 1'
);
PREPARE pernyataan FROM @ubah_kolom_buku_id;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @ubah_kolom_tanggal_pinjam = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND column_name = 'borrowed_at'
    ),
    'ALTER TABLE `peminjaman` CHANGE COLUMN `borrowed_at` `dipinjam_pada` DATETIME NOT NULL',
    'SELECT 1'
);
PREPARE pernyataan FROM @ubah_kolom_tanggal_pinjam;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @ubah_kolom_tanggal_kembali = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND column_name = 'returned_at'
    ),
    'ALTER TABLE `peminjaman` CHANGE COLUMN `returned_at` `dikembalikan_pada` DATETIME NULL DEFAULT NULL',
    'SELECT 1'
);
PREPARE pernyataan FROM @ubah_kolom_tanggal_kembali;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

-- Menyamakan tipe kolom dan memastikan tanggal pengembalian boleh kosong.
ALTER TABLE `peminjaman`
    MODIFY COLUMN `user_id` BIGINT NOT NULL,
    MODIFY COLUMN `buku_id` BIGINT UNSIGNED NOT NULL,
    MODIFY COLUMN `dikembalikan_pada` DATETIME NULL DEFAULT NULL;

-- Mengganti nama indeks lama bila masih ada setelah tabel dipindahkan.
SET @ubah_indeks_user = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND index_name = 'idx_loans_user_id'
    ),
    'ALTER TABLE `peminjaman` RENAME INDEX `idx_loans_user_id` TO `idx_peminjaman_user_id`',
    'SELECT 1'
);
PREPARE pernyataan FROM @ubah_indeks_user;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @ubah_indeks_buku_lama = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND index_name = 'idx_loans_book_id'
    ),
    'ALTER TABLE `peminjaman` RENAME INDEX `idx_loans_book_id` TO `idx_peminjaman_buku_id`',
    'SELECT 1'
);
PREPARE pernyataan FROM @ubah_indeks_buku_lama;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @ubah_indeks_buku = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND index_name = 'idx_loans_buku_id'
    ),
    'ALTER TABLE `peminjaman` RENAME INDEX `idx_loans_buku_id` TO `idx_peminjaman_buku_id`',
    'SELECT 1'
);
PREPARE pernyataan FROM @ubah_indeks_buku;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

-- Membuat indeks jika skema lama belum memilikinya.
SET @buat_indeks_user = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND index_name = 'idx_peminjaman_user_id'
    ),
    'CREATE INDEX `idx_peminjaman_user_id` ON `peminjaman` (`user_id`)',
    'SELECT 1'
);
PREPARE pernyataan FROM @buat_indeks_user;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @buat_indeks_buku = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND index_name = 'idx_peminjaman_buku_id'
    ),
    'CREATE INDEX `idx_peminjaman_buku_id` ON `peminjaman` (`buku_id`)',
    'SELECT 1'
);
PREPARE pernyataan FROM @buat_indeks_buku;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

-- Menambahkan kembali relasi dengan nama yang sesuai.
SET @buat_fk_user = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.table_constraints
        WHERE constraint_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND constraint_name = 'fk_peminjaman_user'
          AND constraint_type = 'FOREIGN KEY'
    ),
    'ALTER TABLE `peminjaman`
        ADD CONSTRAINT `fk_peminjaman_user`
        FOREIGN KEY (`user_id`) REFERENCES `user` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT',
    'SELECT 1'
);
PREPARE pernyataan FROM @buat_fk_user;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;

SET @buat_fk_buku = IF(
    NOT EXISTS (
        SELECT 1
        FROM information_schema.table_constraints
        WHERE constraint_schema = DATABASE()
          AND table_name = 'peminjaman'
          AND constraint_name = 'fk_peminjaman_book'
          AND constraint_type = 'FOREIGN KEY'
    ),
    'ALTER TABLE `peminjaman`
        ADD CONSTRAINT `fk_peminjaman_book`
        FOREIGN KEY (`buku_id`) REFERENCES `books` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT',
    'SELECT 1'
);
PREPARE pernyataan FROM @buat_fk_buku;
EXECUTE pernyataan;
DEALLOCATE PREPARE pernyataan;
