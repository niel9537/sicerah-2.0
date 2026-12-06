-- Jalankan pada database aplikasi melalui phpMyAdmin jika terminal tidak tersedia.
-- Hanya menambahkan tabel editor; tidak mengganti tabel atau data aplikasi lama.
CREATE TABLE IF NOT EXISTS `renja_documents` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `opd_id` INT UNSIGNED NOT NULL,
    `year` SMALLINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
    `content` JSON NOT NULL,
    `provenance` JSON NOT NULL,
    `revision` INT UNSIGNED NOT NULL DEFAULT 1,
    `updated_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `renja_documents_opd_id_year_index` (`opd_id`, `year`),
    CONSTRAINT `renja_documents_opd_id_foreign` FOREIGN KEY (`opd_id`) REFERENCES `opd` (`id`),
    CONSTRAINT `renja_documents_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_06_000016_create_renja_documents', COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`
HAVING NOT EXISTS (
    SELECT 1 FROM `migrations` AS `existing`
    WHERE `existing`.`migration` = '2026_12_06_000016_create_renja_documents'
);
