# SPK TOPSIS

Aplikasi web sederhana untuk Sistem Pendukung Keputusan (SPK) menggunakan metode TOPSIS. Dibangun dengan PHP + Bootstrap, mendukung input manual maupun unggah CSV, dan menyimpan hasil ke database.

## Fitur
- Input data manual: kriteria, bobot, tipe (benefit/cost), alternatif, dan nilai.
- Unggah CSV dengan format yang memuat header kriteria, `#weights`, dan `#types`.
- Perhitungan TOPSIS: normalisasi, pembobotan, ideal best/worst, jarak D+ dan D-, skor, dan peringkat.
- Simpan hasil ke database dan lihat riwayat run.
- Unduh hasil perhitungan sebagai CSV.

## Struktur Proyek
```
config.php
index.php
input_manual.php
proses.php
hasil.php
download_contoh.php
assets/
  style.css
```

## Prasyarat
- PHP 7.4+ (direkomendasikan PHP 8+)
- Web server (XAMPP/Apache) pada Windows
- Database MySQL/MariaDB

## Konfigurasi
1. Buat database dan tabel sesuai kebutuhan aplikasi. Pastikan `config.php` menyiapkan koneksi `$pdo` ke database Anda.
2. Edit `config.php` untuk kredensial DB (host, dbname, user, password).

Contoh skema tabel minimal (SQL):
```sql
CREATE TABLE runs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE kriteria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  run_id INT,
  nama VARCHAR(255),
  bobot DOUBLE,
  tipe ENUM('benefit','cost'),
  FOREIGN KEY (run_id) REFERENCES runs(id) ON DELETE CASCADE
);

CREATE TABLE alternatif (
  id INT AUTO_INCREMENT PRIMARY KEY,
  run_id INT,
  nama VARCHAR(255),
  FOREIGN KEY (run_id) REFERENCES runs(id) ON DELETE CASCADE
);

CREATE TABLE nilai_alternatif (
  id INT AUTO_INCREMENT PRIMARY KEY,
  run_id INT,
  alternatif_id INT,
  kriteria_id INT,
  nilai DOUBLE,
  FOREIGN KEY (run_id) REFERENCES runs(id) ON DELETE CASCADE,
  FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
  FOREIGN KEY (kriteria_id) REFERENCES kriteria(id) ON DELETE CASCADE
);

CREATE TABLE hasil_topsis (
  id INT AUTO_INCREMENT PRIMARY KEY,
  run_id INT,
  alternatif_id INT,
  score DOUBLE,
  d_pos DOUBLE,
  d_neg DOUBLE,
  rank_no INT,
  FOREIGN KEY (run_id) REFERENCES runs(id) ON DELETE CASCADE,
  FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE
);
```

## Menjalankan (XAMPP di Windows)
1. Taruh folder proyek di `c:\xampp\htdocs\SPK`.
2. Start Apache dan MySQL dari XAMPP Control Panel.
3. Akses aplikasi di browser: `http://localhost/SPK/index.php`.

## Format CSV
File CSV yang didukung memiliki:
- Baris header: kolom pertama adalah nama alternatif, sisanya adalah nama kriteria.
- Baris `#weights`: berisi bobot untuk masing-masing kriteria.
- Baris `#types`: berisi tipe `benefit` atau `cost` untuk masing-masing kriteria.
- Baris berikutnya: data alternatif dan nilai numerik per kriteria.

Contoh:
```
Alternative,Price,Quality,Delivery
#weights,0.3,0.5,0.2
#types,cost,benefit,benefit
Supplier A,250,8.5,5
Supplier B,300,8.0,4
```
Jika `#weights` atau `#types` tidak ada, aplikasi akan meminta Anda mengisi bobot dan tipe secara manual sebelum memproses.

## Alur Penggunaan
- Beranda (`index.php`):
  - Navigasi ke input manual atau unggah CSV.
  - Tombol untuk memproses CSV dan tautan melihat hasil tersimpan.
- Input Manual (`input_manual.php`):
  - Isi kriteria (nama, bobot, tipe) dan alternatif (nama, nilai per kriteria dipisah koma).
  - Klik "Proses" untuk menghitung dan menyimpan.
- Proses (`proses.php`):
  - Menangani unggah CSV atau data manual.
  - Menampilkan ringkasan input, matriks normalisasi (Xn), matriks terbobot (V), ideal best/worst, dan tabel hasil.
  - Tersedia tombol untuk mengunduh hasil sebagai CSV.
- Hasil (`hasil.php`):
  - Menampilkan histori run dan detail hasil dari run yang dipilih.

## Catatan
- Parsing angka mendukung koma sebagai desimal dengan konversi internal ke titik.
- Pastikan jumlah nilai alternatif sesuai jumlah kriteria.
- Bobot dinormalisasi sehingga jumlahnya menjadi 1 sebelum perhitungan.

## Lisensi
Proyek ini untuk keperluan belajar/implementasi internal. Sesuaikan kebutuhan Anda.
