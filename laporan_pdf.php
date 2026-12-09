<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Laporan <?=e($periodLabel)?> · ASASG</title>
  <link rel="icon" type="image/svg+xml" href="assets/logo-asasg.svg">
  <link rel="stylesheet" href="assets/report-print.css?v=<?=filemtime(__DIR__.'/../assets/report-print.css')?>">
</head>
<body class="report-print-page">
  <main class="report-print-sheet">
    <header class="report-print-header">
      <img src="assets/logo-asasg.svg" alt="Logo ASASG">
      <div><p>SMK PGRI 2 PONOROGO</p><h1>Laporan Peminjaman &amp; Pengembalian</h1><span>Periode: <?=e($periodLabel)?></span></div>
    </header>
    <div class="report-print-meta"><span>Dicetak oleh: <?=e($user['nama_lengkap'])?></span><span>Waktu cetak: <?=date('d/m/Y H:i')?></span></div>
    <section class="report-print-metrics">
      <article><span>Total transaksi</span><strong><?=number_format($totals['transaksi'])?></strong></article>
      <article><span>Masih dipinjam</span><strong><?=number_format($totals['dipinjam'])?></strong></article>
      <article><span>Pengembalian</span><strong><?=number_format($totals['pengembalian'])?></strong></article>
      <article><span>Total denda</span><strong>Rp<?=number_format($totals['denda'],0,',','.')?></strong></article>
    </section>
    <section class="report-print-section">
      <h2>Transaksi pada periode terpilih</h2>
      <table><thead><tr><th>ID</th><th>Peminjam</th><th>Barang</th><th>Kategori</th><th>Jumlah</th><th>Tgl. pinjam</th><th>Tgl. kembali</th><th>Denda</th><th>Status</th></tr></thead><tbody>
      <?php if(!$loans):?><tr><td colspan="9" class="report-print-empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif;?>
      <?php foreach($loans as $row):?><tr><td>#<?=$row['id_peminjaman']?></td><td><?=e($row['peminjam'])?></td><td><?=e($row['nama_barang'])?></td><td><?=e($row['nama_kategori'])?></td><td><?=$row['jumlah']?></td><td><?=date('d/m/Y',strtotime($row['tgl_pinjam']))?></td><td><?=e($row['tgl_kembali']?date('d/m/Y',strtotime($row['tgl_kembali'])):'—')?></td><td>Rp<?=number_format((float)$row['denda'],0,',','.')?></td><td><?=e(ucfirst($row['status']))?></td></tr><?php endforeach;?>
      </tbody></table>
    </section>
    <section class="report-print-section">
      <h2>Snapshot inventaris saat ini</h2>
      <table><thead><tr><th>Kode</th><th>Nama barang</th><th>Kategori</th><th>Stok tersedia</th><th>Sedang dipinjam</th><th>Total aset</th></tr></thead><tbody>
      <?php if(!$inventory):?><tr><td colspan="6" class="report-print-empty">Belum ada data inventaris.</td></tr><?php endif;?>
      <?php foreach($inventory as $row):?><tr><td><?=e($row['kode_barang'])?></td><td><?=e($row['nama_barang'])?></td><td><?=e($row['nama_kategori'])?></td><td><?=$row['stok_tersedia']?></td><td><?=$row['sedang_dipinjam']?></td><td><?=$row['total_aset']?></td></tr><?php endforeach;?>
      </tbody></table>
    </section>
    <footer class="report-print-footer">Dokumen dibuat oleh sistem ASASG · SMK PGRI 2 Ponorogo</footer>
  </main>
  <div class="report-print-controls"><p>Pilih <b>Save as PDF / Simpan sebagai PDF</b> pada tujuan cetak untuk mengunduh PDF.</p><button type="button" id="printReport">Cetak / Simpan PDF</button><button type="button" onclick="window.close()">Tutup</button></div>
  <script>document.getElementById('printReport')?.addEventListener('click',()=>window.print());</script>
</body>
</html>
