<?php /** MHUTU Admin — Form jamaah */ $r = $row ?? null; ?>
<div class="panel" style="max-width:760px">
  <h2><?= $r ? 'Ubah Data Jamaah' : 'Jamaah Baru' ?></h2>
  <form class="form" method="post" action="<?= e(admin_url('/jamaah/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
    <div class="form-row">
      <label>Nama lengkap (sesuai paspor)<input name="fullName" required maxlength="120" value="<?= e($r['fullName'] ?? '') ?>"></label>
      <label>Jenis kelamin
        <select name="gender">
          <?php foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $v => $lbl): ?>
            <option value="<?= $v ?>" <?= ($r['gender'] ?? '') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="form-row">
      <label>Tanggal lahir<input type="date" name="birthDate" value="<?= e($r['birthDate'] ?? '') ?>"></label>
      <label>Telepon / WA<input name="phone" inputmode="tel" value="<?= e($r['phone'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Email<input type="email" name="email" value="<?= e($r['email'] ?? '') ?>"></label>
      <label>Kontak darurat<input name="emergencyContact" value="<?= e($r['emergencyContact'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Nomor paspor (ter-mask)<input name="passportMasked" placeholder="AY123****7" value="<?= e($r['passportMasked'] ?? '') ?>"></label>
      <label>Kedaluwarsa paspor<input type="date" name="passportExpiry" value="<?= e($r['passportExpiry'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Status catatan
        <select name="recordStatus">
          <option value="aktif" <?= ($r['recordStatus'] ?? 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="arsip" <?= ($r['recordStatus'] ?? '') === 'arsip' ? 'selected' : '' ?>>Arsip</option>
        </select>
      </label>
    </div>
    <p class="hint">Prinsip privasi: nomor paspor hanya disimpan ter-mask. Dokumen lengkap masuk Vault dengan hash SHA-256 (lihat roadmap Batch 5).</p>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/jamaah')) ?>">Batal</a>
    </div>
  </form>
</div>
