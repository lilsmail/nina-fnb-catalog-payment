<?php
$site_name = 'Nina FNB Catering';

// Kosongkan saat lokal. Jika sudah online, isi contoh: https://domainkamu.com/
$base_url = '';


// Data pembayaran transfer bank
$bank_name = 'BCA';
$bank_account = '1234567890';
$bank_owner = 'Nina FNB';

// Biaya layanan checkout web. Ubah jika diperlukan.
$service_fee = 0;

/*
  QRIS dinamis sesuai total belanja:
  1. Buka aplikasi merchant QRIS Nina FNB.
  2. Salin kode payload QRIS statis merchant, lalu tempel ke variabel di bawah.
  3. Website akan otomatis memasukkan nominal order ke payload QRIS saat checkout.

  Catatan:
  - Jika payload masih kosong, halaman payment tetap menampilkan total dan instruksi,
    tetapi QR yang muncul hanya mode simulasi dan belum bisa dipakai transaksi asli.
  - Untuk transaksi QRIS benar-benar otomatis/real-time, integrasikan payment gateway resmi.
*/
$qris_static_payload = '';
?>
