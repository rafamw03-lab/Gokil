CREATE DATABASE IF NOT EXISTS latihan1
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE latihan1;


CREATE TABLE IF NOT EXISTS `user` (
    `id` BIGINT NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `kode` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `update` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `books` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `judul` VARCHAR(200) NOT NULL,
    `jenis` VARCHAR(100) NOT NULL DEFAULT 'Umum',
    `penulis` VARCHAR(150) NOT NULL,
    `penerbit` VARCHAR(150) NOT NULL DEFAULT '',
    `cover` VARCHAR(255) NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARACTER SET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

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
