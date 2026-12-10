-- ============================================================
-- Penyesuaian additive untuk Portal Pemasok (SAS Web 2)
-- Database : sinar_mart (MariaDB 10.4)
-- Sifat    : idempoten, tidak menghapus data lama.
-- ============================================================

USE sinar_mart;

-- 1. Peran baru "pemasok" agar pemasok dapat login dan hanya melihat datanya.
ALTER TABLE pengguna
  MODIFY COLUMN peran ENUM('pemilik','kasir','admin_gudang','pemasok') NOT NULL;

-- 2. Hubungkan akun pengguna pemasok ke baris tabel pemasok.
SET @ada_kolom := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pengguna' AND COLUMN_NAME = 'pemasok_id'
);
SET @sql := IF(@ada_kolom = 0,
  'ALTER TABLE pengguna ADD COLUMN pemasok_id INT(11) NULL AFTER peran',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ada_fk := (
  SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'pengguna'
    AND CONSTRAINT_NAME = 'fk_pengguna_pemasok'
);
SET @sql := IF(@ada_fk = 0,
  'ALTER TABLE pengguna ADD CONSTRAINT fk_pengguna_pemasok FOREIGN KEY (pemasok_id) REFERENCES pemasok(id)',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3. Status pesanan tambahan untuk konfirmasi pengiriman oleh pemasok.
ALTER TABLE pesanan
  MODIFY COLUMN status ENUM('draft','dikirim','dikonfirmasi','diterima','dibatalkan')
  NOT NULL DEFAULT 'draft';

SET @ada_kolom := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pesanan' AND COLUMN_NAME = 'dikonfirmasi_pada'
);
SET @sql := IF(@ada_kolom = 0,
  'ALTER TABLE pesanan ADD COLUMN dikonfirmasi_pada DATETIME NULL AFTER status',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Pastikan ada satu pemasok contoh untuk portal.
INSERT INTO pemasok (nama, kontak)
SELECT 'CV Tirta Makmur', '0812-0000-0001'
WHERE NOT EXISTS (SELECT 1 FROM pemasok WHERE nama = 'CV Tirta Makmur');

SELECT 'Penyesuaian portal pemasok selesai.' AS status;
