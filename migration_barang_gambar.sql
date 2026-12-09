-- Jalankan satu kali pada database db_peminjaman_barang.
ALTER TABLE barang
    ADD COLUMN gambar VARCHAR(255) NULL AFTER keterangan;
