<?php /** MHUTU Admin — Form paket */ $r = $row ?? null; ?>
<div class="panel" style="max-width:860px">
  <h2><?= $r ? 'Ubah Paket' : 'Paket Baru' ?></h2>
  <form class="form" method="post" action="<?= e(admin_url('/paket/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
    <div class="form-row">
      <label>Kode paket<input name="code" required value="<?= e($r['code'] ?? '') ?>" placeholder="UMR-9D-A"></label>
      <label>Tipe
        <select name="type">
          <?php foreach (['umrah', 'umrah_plus', 'umrah_vip', 'haji_khusus'] as $v): ?>
            <option value="<?= $v ?>" <?= ($r['type'] ?? '') === $v ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $v)) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="form-row">
      <label>Nama (ID)<input name="name" required value="<?= e($r['name'] ?? '') ?>"></label>
      <label>Nama (EN)<input name="name_en" value="<?= e($r['name_en'] ?? '') ?>"></label>
      <label>Nama (AR)<input name="name_ar" dir="rtl" value="<?= e($r['name_ar'] ?? '') ?>"></label>
    </div>
    <label>Deskripsi (ID)<textarea name="description" rows="4"><?= e($r['description'] ?? '') ?></textarea></label>
    <div class="form-row">
      <label>Durasi (hari)<input type="number" name="durationDays" min="1" max="90" value="<?= (int)($r['durationDays'] ?? 9) ?>"></label>
      <label>Harga terpublikasi (Rp)<input name="price" inputmode="numeric" value="<?= e(money_plain((int)($r['publishedPriceAmount'] ?? 0))) ?>"></label>
    </div>
    <div class="form-row">
      <label>Hotel Makkah<input name="hotelMakkah" value="<?= e($r['hotelMakkah'] ?? '') ?>"></label>
      <label>Hotel Madinah<input name="hotelMadinah" value="<?= e($r['hotelMadinah'] ?? '') ?>"></label>
      <label>Maskapai<input name="airline" value="<?= e($r['airline'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Slug URL<input name="slug" value="<?= e($r['slug'] ?? '') ?>" placeholder="otomatis bila kosong"></label>
      <label>Status
        <select name="status">
          <?php foreach (['draft' => 'Draft', 'published' => 'Terpublikasi', 'archived' => 'Arsip'] as $v => $lbl): ?>
            <option value="<?= $v ?>" <?= ($r['status'] ?? '') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/paket')) ?>">Batal</a>
    </div>
  </form>
</div>
