<section class="page-heading">
  <div><p class="eyebrow">ADMINISTRASI DATABASE</p><h2>Backup &amp; Restore</h2><p class="heading-note">Simpan cadangan database atau pulihkan dari file SQL.</p></div>
</section>
<section class="backup-grid">
  <article class="panel backup-card">
    <header><div><p class="eyebrow">CADANGAN DATA</p><h3>Unduh backup database</h3></div><span class="backup-icon" aria-hidden="true">↓</span></header>
    <div class="backup-card-body">
      <p>Unduh file SQL yang berisi tabel, data, view, function, stored procedure, trigger, dan event database.</p>
      <ul><li>Format file: <code>.sql</code></li><li>Nama file memuat waktu backup.</li><li>Simpan salinan di lokasi yang aman.</li></ul>
      <a class="button primary" href="?page=backup&amp;action=download">Unduh backup SQL</a>
    </div>
  </article>
  <article class="panel backup-card restore-card">
    <header><div><p class="eyebrow">PEMULIHAN DATA</p><h3>Restore dari file SQL</h3></div><span class="backup-icon danger" aria-hidden="true">!</span></header>
    <div class="backup-card-body">
      <div class="restore-warning" role="alert"><strong>Perhatian: restore mengganti isi database.</strong><span>Gunakan file backup yang tepercaya dan sesuai dengan database aplikasi. Data saat ini dapat tertimpa atau terhapus.</span></div>
      <form method="post" enctype="multipart/form-data" class="restore-form" data-confirm-restore>
        <input type="hidden" name="_csrf" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="restore">
        <label>File backup SQL<input type="file" name="sql_file" accept=".sql,text/plain,application/sql" required><small>Maksimal 100 MB, mengikuti batas unggah PHP pada server.</small></label>
        <label>Ketik <code>RESTORE</code> untuk melanjutkan<input type="text" name="confirm_restore" autocomplete="off" required pattern="RESTORE" placeholder="RESTORE"></label>
        <button class="button danger-button" type="submit">Pulihkan database</button>
      </form>
    </div>
  </article>
</section>
