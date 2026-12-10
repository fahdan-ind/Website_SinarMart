# Sinar Mart — Sistem Informasi Toko

Aplikasi web untuk **Toko Sinar Mart** yang menghubungkan Pemilik, Admin Gudang, Kasir, dan Pemasok dalam satu alur kerja: pengadaan barang, penerimaan dan verifikasi stok, penjualan di kasir, retur, tutup shift, pembayaran pemasok, sampai laporan dan audit.

Proyek ini dibuat untuk **SAS Web 2 (Pemrograman Web 2)** dan terhubung langsung ke database MySQL `sinar_mart` yang sudah ada (bukan database baru yang terpisah).

| | |
|---|---|
| **Nama** | Muhamad Faqih Ramadhan |
| **Kelas** | XI RPL |
| **Mata Pelajaran** | Pemrograman Web 2 |
| **Framework** | Laravel 13 |
| **Database** | MySQL / MariaDB — `sinar_mart` |

---

## 1. Ringkasan Fitur

### Autentikasi & hak akses
- Login memakai **username + password** yang di-hash (bcrypt).
- Empat peran: **Pemilik**, **Admin Gudang**, **Kasir**, **Pemasok**.
- Menu, tombol, dan route dibatasi sesuai peran melalui middleware `role`.
- Akun nonaktif otomatis ditolak saat login.

### Admin Gudang
- CRUD **data barang**; barang tidak dihapus, tetapi **dinonaktifkan** agar riwayat transaksi tetap utuh.
- Daftar **stok menipis** dan penyesuaian stok.
- **Penerimaan barang**: nomor faktur, pemasok, jumlah faktur / baik / rusak, harga beli, catatan, jatuh tempo.
- **Pesanan restok** ke pemasok, lalu dikirim ke portal pemasok.
- Mencatat **pembayaran pemasok** (tunai/transfer, boleh sebagian).

### Pemilik
- **Dashboard** omzet hari ini, jumlah transaksi, laba kotor, barang terlaris, stok menipis, pekerjaan yang menunggu.
- **Verifikasi penerimaan**: hanya jumlah **barang baik** yang menambah stok jual; barang rusak masuk **stok rusak** dan dicatat sebagai kerugian.
- **Persetujuan retur**: memisahkan barang **layak jual** dan **tidak layak jual**.
- **Laporan penjualan** harian/mingguan/bulanan, laba kotor, metode pembayaran, barang terlaris.
- **Jejak perubahan** (audit trail) yang tidak dapat dihapus dari aplikasi.
- Menandai transaksi **diduga duplikat** beserta alasan.

### Kasir
- **POS** untuk membuat transaksi penjualan: pilih barang, keranjang, diskon otomatis 5% di atas Rp 100.000, tunai/QRIS/transfer, kembalian.
- Transaksi tersimpan lewat stored procedure `sp_simpan_transaksi_multi` sehingga stok berkurang atomik dan aman dari duplikasi.
- **Retur** dari transaksi asal (uang kembali / tukar barang).
- **Shift kasir**: buka shift dengan modal awal, tutup shift dengan uang fisik, sistem menghitung **uang seharusnya**, **selisih**, menyimpan **catatan klarifikasi**, lalu **mengunci** rekap.

### Pemasok (portal)
- Login terpisah dan **hanya melihat data miliknya sendiri**.
- Melihat pesanan masuk, **mengonfirmasi pengiriman**.
- Melihat status penerimaan/faktur dan **status pembayaran** (belum dibayar, dibayar sebagian, lunas).

---

## 2. Teknologi

| Bagian | Teknologi |
|---|---|
| Bahasa | PHP 8.3 |
| Framework | Laravel 13.45 |
| Database | MySQL 5.7+ / MariaDB 10.4 (`sinar_mart`) |
| Tampilan | Blade Template + CSS custom (`public/css/sinar.css`), tanpa Vite/npm |
| Autentikasi | Session guard Laravel dengan model `Pengguna` |
| Logika bisnis | Stored procedure, trigger, dan view di database |
| Pengujian | PHPUnit / `php artisan test` (30 test) |

Tampilan sengaja **tidak memakai Vite, Tailwind, atau npm** agar proyek bisa langsung dijalankan hanya dengan PHP, Composer, dan MySQL di XAMPP.

---

## 3. Struktur Folder Penting

