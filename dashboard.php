<section class="page-heading dashboard-welcome">
  <div class="dashboard-title-group"><span class="school-mark" aria-hidden="true"><small>SMK</small><b>PGRI</b></span><div><p class="eyebrow">SMK PGRI 2 PONOROGO <span aria-hidden="true">·</span> SARANA PRAKTIK</p><h2>Halo, <?=e(explode(' ', $user['nama_lengkap'])[0])?>.</h2><p class="heading-note"><span class="date-label"><?=strtoupper(date('l'))?>, <?=date('d/m/Y')?></span><span aria-hidden="true">·</span><?=is_staff($user)?'Ringkasan operasional sarana dan peminjaman.':'Pantau inventaris dan pengajuan peminjaman Anda.'?></p></div></div>
  <?php if(is_staff($user)):?><a class="button primary" href="?page=peminjaman&status=menunggu"><span aria-hidden="true">↗</span> Proses antrean</a><?php else:?><a class="button primary" href="?page=barang"><span aria-hidden="true">＋</span> Ajukan peminjaman</a><?php endif;?>
</section>
<section class="metrics" aria-label="Ringkasan inventaris dan peminjaman">
  <article><span>Jenis barang</span><strong data-count="<?=$metrics['barang']?>"><?=number_format($metrics['barang'])?></strong><small>Terdaftar dalam inventaris</small><i class="metric-mark" aria-hidden="true">▦</i></article>
  <article><span>Stok tersedia</span><strong data-count="<?=$metrics['stok']?>"><?=number_format($metrics['stok'])?></strong><small>Unit siap dipinjam</small><i class="metric-mark" aria-hidden="true">◫</i></article>
  <article class="amber"><span>Menunggu</span><strong data-count="<?=$metrics['menunggu']?>"><?=number_format($metrics['menunggu'])?></strong><small>Perlu keputusan petugas</small><i class="metric-mark" aria-hidden="true">◷</i></article>
  <article><span>Sedang dipinjam</span><strong data-count="<?=$metrics['dipinjam']?>"><?=number_format($metrics['dipinjam'])?></strong><small>Belum dikembalikan</small><i class="metric-mark" aria-hidden="true">↗</i></article>
</section>
<?php if(is_staff($user)):$statusLabels=['menunggu'=>'Menunggu','disetujui'=>'Dipinjam','dikembalikan'=>'Dikembalikan','ditolak'=>'Ditolak'];$statusColors=['menunggu'=>'#d6a84b','disetujui'=>'#477d65','dikembalikan'=>'#91ad99','ditolak'=>'#bc7770'];$loanTotal=array_sum($loanStatuses);?>
<section class="panel status-chart-panel" aria-labelledby="loanStatusTitle">
  <header><div><p class="eyebrow">KONDISI TRANSAKSI</p><h3 id="loanStatusTitle">Status peminjaman</h3></div><a href="?page=laporan">Buka laporan <span aria-hidden="true">→</span></a></header>
  <div class="status-chart-content">
    <div class="donut-wrap">
      <svg class="status-donut" viewBox="0 0 120 120" role="img" aria-labelledby="loanChartTitle loanChartDesc">
        <title id="loanChartTitle">Komposisi status peminjaman</title><desc id="loanChartDesc"><?=$loanTotal?> transaksi peminjaman dalam <?=$statusLabels['menunggu']?>, <?=$statusLabels['disetujui']?>, <?=$statusLabels['dikembalikan']?>, dan <?=$statusLabels['ditolak']?>.</desc>
        <circle class="donut-track" cx="60" cy="60" r="46"></circle>
        <?php foreach($statusLabels as $statusKey=>$statusLabel):?><circle class="donut-segment" data-value="<?=$loanStatuses[$statusKey]?>" data-status="<?=$statusKey?>" style="--segment-color:<?=$statusColors[$statusKey]?>" cx="60" cy="60" r="46"></circle><?php endforeach;?>
      </svg>
      <div class="donut-center"><strong><?=$loanTotal?></strong><span>transaksi</span></div>
    </div>
    <div class="chart-legend" aria-label="Rincian status peminjaman">
      <?php foreach($statusLabels as $statusKey=>$statusLabel):?><div class="legend-item"><span class="legend-swatch" style="--segment-color:<?=$statusColors[$statusKey]?>" aria-hidden="true"></span><span><?=$statusLabel?></span><strong><?=$loanStatuses[$statusKey]?></strong></div><?php endforeach;?>
    </div>
    <p class="chart-note">Distribusi seluruh transaksi peminjaman yang tercatat.</p>
  </div>
