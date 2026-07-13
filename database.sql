CREATE DATABASE IF NOT EXISTS nina_fnb;
USE nina_fnb;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS invoice_logs;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS wedding_options;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS gallery;
DROP TABLE IF EXISTS admin_users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price INT NOT NULL,
  min_order INT DEFAULT 1,
  image VARCHAR(255),
  is_wedding TINYINT(1) DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE wedding_options (
  id INT AUTO_INCREMENT PRIMARY KEY,
  package_id INT NOT NULL,
  option_group VARCHAR(100) NOT NULL,
  option_name VARCHAR(150) NOT NULL,
  group_order INT DEFAULT 0,
  sort_order INT DEFAULT 0,
  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

CREATE TABLE gallery (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  image VARCHAR(255) NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120),
  event_date DATE,
  event_time TIME,
  address TEXT NOT NULL,
  notes TEXT,
  subtotal INT NOT NULL,
  service_fee INT DEFAULT 0,
  total INT NOT NULL,
  payment_method ENUM('transfer_bank','qris','cod') DEFAULT 'transfer_bank',
  payment_status ENUM('menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','dibatalkan') DEFAULT 'menunggu_pembayaran',
  rejection_reason TEXT,
  rejection_paid_amount INT NULL,
  rejected_at DATETIME NULL,
  order_status ENUM('pending','diproses','dikirim','selesai','dibatalkan') DEFAULT 'pending',
  payment_proof VARCHAR(255),
  invoice_sent_at DATETIME NULL,
  invoice_whatsapp_status VARCHAR(30) DEFAULT 'belum_dikirim',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  package_id INT,
  package_name VARCHAR(150) NOT NULL,
  category_name VARCHAR(100) NOT NULL,
  price INT NOT NULL,
  qty INT NOT NULL,
  selected_options TEXT,
  subtotal INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE SET NULL
);

CREATE TABLE invoice_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  phone VARCHAR(30) NOT NULL,
  message TEXT NOT NULL,
  status VARCHAR(30) NOT NULL,
  gateway_response TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Login admin default
-- Username: admin
-- Password: admin123
INSERT INTO admin_users (username, password_hash, name) VALUES
('admin', '$2y$12$gpzZyew2GGqEqeNSY9OgwuzpX7AMASQ/SYyCJzte0xYVKJ4.qZ4Ru', 'Administrator Nina FNB');

INSERT INTO categories (name, slug, description) VALUES
('Paket Wedding', 'wedding', 'Paket katering lengkap untuk acara pernikahan, lamaran, dan resepsi.'),
('Nasi Box', 'nasi-box', 'Nasi box praktis untuk kantor, acara keluarga, seminar, dan pengajian.'),
('Paket Murah', 'paket-murah', 'Pilihan paket hemat dengan rasa tetap maksimal.');