```
MuhamadFaqihRamadhan_SAS_Web2_XIRPL/
├── app/
│   ├── Http/Controllers/       # Auth, Dashboard, Barang, Stok, Penerimaan,
│   │                           # Pesanan, Pos, Transaksi, Retur, Shift,
│   │                           # PembayaranPemasok, Laporan, Jejak, PemasokPortal
│   ├── Http/Middleware/        # RoleMiddleware
│   ├── Models/                 # Pengguna, Barang, Pemasok, Pesanan, Penerimaan,
│   │                           # Transaksi, Retur, Shift, PembayaranPemasok, dll.
│   ├── Services/               # AuditService, LaporanService, NavService
│   └── Support/helpers.php     # rupiah(), angka(), tanggal_id(), inisial()
├── database/
│   ├── seeders/SinarMartSeeder.php
│   ├── sql/2026_12_04_portal_pemasok.sql
│   ├── sinar_mart.sql           # dump database lengkap (import ini)
│   └── sinar_mart_test.sql      # dump untuk database pengujian
├── docs/
│   ├── screenshots/             # 25 screenshot aplikasi
│   ├── presentasi.html          # sumber presentasi
│   ├── Presentasi_Sinar_Mart.pptx
│   └── Presentasi_Sinar_Mart.pdf
├── public/css/sinar.css         # desain sistem aplikasi
├── resources/views/             # layout, komponen, dan seluruh halaman
├── routes/web.php               # 56 route aplikasi
├── tests/Feature/               # 28 test fitur + 2 test dasar
└── README.md
```

---

## 4. Cara Menjalankan

### Prasyarat
- XAMPP (Apache + MySQL/MariaDB) atau MySQL/MariaDB lain.
- **PHP 8.2+** (disarankan 8.3) dan **Composer**.
  > PHP bawaan XAMPP 8.0 tidak cukup untuk Laravel 13. Gunakan PHP 8.3, misalnya dari `php.new` atau instalasi PHP terpisah, lalu jalankan lewat terminal.

### Langkah
1. **Nyalakan MySQL** dari XAMPP Control Panel.
2. **Impor database** (file dump sudah berisi `CREATE DATABASE` dan seluruh procedure/trigger/view):
   ```bash
   mysql -u root < database/sinar_mart.sql
   ```
   Jika MySQL memakai password:
   ```bash
   mysql -u root -p < database/sinar_mart.sql
   ```
   > Di Windows, PowerShell tidak mendukung tanda `<`. Gunakan `cmd /c "mysql -u root < database\sinar_mart.sql"` atau impor file `database/sinar_mart.sql` lewat phpMyAdmin (tab **Import**).
3. **Pasang dependensi** di folder proyek:
   ```bash
   composer install
   ```
4. **Siapkan `.env`** (file `.env` sudah disertakan; sesuaikan bila perlu):
   ```env
   APP_NAME="Sinar Mart"
   APP_ENV=local
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sinar_mart
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=file
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```
   Bila `.env` belum ada, salin dari `.env.example` lalu:
   ```bash
   php artisan key:generate
   ```
5. **Bersihkan cache**:
   ```bash
   php artisan optimize:clear
   ```
