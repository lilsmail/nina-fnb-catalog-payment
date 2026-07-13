NINA FNB CATALOG + PAYMENT + ADMIN DASHBOARD + INVOICE WHATSAPP
================================================================

CARA INSTALL DI XAMPP
1. Extract folder ini ke:
   C:/xampp/htdocs/

2. Jalankan XAMPP:
   - Apache: Start
   - MySQL: Start

3. Buka phpMyAdmin:
   http://localhost/phpmyadmin

4. Import file:
   database.sql

5. Buka website:
   http://localhost/nina-fnb-catalog-payment

6. Buka dashboard admin:
   http://localhost/nina-fnb-catalog-payment/admin

LOGIN ADMIN DEFAULT
Username: admin
Password: admin123

FITUR WEBSITE
- Home
- Menu Paket dengan tab kategori:
  Paket Wedding, Nasi Box, Paket Murah
- Detail paket wedding dengan pilihan isi menu
- Keranjang belanja
- Checkout payment on web
- Transfer bank, QRIS dinamis sesuai total, dan COD/manual
- Upload bukti pembayaran
- Invoice web
- About Us
- Gallery dari database

FITUR ADMIN
- Dashboard ringkasan pesanan
- Kelola status pembayaran dan status order
- Lihat bukti pembayaran
- Lihat invoice
- Kirim invoice ke WhatsApp via gateway
- Kirim manual ke WhatsApp jika gateway belum aktif
- Kelola paket menu
- Upload gambar paket
- Kelola pilihan menu wedding
- Kelola gallery
- Setting invoice WhatsApp

PENTING UNTUK INVOICE WHATSAPP OTOMATIS
Website sudah membuat dan menyiapkan invoice otomatis setelah checkout.
Agar invoice benar-benar terkirim otomatis ke WhatsApp customer tanpa klik manual,
kamu harus mengisi API/gateway WhatsApp di dashboard:

Admin > Invoice WhatsApp

Jika belum punya API/gateway, sistem tetap menyediakan tombol:
Kirim Manual via WhatsApp

PENTING UNTUK QRIS DINAMIS
Buka file:
config/app.php

Isi variabel:
$qris_static_payload = '';

dengan payload QRIS merchant Nina FNB.
Jika masih kosong, QRIS hanya mode simulasi.

FOLDER UPLOAD
- uploads/payments/ untuk bukti pembayaran
- uploads/packages/ untuk gambar paket
- uploads/gallery/ untuk gambar gallery

Jika upload gagal, pastikan folder uploads bisa ditulis.

UPDATE DASHBOARD ADMIN FRIENDLY v2
----------------------------------
Tambahan versi ini:
- Sidebar admin lebih modern dengan indikator menu aktif.
- Topbar ringkasan order baru dan pembayaran yang perlu diverifikasi.
- Dashboard utama dengan kartu statistik, aksi cepat, dan daftar tugas prioritas.
- Halaman Pesanan lebih mudah dipakai: search kode/nama/nomor WA, filter status pembayaran, filter status order.
- Badge status berwarna agar admin cepat membedakan pending, verifikasi, lunas, selesai, dan batal.
- Detail pesanan lebih rapi: data customer, update status, item pesanan, pembayaran, log invoice, dan preview pesan WA.
- Halaman Paket Menu dilengkapi preview gambar saat upload.
- Halaman Gallery tampil dalam bentuk kartu, bukan tabel panjang.
- Dashboard lebih responsive untuk HP/tablet.

Login admin tetap:
URL      : http://localhost/nina-fnb-catalog-payment/admin
Username : admin
Password : admin123

UPDATE FITUR PEMBAYARAN DITOLAK + CEK STATUS
---------------------------------------------
Fitur baru yang ditambahkan:
1. Admin bisa menolak pembayaran dari halaman detail pesanan.
2. Admin bisa mengisi alasan penolakan, misalnya nominal tidak sesuai atau bukti tidak jelas.
3. Customer bisa melihat status pembayaran/order di halaman:
   http://localhost/nina-fnb-catalog-payment/status.php
4. Jika pembayaran ditolak, customer akan melihat alasan penolakan dan bisa upload ulang bukti pembayaran.
5. Setelah customer upload ulang bukti, status kembali menjadi Menunggu Verifikasi.

Jika kamu sudah pernah import database versi lama dan tidak ingin hapus data:
- Buka phpMyAdmin
- Pilih database nina_fnb
- Import file update_payment_rejected_status.sql

Jika ingin mulai dari nol:
- Import ulang database.sql

UPDATE FITUR: PEMBAYARAN DITOLAK + KIRIM BUKTI KE CUSTOMER
------------------------------------------------------------
Versi ini menambahkan fitur saat admin menolak pembayaran:
1. Admin dapat mengisi alasan penolakan.
2. Admin dapat mengisi nominal yang terlihat/masuk pada bukti pembayaran.
3. Sistem menghitung kekurangan pembayaran otomatis dari total invoice.
4. Pesan WhatsApp penolakan menyertakan:
   - kode order,
   - total tagihan,
   - nominal yang terlihat/masuk,
   - kekurangan pembayaran,
   - alasan penolakan,
   - link bukti pembayaran yang ditolak,
   - link upload ulang bukti pembayaran,
   - link cek status pesanan.
5. Customer dapat melihat bukti yang ditolak di halaman cek status dan payment page.

PENTING UNTUK LINK BUKTI PEMBAYARAN DI WHATSAPP:
Jika website masih di localhost, link bukti pembayaran akan berupa localhost dan hanya bisa dibuka di komputer lokal.
Jika website sudah online, isi variabel $base_url di config/app.php, contoh:
$base_url = 'https://domainkamu.com/';

UPDATE DATABASE:
Jika database sudah pernah diimport sebelumnya, jalankan file:
update_payment_rejected_status.sql
File ini menambahkan kolom rejection_paid_amount untuk menyimpan nominal pembayaran yang kurang/salah.


UPDATE TERBARU - BUKTI PEMBAYARAN DI WEBSITE PELANGGAN
=======================================================
- Pelanggan sekarang bisa melihat foto/file bukti pembayaran yang sudah mereka upload.
- Preview bukti muncul di halaman Cek Status Pesanan: status.php
- Preview bukti juga muncul di halaman Pembayaran: payment.php
- Jika admin menolak pembayaran, pelanggan dapat melihat bukti yang ditolak dan alasan penolakannya.
- Untuk file gambar JPG/PNG/WEBP/GIF, sistem menampilkan preview langsung.
- Untuk file PDF, sistem menampilkan kotak file dan tombol buka ukuran penuh.

UPDATE TERBARU - ATUR SUSUNAN MENU WEDDING
==========================================
- Admin sekarang bisa mengubah susunan menu pada setiap paket wedding.
- Buka Admin > Menu Wedding.
- Pilih paket wedding yang ingin diatur.
- Ubah angka Urutan Grup dan Urutan Menu, lalu klik Simpan Susunan.
- Angka lebih kecil tampil lebih atas.
  Contoh urutan grup:
  10 = Nasi
  20 = Menu Utama
  30 = Sayur
  40 = Dessert
  50 = Minuman
- Admin juga bisa mengubah nama grup dan nama pilihan menu langsung dari tabel.
- Tambah pilihan menu baru juga sudah dilengkapi kolom urutan.

UPDATE DATABASE:
Jika database sudah pernah diimport sebelumnya, jalankan file:
update_wedding_menu_order.sql
File ini menambahkan kolom group_order dan sort_order pada tabel wedding_options.
