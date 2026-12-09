<section class="page-heading">
  <div><p class="eyebrow">KELOLA ASET</p><h2>Inventaris barang</h2></div>
  <div class="page-actions">
    <button class="button secondary scan-trigger" type="button" data-dialog="scanDialog" aria-haspopup="dialog"><span aria-hidden="true">▣</span> Scan barcode</button>
    <?php if(is_staff($user)):?><button class="button primary" type="button" data-dialog="itemDialog" data-new-item>+ Tambah barang</button><?php endif;?>
  </div>
</section>
<form class="toolbar" method="get">
  <input type="hidden" name="page" value="barang"><label class="search"><span>⌕</span><input name="q" value="<?=e($search)?>" placeholder="Cari nama, kode, atau barcode"></label>
  <select name="kategori"><option value="0">Semua kategori</option><?php foreach($categories as $cat):?><option value="<?=$cat['id_kategori']?>" <?=$categoryFilter==$cat['id_kategori']?'selected':''?>><?=e($cat['nama_kategori'])?></option><?php endforeach;?></select>
  <button class="button secondary" type="submit">Cari</button>
</form>
<?php if($search!==''):?><div class="search-result-note" role="status"><strong><?=count($items)?'Barang ditemukan':'Tidak ada hasil'?></strong><span>Pencarian: “<?=e($search)?>”</span></div><?php endif;?>
<section class="panel">
  <div class="table-wrap inventory-wrap"><table class="inventory-table"><thead><tr><th>Kode / barcode</th><th>Nama barang</th><th>Kategori</th><th>Kondisi</th><th>Stok</th><?php if(is_staff($user)):?><th>Aksi</th><?php endif;?></tr></thead><tbody>
  <?php if(!$items):?><tr class="empty-row"><td colspan="<?=is_staff($user)?6:5?>" class="empty">Tidak ada barang ditemukan.</td></tr><?php endif;?>
  <?php foreach($items as $item):?><tr class="inventory-row">
    <td data-label="Kode / barcode"><b><?=e($item['kode_barang'])?></b><small><?=e($item['barcode'])?></small></td>
    <td data-label="Nama barang"><div class="item-cell"><?php if(!empty($item['gambar'])):?><img class="item-photo" src="<?=e($item['gambar'])?>" alt="Foto <?=e($item['nama_barang'])?>" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><?php endif;?><span class="item-photo-placeholder" <?=!empty($item['gambar'])?'hidden':''?> aria-hidden="true">▧</span><span class="item-name-text"><?=e($item['nama_barang'])?></span></div></td>
    <td data-label="Kategori"><?=e($item['nama_kategori'])?></td>
    <td data-label="Kondisi"><span class="condition <?=str_replace(' ','-',$item['kondisi'])?>"><?=e(ucfirst($item['kondisi']))?></span></td>
    <td data-label="Stok"><strong><?=$item['stok']?></strong> unit</td>
    <?php if(is_staff($user)):?><td data-label="Aksi" class="row-actions"><button type="button" data-edit='<?=e(json_encode($item,JSON_UNESCAPED_UNICODE))?>'>Edit</button><button type="button" class="label-print" data-label='<?=e(json_encode(['barcode'=>$item['barcode'],'name'=>$item['nama_barang'],'code'=>$item['kode_barang'],'category'=>$item['nama_kategori'],'stock'=>$item['stok']],JSON_UNESCAPED_UNICODE))?>'>Cetak label</button></td><?php endif;?>
  </tr><?php endforeach;?>
  </tbody></table></div>