6. **Jalankan aplikasi**:
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000`.

> Aplikasi juga bisa dijalankan dari `htdocs` XAMPP, tetapi `php artisan serve` paling mudah karena tidak perlu mengatur virtual host.

---

## 5. Akun Demo

| Peran | Username | Password | Halaman awal |
|---|---|---|---|
| Pemilik | `pemilik` | `pemilik123` | `/dashboard` |
| Admin Gudang | `gudang` | `gudang123` | `/dashboard` |
| Kasir | `rina` | `kasir123` | `/dashboard` |
| Pemasok (CV Tirta Makmur) | `pemasok` | `pemasok123` | `/pemasok` |

Semua password disimpan sebagai hash bcrypt. Kartu akun demo di halaman login dapat diklik untuk mengisi form otomatis.

---

## 6. Alur Uji Manual (Skenario Demo)

1. **Login Pemilik** → perhatikan dashboard: omzet hari ini, laba kotor, stok menipis, penerimaan menunggu verifikasi, retur menunggu.
2. **Admin Gudang** → `Pesanan Restok` → buat pesanan untuk CV Tirta Makmur → kirim.
3. **Pemasok** → `Pesanan Masuk` → buka pesanan → **Konfirmasi Pengiriman**.
4. **Admin Gudang** → `Penerimaan Barang` → catat faktur dengan jumlah baik dan rusak → status **Menunggu Verifikasi** (stok belum bertambah).
5. **Pemilik** → buka penerimaan → **Setujui** → stok jual hanya bertambah dari barang baik; barang rusak menambah stok rusak.
6. **Kasir** → `Transaksi Baru` (POS) → pilih barang → bayar tunai/QRIS/transfer → transaksi tersimpan, stok berkurang.
7. **Kasir** → `Retur Barang` → ajukan retur dari transaksi tadi → **Pemilik** menyetujui → stok kembali sesuai kondisi barang.
8. **Kasir** → `Shift Kasir` → tutup shift dengan uang fisik → lihat selisih dan catatan klarifikasi; rekap terkunci.
9. **Admin Gudang** → `Pembayaran Pemasok` → catat pembayaran sebagian → status berubah menjadi **Dibayar Sebagian**.
10. **Pemilik** → `Laporan Penjualan` dan `Jejak Perubahan` → semua keputusan tercatat.

---

## 7. Hasil Pengujian Otomatis

Dijalankan dengan:

```bash
php artisan test
```

Hasil terakhir: **30 test lulus, 96 assertion** (PHPUnit 12.5, Laravel 13).

Database pengujian menggunakan `sinar_mart_test` agar data demo `sinar_mart` tidak berubah. Siapkan sekali dengan:

```bash
mysql -u root -e "CREATE DATABASE sinar_mart_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root sinar_mart_test < database/sinar_mart_test.sql
```

### Tabel pengujian

| No | Kelas Uji | Skenario | Hasil |
|---|---|---|---|
| 1 | AuthDanHakAksesTest | Login berhasil dengan kredensial benar | Lulus |
| 2 | AuthDanHakAksesTest | Login gagal dengan password salah | Lulus |
| 3 | AuthDanHakAksesTest | Akun nonaktif tidak dapat login | Lulus |
| 4 | AuthDanHakAksesTest | Tamu dialihkan ke halaman login | Lulus |
| 5 | AuthDanHakAksesTest | Kasir tidak boleh mengakses master barang | Lulus |
| 6 | AuthDanHakAksesTest | Admin gudang tidak boleh memverifikasi penerimaan | Lulus |
| 7 | AuthDanHakAksesTest | Pemasok dialihkan ke portal pemasok | Lulus |
| 8 | AuthDanHakAksesTest | Pemilik dapat membuka laporan dan jejak perubahan | Lulus |
| 9 | ExampleTest | Halaman utama mengarahkan tamu ke login | Lulus |
| 10 | PenjualanPosTest | Kasir dapat membuka halaman POS | Lulus |
| 11 | PenjualanPosTest | Kasir tanpa shift dialihkan membuka shift | Lulus |
| 12 | PenjualanPosTest | Transaksi tunai tersimpan dan stok berkurang | Lulus |
| 13 | PenjualanPosTest | Transaksi non-tunai wajib memiliki bukti bayar | Lulus |
| 14 | PenjualanPosTest | Transaksi dengan stok tidak cukup ditolak | Lulus |
| 15 | PenjualanPosTest | Diskon otomatis 5% untuk belanja di atas Rp 100.000 | Lulus |
| 16 | PenerimaanReturShiftTest | Penerimaan baru belum menambah stok sampai diverifikasi | Lulus |
| 17 | PenerimaanReturShiftTest | Verifikasi pemilik hanya menambah stok barang baik | Lulus |
| 18 | PenerimaanReturShiftTest | Retur disetujui menambah stok barang layak jual | Lulus |
| 19 | PenerimaanReturShiftTest | Retur tidak layak jual menambah stok rusak | Lulus |
| 20 | PenerimaanReturShiftTest | Tutup shift menghitung selisih dan mengunci rekap | Lulus |
| 21 | PenerimaanReturShiftTest | Shift tertutup tidak dapat ditutup dua kali | Lulus |
| 22 | PembayaranPemasokTest | Pembayaran sebagian dicatat, status menjadi dibayar sebagian | Lulus |
| 23 | PembayaranPemasokTest | Pembayaran melebihi sisa utang ditolak | Lulus |
| 24 | PembayaranPemasokTest | Pembayaran penuh mengubah status menjadi lunas | Lulus |
| 25 | PembayaranPemasokTest | Halaman pembayaran hanya menampilkan faktur disetujui | Lulus |
| 26 | PemasokPortalTest | Pemasok tidak dapat membuka modul internal | Lulus |
| 27 | PemasokPortalTest | Pemasok hanya dapat melihat pesanan miliknya sendiri | Lulus |
| 28 | PemasokPortalTest | Pemasok dapat mengonfirmasi pengiriman pesanan | Lulus |
| 29 | PemasokPortalTest | Portal pemasok menampilkan dashboard dan status pembayaran | Lulus |
| 30 | Unit ExampleTest | Pengujian dasar unit | Lulus |

---

## 8. Aturan Bisnis yang Dijaga Database

Sebagian aturan penting tidak hanya dicek di aplikasi, tetapi juga dijaga oleh database agar tetap konsisten walau diakses dari luar aplikasi:

- **Stok** berkurang otomatis saat detail transaksi dibuat (`trg_t2_kurangi_stok_detail_transaksi`) dan ditolak bila stok tidak cukup (`trg_t1_cek_stok_detail_transaksi`).
- **Transaksi lunas tidak dapat diubah/dihapus** (`trg_t3_cegah_ubah_transaksi_lunas`, `trg_t3_cegah_hapus_transaksi_lunas`).
- **Satu kasir hanya boleh punya satu shift terbuka** (`trg_cek_satu_shift_terbuka`).
- **Retur** hanya menambah stok setelah disetujui (`trg_retur_stok`).
- Prosedur utama: `sp_simpan_transaksi_multi`, `sp_catat_penerimaan`, `sp_verifikasi_penerimaan`, `sp_ajukan_retur`, `sp_setujui_retur`, `sp_tutup_shift_v2`, `sp_buat_pesanan`, `sp_kirim_pesanan`, `sp_catat_pembayaran_pemasok`.
- View laporan: `v_laporan_penjualan_harian`, `v_laporan_penjualan_mingguan`, `v_laporan_penjualan_bulanan`, `v_laba_kotor`, `v_barang_terlaris`, `v_stok_menipis`, `v_utang_pemasok`.

---

## 9. Screenshot

Seluruh screenshot ada di folder [`docs/screenshots`](docs/screenshots).

| Halaman | File |
|---|---|
| Login | `01-login.png` |
| Dashboard Pemilik | `02-dashboard-pemilik.png` |
| Data Barang | `03-data-barang.png` |
| Detail Barang | `04-detail-barang.png` |
| Stok & Low Stock | `05-stok-menipis.png` |
| Penerimaan Barang | `06-penerimaan.png` |
| Verifikasi Penerimaan | `07-verifikasi-penerimaan.png` |
| Pesanan Restok | `08-pesanan-restok.png` |
| Detail Pesanan | `09-detail-pesanan.png` |
| Daftar Transaksi | `10-daftar-transaksi.png` |
| Transaksi Diduga Duplikat | `11-transaksi-duplikat.png` |
| Retur Barang | `12-retur.png` |
| Persetujuan Retur | `13-persetujuan-retur.png` |
| Shift Kasir | `14-shift-kasir.png` |
| Rekap Shift | `15-rekap-shift.png` |
| Pembayaran Pemasok | `16-pembayaran-pemasok.png` |
| Detail Pembayaran | `17-detail-pembayaran.png` |
| Laporan Penjualan | `18-laporan-penjualan.png` |
| Jejak Perubahan | `19-jejak-perubahan.png` |
| POS Kasir | `20-pos-kasir.png` |
| Dashboard Kasir | `21-dashboard-kasir.png` |
| Dashboard Admin Gudang | `22-dashboard-gudang.png` |
| Portal Pemasok | `23-portal-pemasok.png` |
| Detail Pesanan Pemasok | `24-pemasok-pesanan.png` |
| Status Pembayaran Pemasok | `25-pemasok-pembayaran.png` |

Contoh tampilan:

![Dashboard Pemilik](docs/screenshots/02-dashboard-pemilik.png)

![POS Kasir](docs/screenshots/20-pos-kasir.png)

---

## 10. Presentasi

File presentasi tersedia dalam dua format:

- [`docs/Presentasi_Sinar_Mart.pptx`](docs/Presentasi_Sinar_Mart.pptx) — dapat diedit dengan PowerPoint.
- [`docs/Presentasi_Sinar_Mart.pdf`](docs/Presentasi_Sinar_Mart.pdf) — siap ditampilkan tanpa perlu aplikasi Office.

Berisi latar belakang, tujuan, use case, arsitektur, alur bisnis, demo aplikasi, pengujian, dan kesimpulan (12 slide).

---

## 11. Catatan Pengembangan

- Model `Pengguna` memetakan tabel `pengguna` dan kolom `password_hash`, sehingga tidak memakai tabel `users` bawaan Laravel.
- Skema database **tidak dibuat ulang** dengan migration; aplikasi memakai skema `sinar_mart` yang sudah ada. Perubahan tambahan untuk portal pemasok ada di `database/sql/2026_12_04_portal_pemasok.sql`.
- Tampilan memakai CSS sendiri agar tidak bergantung pada build tool; seluruh aset ada di `public/`.
- Tema antarmuka memakai palet **#207cfc** (biru), **#fddd32** (kuning), **#552ec9** (ungu), dan **#f61b9a** (pink). Halaman login memusatkan formulir dengan latar ilustrasi gunung `public/images/gunung.svg`.
- Format uang, angka, dan tanggal Indonesia disediakan oleh helper global `app/Support/helpers.php`.
- Aplikasi berjalan dengan zona waktu `Asia/Jakarta`.

---

© 2026 Toko Sinar Mart — Proyek SAS Pemrograman Web 2.