</section>
<?php endif;?>
<?php if(is_staff($user)):?>
<section class="panel loan-period-panel" aria-labelledby="loanPeriodTitle">
  <header><div><p class="eyebrow">TANGGAL PINJAM</p><h3 id="loanPeriodTitle">Peminjaman per periode</h3></div><a href="?page=laporan">Lihat laporan <span aria-hidden="true">→</span></a></header>
  <div class="loan-period-chart" role="list" aria-label="Jumlah transaksi peminjaman minggu, bulan, dan tahun ini">
    <?php foreach($loanPeriods as $period):?>
    <article class="loan-period-item" role="listitem">
      <div class="loan-period-heading"><div><strong><?=e($period['label'])?></strong><small><?=e($period['range'])?></small></div><span><b data-count="<?=$period['transaksi']?>"><?=number_format($period['transaksi'])?></b> transaksi</span></div>
      <div class="loan-period-track" role="img" aria-label="<?=$period['transaksi']?> transaksi, <?=$period['unit']?> unit"><span style="width:<?=$period['percent']?>%"></span></div>
      <small class="loan-period-units"><?=number_format($period['unit'])?> unit barang</small>
    </article>
    <?php endforeach;?>
  </div>
</section>
<?php endif;?>
<section class="dashboard-grid">
  <article class="panel wide">
    <header><div><p class="eyebrow"><?=is_staff($user)?'ANTREAN AKTIF':'PENGAJUAN SAYA'?></p><h3><?=is_staff($user)?'Peminjaman menunggu':'Peminjaman menunggu'?></h3></div><a href="?page=peminjaman&status=menunggu">Lihat semua <span aria-hidden="true">→</span></a></header>
    <?php if(!$pending):?><div class="empty"><span class="empty-icon" aria-hidden="true">✓</span><strong>Tidak ada antrean peminjaman</strong><small>Semua pengajuan terbaru sudah diproses.</small></div><?php else:?>
    <div class="table-wrap"><table><thead><tr><th>Peminjam</th><th>Barang</th><th>Jumlah</th><th>Rencana kembali</th><th>Status</th></tr></thead><tbody>
    <?php foreach($pending as $row):?><tr><td><b><?=e($row['nama_lengkap'])?></b></td><td><?=e($row['nama_barang'])?><small><?=e($row['kode_barang'])?></small></td><td><?=e((string)$row['jumlah'])?> unit</td><td><?=date('d M Y',strtotime($row['tgl_kembali_rencana']))?></td><td><span class="status waiting">Menunggu</span></td></tr><?php endforeach;?>
    </tbody></table></div><?php endif;?>
  </article>
  <article class="panel">
    <header><div><p class="eyebrow">PERLU DIPERHATIKAN</p><h3>Stok minimum</h3></div><span class="panel-count"><?=count($low)?></span></header>
    <?php if(!$low):?><div class="empty"><span class="empty-icon" aria-hidden="true">✓</span><strong>Stok dalam kondisi aman</strong><small>Belum ada barang dengan stok rendah.</small></div><?php else:foreach($low as $row):?><div class="stock-row"><span><?=e($row['nama_barang'])?><small><?=e($row['kode_barang'])?></small></span><strong><?=$row['stok']?><small> unit</small></strong></div><?php endforeach;endif;?>
  </article>
  <article class="panel wide">
    <header><div><p class="eyebrow">TERBARU</p><h3><?=is_staff($user)?'Aktivitas sistem':'Aktivitas saya'?></h3></div><?php if(is_staff($user)):?><a href="?page=aktivitas">Lihat log <span aria-hidden="true">→</span></a><?php endif;?></header>
    <div class="activity-list">
    <?php if(!$activity):?><div class="empty"><strong>Belum ada aktivitas</strong><small>Aktivitas terbaru akan muncul di sini.</small></div><?php else:foreach(array_slice($activity,0,5) as $row):?><div><span class="activity-dot"></span><p><b><?=e($row['aktivitas'])?></b><small><?=e($row['keterangan'])?></small></p><time><?=date('d/m H:i',strtotime($row['waktu']))?></time></div><?php endforeach;endif;?>
    </div>
  </article>
</section>
