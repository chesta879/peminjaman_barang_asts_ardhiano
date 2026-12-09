# ASASG — Sistem Peminjaman Alat dan Barang

Aplikasi PHP 8 native untuk SMK PGRI 2 Ponorogo. Aplikasi menggunakan MySQL/MariaDB melalui PDO dan tidak memerlukan Composer, framework, paket JavaScript, atau CDN.

## Persyaratan

- XAMPP dengan PHP 8.x
- MariaDB/MySQL
- Ekstensi PDO MySQL aktif
- Lokasi proyek: folder ini

## Instalasi lokal

1. Pastikan Apache dan MySQL/XAMPP berjalan.
2. Buat/import skema persis dari dump yang diberikan:
   ```bat
   C:\xamppano\mysql\bin\mysql.exe -u root -p < "C:\Users\AIO RPL 07\Downloads\db_peminjaman_barang.sql"
   ```
   Jika password root kosong, perintah tanpa `-p` dapat dipakai.
   Alternatif: buka phpMyAdmin, pilih **Import**, lalu pilih `db_peminjaman_barang.sql`.
   **Peringatan:** dump SQL ini menjalankan `DROP DATABASE IF EXISTS db_peminjaman_barang` sebelum membuat ulang database. Semua data lama dalam database tersebut akan dihapus. Cadangkan data terlebih dahulu dan pastikan targetnya benar.
3. Konfigurasi koneksi di `config.php`. Untuk menghindari credential tetap, gunakan environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.
4. Buka:
   `http://localhost/peminjaman_barang_asts_ardhiano/`

## Akun demonstrasi

| Peran | Username | Kata sandi |
|---|---|---|
| Administrator | `admin` | `admin123` |
| Petugas | `petugas1` | `petugas123` |
| Peminjam | `siswa1` | `siswa123` |
| Peminjam | `siswa2` | `siswa123` |

Password SHA-256 lama didukung saat login pertama dan otomatis ditingkatkan ke hash `password_hash()`. Pengguna baru selalu disimpan dengan hash PHP.

## Struktur utama

- `index.php` — router dan handler transaksi aplikasi
- `config.php` / `db.php` — konfigurasi dan koneksi PDO
- `helpers.php` — sesi, CSRF, validasi role, flash message
- `views/` — tampilan dashboard, inventaris, kategori, peminjaman, pengembalian, pengguna, laporan, dan log
- `assets/style.css` — identitas visual responsif
- `assets/app.js` — dialog dan interaksi vanilla JavaScript

## Alur aplikasi

- Peminjam mengajukan barang, jumlah, dan tanggal.
- Peminjam dapat memiliki maksimal 3 unit berstatus menunggu atau disetujui secara bersamaan; setiap pengajuan juga dibatasi maksimal 3 unit dan harus sesuai stok tersedia.
- Dashboard admin/petugas membandingkan jumlah transaksi dan unit peminjaman minggu ini, bulan ini, dan tahun ini berdasarkan tanggal pinjam.
- Admin/petugas menyetujui atau menolak antrean.
- Persetujuan mengurangi stok dalam satu transaksi dan menggunakan pengecekan `FOR UPDATE`.
- Pengembalian membuat catatan pengembalian; trigger `trg_pengembalian_ai` mengembalikan stok dan mengubah status menjadi `dikembalikan`.
- Denda dihitung sebesar Rp2.000 × jumlah unit × hari terlambat.
- Log aktivitas dicatat untuk aksi penting.

## Keamanan

- Sesi PHP dan regenerasi sesi saat login.
- PDO prepared statements.
- CSRF pada seluruh form POST.
- Escape output dengan `htmlspecialchars`.
- Pembatasan role pada halaman dan aksi.
- Validasi jumlah, stok, tanggal, role, dan enum.
- Transaksi untuk persetujuan dan pengembalian.

## Cetak label barcode inventaris

Fitur ini tersedia hanya untuk peran **Administrator** dan **Petugas** pada halaman **Inventaris**:

1. Buka `http://localhost/peminjaman_barang_asts_ardhiano/?page=barang`.
2. Pada kolom **Aksi** setiap barang, pilih **Cetak label**.
3. Periksa pratinjau label berukuran 70 × 40 mm beserta nama barang, kode, kategori, dan barcode.
4. Pilih **Cetak label**. Aplikasi membuat satu label untuk setiap unit stok; misalnya stok 8 dengan barcode `BRG-005` menghasilkan barcode unik `BRG-005-01` sampai `BRG-005-08`. Cetakan menempatkan tiap label pada halaman 70 × 40 mm tersendiri.