INSERT INTO packages (category_id, name, description, price, min_order, image, is_wedding) VALUES
(1, 'Wedding Silver', 'Paket wedding hemat untuk 200-300 tamu. Sudah termasuk menu utama, lauk, sayur, dessert, dan minuman.', 45000, 200, 'https://images.unsplash.com/photo-1519225421980-715cb0215aed?auto=format&fit=crop&w=800&q=80', 1),
(1, 'Wedding Gold', 'Paket wedding lengkap untuk resepsi menengah dengan pilihan menu lebih variatif.', 65000, 300, 'https://images.unsplash.com/photo-1464366400600-7168b8af9bc3?auto=format&fit=crop&w=800&q=80', 1),
(1, 'Wedding Platinum', 'Paket premium untuk acara besar, cocok untuk konsep prasmanan elegan.', 85000, 400, 'https://images.unsplash.com/photo-1523438885200-e635ba2c371e?auto=format&fit=crop&w=800&q=80', 1),
(2, 'Nasi Box Ayam Goreng', 'Nasi, ayam goreng, sambal, lalapan, kerupuk, dan air mineral.', 25000, 20, 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=800&q=80', 0),
(2, 'Nasi Box Ayam Bakar', 'Nasi, ayam bakar bumbu spesial, sayur, sambal, buah, dan air mineral.', 30000, 20, 'https://images.unsplash.com/photo-1562967916-eb82221dfb92?auto=format&fit=crop&w=800&q=80', 0),
(2, 'Nasi Box Premium', 'Nasi, ayam, telur, sayur, sambal, buah, dessert kecil, dan air mineral.', 38000, 20, 'https://images.unsplash.com/photo-1630409351217-bc4fa6422075?auto=format&fit=crop&w=800&q=80', 0),
(3, 'Paket Hemat Harian', 'Menu sederhana untuk kebutuhan harian kantor atau acara kecil.', 18000, 30, 'https://images.unsplash.com/photo-1543353071-10c8ba85a904?auto=format&fit=crop&w=800&q=80', 0),
(3, 'Paket Snack Box Murah', 'Isi 3 snack pilihan dan air mineral.', 15000, 30, 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=800&q=80', 0),
(3, 'Paket Prasmanan Ekonomis', 'Menu prasmanan ekonomis untuk acara keluarga dan komunitas.', 35000, 50, 'https://images.unsplash.com/photo-1555244162-803834f70033?auto=format&fit=crop&w=800&q=80', 0);

INSERT INTO wedding_options (package_id, option_group, option_name, group_order, sort_order) VALUES
(1,'Nasi','Nasi Putih',10,10),(1,'Nasi','Nasi Uduk',10,20),(1,'Menu Utama','Ayam Goreng Lengkuas',20,10),(1,'Menu Utama','Ayam Bakar Madu',20,20),(1,'Sayur','Capcay',30,10),(1,'Sayur','Sop Sayur',30,20),(1,'Dessert','Puding Coklat',40,10),(1,'Minuman','Es Teh Manis',50,10),
(2,'Nasi','Nasi Putih',10,10),(2,'Nasi','Nasi Kebuli',10,20),(2,'Menu Utama','Ayam Bakar Madu',20,10),(2,'Menu Utama','Daging Sapi Lada Hitam',20,20),(2,'Sayur','Capcay Seafood',30,10),(2,'Sayur','Sop Kimlo',30,20),(2,'Dessert','Puding Buah',40,10),(2,'Minuman','Es Jeruk',50,10),
(3,'Nasi','Nasi Putih',10,10),(3,'Nasi','Nasi Kebuli',10,20),(3,'Nasi','Nasi Briyani',10,30),(3,'Menu Utama','Daging Sapi Lada Hitam',20,10),(3,'Menu Utama','Ikan Dori Saus Lemon',20,20),(3,'Menu Utama','Ayam Panggang Rosemary',20,30),(3,'Sayur','Capcay Seafood',30,10),(3,'Sayur','Sop Kimlo',30,20),(3,'Dessert','Puding Buah Premium',40,10),(3,'Dessert','Mini Cake',40,20),(3,'Minuman','Es Jeruk',50,10),(3,'Minuman','Infused Water',50,20);

INSERT INTO gallery (title, description, image) VALUES
('Prasmanan Wedding', 'Setup prasmanan rapi untuk resepsi, lamaran, dan acara keluarga besar.', 'https://images.unsplash.com/photo-1555244162-803834f70033?auto=format&fit=crop&w=900&q=80'),
('Nasi Box Premium', 'Nasi box praktis dengan kemasan bersih dan menu lengkap.', 'https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?auto=format&fit=crop&w=900&q=80'),
('Snack Box Acara', 'Pilihan snack box untuk rapat, pengajian, seminar, dan acara kantor.', 'https://images.unsplash.com/photo-1488477181946-6428a0291777?auto=format&fit=crop&w=900&q=80'),
('Paket Hemat', 'Paket ekonomis untuk kebutuhan harian dan acara sederhana.', 'https://images.unsplash.com/photo-1543353071-10c8ba85a904?auto=format&fit=crop&w=900&q=80');
