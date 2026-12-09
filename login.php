<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk · ASASG</title><link rel="icon" type="image/svg+xml" href="assets/logo-asasg.svg"><link rel="stylesheet" href="assets/style.css"></head>
<body class="login-page">
<section class="login-panel">
  <div class="login-brand"><img class="brand-mark-image" src="assets/logo-asasg.svg" alt=""><div><b>ASASG</b><small>Peminjaman alat sekolah</small></div></div>
  <div class="login-copy"><p>Portal operasional</p><h1>Kelola aset,<br>lancar praktik.</h1></div>
  <div class="ledger-lines"></div>
</section>
<main class="login-form-wrap">
  <form class="login-form" method="post">
    <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
    <p class="eyebrow">AKUN SEKOLAH</p><h2>Selamat datang</h2>
    <p class="muted">Masuk untuk mengelola inventaris dan peminjaman.</p>
    <?php $flash=take_flash();if($flash):?><div class="alert <?=$flash['type']?>"><?=e($flash['message'])?></div><?php endif;?>
    <label>Username<input name="username" autocomplete="username" required autofocus></label>
    <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="button primary" type="submit">Masuk ke sistem <span>→</span></button>
  </form>
</main>
</body>
</html>