Barcode unit dibuat secara lokal menggunakan symbologi **Code 39** dengan nomor urut yang ditambahkan pada barcode barang. Kolom database dapat menyimpan hingga 30 karakter, tetapi untuk label 70 × 40 mm dengan area barcode 60 mm, barcode unit hanya dapat dicetak jika panjang hasilnya maksimal **11 karakter** agar modul sempit tetap berukuran sedikitnya 0,25 mm. Barcode unit yang lebih panjang tetap tidak mengubah data barang, tetapi pencetakan batch dinonaktifkan dan aplikasi menjelaskan batas tersebut. Karakter yang didukung adalah huruf kapital `A-Z`, angka `0-9`, spasi, dan tanda `- . $ / + %`. Nilai huruf kecil, karakter non-ASCII, karakter lain, atau nilai lebih dari 30 karakter ditolak sebagai barcode Code 39. Nilai barcode kosong tidak diam-diam diterima; simpan barcode yang valid atau gunakan kode barang sebagai nilai barcode saat menyimpan barang.

## Pencarian dengan pemindai barcode

Tombol **Scan barcode** tersedia pada halaman Inventaris untuk seluruh peran. Dialog pemindai mendukung dua alur:

- **Kamera:** pilih **Mulai kamera**. Browser modern yang mendukung `BarcodeDetector` dapat memindai kamera belakang dan akan berhenti otomatis ketika barcode terbaca atau dialog ditutup. Kamera hanya diminta setelah pengguna menekan tombol, membutuhkan HTTPS atau `localhost`, dan pengguna harus memberi izin kamera.
- **USB keyboard-wedge atau manual:** klik/arahkan fokus ke kotak **Kode barcode**, pindai atau ketik kode, lalu tekan Enter atau pilih **Cari**.

Saat pemindaian berhasil, nilai dipakai sebagai pencarian inventaris seperti pada kolom pencarian biasa. Barcode yang sama persis dengan data barang diprioritaskan. Untuk label unit seperti `BRG-005-03`, aplikasi mencari nilai basis `BRG-005` terlebih dahulu dan hanya menjatuhkan pencarian ke pencocokan teks biasa jika basis juga tidak ditemukan. Alur ini tidak membuka atau menjalankan aksi edit/cetak.

Browser akan menampilkan pesan jelas jika kamera atau `BarcodeDetector` tidak didukung, izin ditolak, kamera tidak ditemukan, atau kamera sedang digunakan. Tanpa kamera yang berfungsi, pemindai USB dan input manual tetap dapat digunakan. Semua pencarian tetap dijalankan melalui halaman PHP yang sudah ada tanpa library eksternal atau perubahan skema.

## Catatan database

Tidak ada operasi perubahan skema saat aplikasi dijalankan. Dump SQL tetap menjadi sumber definisi tabel, view, trigger, fungsi, dan prosedur. Aplikasi tidak menghapus atau mengubah data secara otomatis saat startup.

## Foto barang

Admin dan petugas dapat menambahkan foto barang melalui formulir tambah/edit inventaris. Foto JPG, PNG, atau WebP hingga 5 MB disimpan di `uploads/barang/` dan ditampilkan pada hasil pencarian inventaris, termasuk hasil pencarian dari pemindai barcode.

Untuk database yang sudah ada, jalankan migrasi satu kali:

```bat
C:\xamppano\mysql\bin\mysql.exe -u root db_peminjaman_barang < "C:\xamppano\htdocs\peminjaman_barang_asts_ardhiano\migration_barang_gambar.sql"
```

Migrasi menambahkan kolom `barang.gambar`. Folder `uploads/barang/` harus dapat ditulisi oleh Apache/PHP. Tidak ada perubahan skema yang dijalankan otomatis saat aplikasi dibuka.

## Backup dan restore database

Menu **Backup & Restore** hanya tersedia untuk Administrator. Backup mengunduh dump SQL lengkap dengan tabel, data, view, function, stored procedure, trigger, dan event menggunakan utilitas MariaDB dari XAMPP. Restore menerima file `.sql` maksimal 100 MB dan meminta konfirmasi dengan mengetik `RESTORE`.

Restore dapat mengganti atau menghapus data pada database yang dikonfigurasi. Gunakan hanya file SQL tepercaya untuk database yang sesuai. Utilitas `mysql.exe` dan `mysqldump.exe` harus tersedia di folder `mysql/bin` XAMPP, serta PHP harus mengizinkan `proc_open`.

## Cetak struk transaksi

Pada halaman **Peminjaman**, pilih **Cetak pinjam** untuk membuka bukti transaksi. Jika peminjaman sudah dikembalikan, tersedia juga **Cetak kembali**. Petugas dapat mencetak struk pengembalian dari daftar pengembalian terakhir. Peminjam hanya dapat membuka struk miliknya sendiri; admin dan petugas dapat membuka seluruh struk. Gunakan tombol **Cetak struk** pada halaman bukti untuk mencetak format ringkas 80 mm.

Setiap struk memuat barcode transaksi Code 39 (`PJM-......` untuk peminjaman dan `KMB-......` untuk pengembalian). Scan barcode ke kolom **Scan barcode struk atau cari transaksi** di halaman **Peminjaman**, lalu tekan Enter. USB keyboard-wedge dapat digunakan.

Admin dan petugas dapat memfilter halaman **Laporan** berdasarkan minggu, bulan, atau tahun. Tombol **Cetak / Ekspor PDF** membuka laporan siap cetak; dari dialog cetak browser, pilih **Save as PDF / Simpan sebagai PDF** untuk menyimpan file PDF.