</section>
<dialog id="scanDialog" aria-labelledby="scanDialogTitle">
  <div class="scan-dialog-shell">
    <header>
      <div><p class="eyebrow">PENCARIAN CEPAT</p><h3 id="scanDialogTitle">Scan barcode</h3></div>
      <button type="button" class="dialog-close" data-close-scan aria-label="Tutup dialog pemindai">×</button>
    </header>
    <div class="scan-dialog-body">
      <p class="scan-help">Arahkan kamera atau gunakan pemindai USB/gunakan input manual.</p>
      <div class="camera-stage" id="cameraStage">
        <video id="barcodeVideo" muted playsinline aria-label="Pratinjau kamera pemindai" hidden></video>
        <div class="camera-placeholder" id="cameraPlaceholder" aria-hidden="true"><span>▣</span><small>Pratinjau kamera belum aktif</small></div>
      </div>
      <div class="camera-actions">
        <button type="button" class="button primary" id="startCamera">Mulai kamera</button>
        <button type="button" class="button secondary" id="stopCamera" hidden>Stop kamera</button>
      </div>
      <p class="scan-status" id="scanStatus" role="status" aria-live="polite">Siap memindai. Masukkan kode lalu tekan Enter.</p>
      <form id="scannerSearchForm" method="get" class="scanner-search">
        <input type="hidden" name="page" value="barang">
        <label for="scannerInput">Kode barcode</label>
        <div class="scanner-input-row">
          <input id="scannerInput" name="q" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Contoh: BRG-005-03" aria-describedby="scannerHint">
          <button class="button primary" type="submit">Cari</button>
        </div>
        <small id="scannerHint">Pemindai keyboard-wedge akan mengirim kode lalu Enter.</small>
      </form>
    </div>
  </div>
</dialog>
<?php if(is_staff($user)):?>
<dialog id="labelDialog" aria-labelledby="labelDialogTitle">
  <div class="label-dialog-shell">
    <header><div><p class="eyebrow">PRA-TINJAU LABEL</p><h3 id="labelDialogTitle">Label inventaris</h3><p class="label-batch-count" id="labelBatchCount" aria-live="polite"></p></div><button type="button" class="dialog-close" data-close aria-label="Tutup pratinjau">×</button></header>
    <div class="label-preview" id="labelPreview">
      <div class="label-collection" id="labelCollection"></div>
      <p class="label-batch-error" id="labelBatchError" role="alert" hidden></p>
    </div>
    <template id="barcodeLabelTemplate">
      <article class="barcode-label" aria-label="Label barcode barang">
        <div class="label-brand"><span>ASASG</span><small>LABEL INVENTARIS</small></div>
        <div class="label-item-name" data-label-name></div>
        <canvas class="barcode-canvas" width="620" height="150" role="img" aria-label="Barcode Code 39"></canvas>
        <div class="label-meta"><span data-label-unit></span><span data-label-category></span></div>
      </article>
    </template>
    <footer><button type="button" class="button secondary" data-close>Batal</button><button type="button" class="button primary" id="printLabel">Cetak label</button></footer>
  </div>
</dialog>
<dialog id="itemDialog"><form method="post" enctype="multipart/form-data" class="dialog-form" id="itemForm"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id_barang" id="itemId">
<header><div><p class="eyebrow">DATA BARANG</p><h3 id="itemDialogTitle">Tambah barang</h3></div><button type="button" class="dialog-close" data-close>×</button></header>
<div class="form-grid"><label>Nama barang<input name="nama_barang" id="itemName" required></label><label>Kode barang<input name="kode_barang" id="itemCode" required></label><label>Barcode<input name="barcode" id="itemBarcode" placeholder="Kosongkan = kode barang"></label><label>Kategori<select name="id_kategori" id="itemCategory"><?php foreach($categories as $cat):?><option value="<?=$cat['id_kategori']?>"><?=e($cat['nama_kategori'])?></option><?php endforeach;?></select></label><label>Stok<input type="number" min="0" name="stok" id="itemStock" value="0" required></label><label>Kondisi<select name="kondisi" id="itemCondition"><option>baik</option><option>rusak ringan</option><option>rusak berat</option></select></label><label class="full image-upload-field">Foto barang<div class="image-preview-box"><img id="itemImagePreview" alt="Pratinjau foto barang" hidden><span id="itemImagePlaceholder">Belum ada foto</span></div><input type="file" name="gambar" id="itemImage" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WebP · Maksimal 5 MB. Kosongkan jika ingin memakai foto sebelumnya.</small></label><label class="full">Keterangan<textarea name="keterangan" id="itemNote"></textarea></label></div>
<footer><button type="button" class="button secondary" data-close>Batal</button><button class="button primary" type="submit">Simpan barang</button></footer></form></dialog>
<?php endif;?>
