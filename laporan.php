<section class="page-heading report-heading">
  <div><p class="eyebrow">REKAP OPERASIONAL</p><h2>Laporan</h2><p class="heading-note">Periode aktif: <?=e($periodLabel)?></p></div>
  <a class="button primary" target="_blank" rel="noopener" href="?page=laporan&amp;ekspor=pdf&amp;periode=<?=urlencode($period)?>&amp;tanggal=<?=urlencode($selectedDate)?>">Cetak / Ekspor PDF</a>
</section>
<form class="report-filter" method="get">
  <input type="hidden" name="page" value="laporan">
  <label>Periode<select name="periode"><option value="mingguan" <?=$period==='mingguan'?'selected':''?>>Mingguan</option><option value="bulanan" <?=$period==='bulanan'?'selected':''?>>Bulanan</option><option value="tahunan" <?=$period==='tahunan'?'selected':''?>>Tahunan</option></select></label>
  <label>Tanggal acuan<input type="date" name="tanggal" value="<?=e($selectedDate)?>" required></label>
  <button class="button secondary" type="submit">Terapkan filter</button>
</form>
<section class="metrics report-metrics" aria-label="Ringkasan laporan periode ini">
  <article><span>Total transaksi</span><strong><?=number_format($totals['transaksi'])?></strong><small><?=e($periodLabel)?></small></article>
  <article class="amber"><span>Masih dipinjam</span><strong><?=number_format($totals['dipinjam'])?></strong><small>Transaksi berstatus disetujui</small></article>
  <article><span>Pengembalian selesai</span><strong><?=number_format($totals['pengembalian'])?></strong><small>Pada periode terpilih</small></article>
  <article><span>Total denda</span><strong>Rp<?=number_format($totals['denda'],0,',','.')?></strong><small>Pada periode terpilih</small></article>
</section>
<div class="tabs"><button class="tab-button active" data-report="inventory">Inventaris saat ini</button><button class="tab-button" data-report="loans">Transaksi periode</button></div>
<section class="panel report" id="inventoryReport"><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Barang</th><th>Kategori</th><th>Stok tersedia</th><th>Sedang dipinjam</th><th>Total aset</th></tr></thead><tbody>
<?php if(!$inventory):?><tr><td colspan="6" class="empty">Belum ada data inventaris.</td></tr><?php endif;?>
<?php foreach($inventory as $row):?><tr><td><b><?=e($row['kode_barang'])?></b><small><?=e($row['barcode'])?></small></td><td><?=e($row['nama_barang'])?></td><td><?=e($row['nama_kategori'])?></td><td><?=$row['stok_tersedia']?></td><td><?=$row['sedang_dipinjam']?></td><td><b><?=$row['total_aset']?></b></td></tr><?php endforeach;?>
</tbody></table></div></section>
<section class="panel report" id="loansReport" hidden><div class="table-wrap"><table><thead><tr><th>ID</th><th>Peminjam</th><th>Barang</th><th>Jumlah</th><th>Tgl. pinjam</th><th>Tgl. kembali</th><th>Denda</th><th>Status</th></tr></thead><tbody>
<?php if(!$loans):?><tr><td colspan="8" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif;?>
<?php foreach($loans as $row):?><tr><td>#<?=$row['id_peminjaman']?></td><td><?=e($row['peminjam'])?></td><td><?=e($row['nama_barang'])?></td><td><?=$row['jumlah']?></td><td><?=date('d/m/Y',strtotime($row['tgl_pinjam']))?></td><td><?=e($row['tgl_kembali']?date('d/m/Y',strtotime($row['tgl_kembali'])):'—')?></td><td>Rp<?=number_format((float)$row['denda'],0,',','.')?></td><td><span class="status <?=e($row['status'])?>"><?=e(ucfirst($row['status']))?></span></td></tr><?php endforeach;?>
</tbody></table></div></section>