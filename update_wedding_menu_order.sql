USE nina_fnb;

-- Jalankan file ini kalau project kamu sudah pernah di-import sebelumnya,
-- supaya admin bisa mengatur susunan menu pada paket wedding tanpa menghapus data lama.
ALTER TABLE wedding_options
  ADD COLUMN IF NOT EXISTS group_order INT DEFAULT 0 AFTER option_name,
  ADD COLUMN IF NOT EXISTS sort_order INT DEFAULT 0 AFTER group_order;

-- Isi urutan default untuk grup menu yang sudah ada.
UPDATE wedding_options SET group_order = 10 WHERE option_group = 'Nasi' AND group_order = 0;
UPDATE wedding_options SET group_order = 20 WHERE option_group = 'Menu Utama' AND group_order = 0;
UPDATE wedding_options SET group_order = 30 WHERE option_group = 'Sayur' AND group_order = 0;
UPDATE wedding_options SET group_order = 40 WHERE option_group = 'Dessert' AND group_order = 0;
UPDATE wedding_options SET group_order = 50 WHERE option_group = 'Minuman' AND group_order = 0;

-- Isi urutan menu awal berdasarkan id agar tampilan lama tetap rapi.
UPDATE wedding_options SET sort_order = id * 10 WHERE sort_order = 0;
