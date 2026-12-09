<?php
$isReturn = $type === 'pengembalian';
$receiptNumber = $isReturn
    ? 'KMB-' . str_pad((string)$receipt['id_pengembalian'], 6, '0', STR_PAD_LEFT)
    : 'PJM-' . str_pad((string)$receipt['id_peminjaman'], 6, '0', STR_PAD_LEFT);
$statusLabels = ['menunggu'=>'Menunggu persetujuan','disetujui'=>'Disetujui','ditolak'=>'Ditolak','dikembalikan'=>'Dikembalikan'];
?><!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $isReturn ? 'Struk Pengembalian' : 'Struk Peminjaman' ?> · ASASG</title>
  <link rel="icon" type="image/svg+xml" href="assets/logo-asasg.svg">
  <link rel="stylesheet" href="assets/receipt.css?v=<?=filemtime(__DIR__.'/../assets/receipt.css')?>">
</head>
<body class="receipt-page">
  <main class="receipt-sheet">
    <header class="receipt-brand">
      <img src="assets/logo-asasg.svg" alt="Logo ASASG">
      <div><strong>ASASG</strong><span>SMK PGRI 2 PONOROGO</span><small>Sistem Peminjaman Alat dan Barang</small></div>
    </header>
    <div class="receipt-heading">
      <p>BUKTI TRANSAKSI</p>
      <h1><?=$isReturn?'Pengembalian Barang':'Peminjaman Barang'?></h1>
      <span>No. Struk: <?=e($receiptNumber)?></span>
    </div>
    <section class="receipt-barcode" aria-label="Barcode untuk mencari transaksi ini">
      <p>SCAN UNTUK CARI TRANSAKSI</p>
      <canvas id="receiptBarcode" width="620" height="150" role="img" aria-label="Barcode transaksi <?=e($receiptNumber)?>"></canvas>
      <strong><?=e($receiptNumber)?></strong>
    </section>
    <section class="receipt-section">
      <h2>Informasi peminjam</h2>
      <dl>
        <div><dt>Nama</dt><dd><?=e($receipt['nama_peminjam'])?></dd></div>
        <div><dt>Username</dt><dd><?=e($receipt['username'])?></dd></div>
        <div><dt>No. transaksi</dt><dd>#<?=e((string)$receipt['id_peminjaman'])?></dd></div>
        <div><dt>Tanggal pengajuan</dt><dd><?=date('d/m/Y H:i',strtotime($receipt['tgl_pengajuan']))?></dd></div>
      </dl>
    </section>
    <section class="receipt-section">
      <h2>Rincian barang</h2>
      <div class="receipt-item"><div><strong><?=e($receipt['nama_barang'])?></strong><small>Kode <?=e($receipt['kode_barang'])?> · Barcode <?=e($receipt['barcode']??'—')?></small></div><b><?=$receipt['jumlah']?> unit</b></div>
    </section>
    <section class="receipt-section">
      <h2><?= $isReturn ? 'Rincian pengembalian' : 'Jadwal & status' ?></h2>
      <dl>
        <div><dt>Tanggal pinjam</dt><dd><?=date('d/m/Y',strtotime($receipt['tgl_pinjam']))?></dd></div>
        <div><dt>Rencana kembali</dt><dd><?=date('d/m/Y',strtotime($receipt['tgl_kembali_rencana']))?></dd></div>
        <?php if($isReturn):?>
          <div><dt>Tanggal dikembalikan</dt><dd><?=date('d/m/Y',strtotime($receipt['tgl_kembali']))?></dd></div>
          <div><dt>Kondisi barang</dt><dd><?=e(ucfirst($receipt['kondisi_kembali']))?></dd></div>
          <div><dt>Hari terlambat</dt><dd><?=number_format((int)$receipt['hari_terlambat'])?> hari</dd></div>
          <div class="receipt-total"><dt>Denda</dt><dd>Rp<?=number_format((float)$receipt['denda'],0,',','.')?></dd></div>
        <?php else:?>
          <div><dt>Status</dt><dd><span class="receipt-status <?=e($receipt['status'])?>"><?=e($statusLabels[$receipt['status']]??ucfirst($receipt['status']))?></span></dd></div>
        <?php endif;?>
        <div><dt>Petugas</dt><dd><?=e($receipt['nama_petugas']??'Belum ditetapkan')?></dd></div>
      </dl>
      <?php $note=$isReturn?($receipt['catatan']??''):($receipt['catatan']??'');if(trim((string)$note)!==''):?><p class="receipt-note"><strong>Catatan:</strong> <?=e($note)?></p><?php endif;?>
    </section>
    <div class="receipt-signatures"><div><span>Peminjam</span><b><?=e($receipt['nama_peminjam'])?></b></div><div><span>Petugas</span><b><?=e($receipt['nama_petugas']??'________________')?></b></div></div>
    <footer class="receipt-footer"><span>Dicetak <?=date('d/m/Y H:i')?></span><span>Dokumen ini dibuat oleh sistem ASASG.</span></footer>
    <div class="receipt-controls"><button type="button" class="button primary" id="printReceipt">Cetak struk</button><button type="button" class="button secondary" onclick="window.close()">Tutup</button></div>
  </main>
  <script src="assets/app.js?v=<?=filemtime(__DIR__.'/../assets/app.js')?>"></script>
  <script>
    document.getElementById('printReceipt')?.addEventListener('click',()=>window.print());
    const receiptBarcodeResult=drawCode39(document.getElementById('receiptBarcode'),<?=json_encode($receiptNumber)?>);
    if(!receiptBarcodeResult.ok)document.querySelector('.receipt-barcode').hidden=true;
  </script>
</body>
</html>
