USE nina_fnb;

-- Jalankan file ini kalau kamu sudah pernah import database versi sebelumnya,
-- supaya tidak perlu menghapus data pesanan lama.
ALTER TABLE orders
  MODIFY payment_status ENUM('menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','dibatalkan') DEFAULT 'menunggu_pembayaran';

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS rejection_reason TEXT AFTER payment_status,
  ADD COLUMN IF NOT EXISTS rejection_paid_amount INT NULL AFTER rejection_reason,
  ADD COLUMN IF NOT EXISTS rejected_at DATETIME NULL AFTER rejection_paid_amount;
