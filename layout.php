<?php
$flash=take_flash();
$titles=['dashboard'=>'Ringkasan','barang'=>'Inventaris','kategori'=>'Kategori','peminjaman'=>'Peminjaman','pengembalian'=>'Pengembalian','pengguna'=>'Pengguna','laporan'=>'Laporan','aktivitas'=>'Aktivitas','backup'=>'Backup & Restore'];
$nav=['dashboard'=>'Ringkasan','barang'=>'Inventaris','peminjaman'=>'Peminjaman'];
if(is_staff($user)){$nav['pengembalian']='Pengembalian';$nav['kategori']='Kategori';$nav['laporan']='Laporan';$nav['aktivitas']='Aktivitas';}
if($user['role']==='admin'){$nav['pengguna']='Pengguna';$nav['backup']='Backup & Restore';}
$navIcons=['dashboard'=>'⌂','barang'=>'▦','peminjaman'=>'↗','pengembalian'=>'↙','kategori'=>'▤','laporan'=>'▥','aktivitas'=>'◷','pengguna'=>'♙'];
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($titles[$page]??'Sistem')?> · ASASG</title>
<link rel="icon" type="image/svg+xml" href="assets/logo-asasg.svg">
<link rel="stylesheet" href="assets/style.css?v=<?=filemtime(__DIR__.'/../assets/style.css')?>">
</head>
<body class="app-body">
<aside class="sidebar" id="appSidebar">
  <a class="brand" href="?page=dashboard"><img class="brand-mark-image" src="assets/logo-asasg.svg" alt=""><span><b>ASASG</b><small>Alat Sekolah</small></span></a>
  <p class="nav-caption">MENU UTAMA</p>
  <nav class="nav" aria-label="Navigasi utama">
  <?php foreach($nav as $key=>$label): ?>
    <a class="<?=$page==$key?'active':''?>" href="?page=<?=$key?>" <?=$page==$key?'aria-current="page"':''?>>
      <span class="nav-icon" aria-hidden="true"><?=$navIcons[$key]??'DB'?></span><span><?=$label?></span>
    </a>
  <?php endforeach;?>
  </nav>
  <div class="sidebar-foot"><span class="status-dot"></span><span><b>Sistem operasional</b><small>SMK PGRI 2 Ponorogo</small></span></div>
</aside>
<button class="sidebar-scrim" type="button" aria-label="Tutup navigasi"></button>
<div class="shell">
  <header class="topbar">
    <button class="menu-button" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="appSidebar">☰</button>
    <div class="topbar-title"><p>SMK PGRI 2 PONOROGO</p><h1><?=e($titles[$page]??'Sistem')?></h1></div>
    <div class="account">
      <span class="avatar"><?=e(substr($user['nama_lengkap'],0,1))?></span>
      <div><b><?=e($user['nama_lengkap'])?></b><small><?=e(ucfirst($user['role']))?></small></div>
      <a class="logout" href="?page=logout" title="Keluar dari akun"><span aria-hidden="true">↗</span><span>Keluar</span></a>
    </div>
  </header>
  <main class="main" id="mainContent">
    <?php if($flash): ?><div class="alert <?=$flash['type']?>" role="status"><?=e($flash['message'])?></div><?php endif;?>
    <?php require __DIR__.'/'.$content.'.php'; ?>
  </main>
</div>
<script src="assets/app.js?v=<?=filemtime(__DIR__.'/../assets/app.js')?>"></script>
</body>
</html>
