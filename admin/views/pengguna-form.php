<?php /** MHUTU Admin — Form pengguna */ $r = $row ?? null; ?>
<div class="panel" style="max-width:640px">
  <h2><?= $r ? 'Ubah Pengguna' : 'Pengguna Baru' ?></h2>
  <form class="form" method="post" action="<?= e(admin_url('/pengguna/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
    <div class="form-row">
      <label>Nama lengkap<input name="name" required value="<?= e($r['name'] ?? '') ?>"></label>
      <label>Email (untuk login)<input type="email" name="email" required value="<?= e($r['email'] ?? '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Peran
        <select name="role">
          <?php foreach (['DIREKTUR', 'FINANCE', 'SALES', 'OPERASIONAL', 'KEPATUHAN'] as $v): ?>
            <option value="<?= $v ?>" <?= ($r['role'] ?? '') === $v ? 'selected' : '' ?>><?= $v ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Kata sandi <?= $r ? '(kosongkan bila tidak diubah)' : '(kosongkan = dibuat acak)' ?>
        <input type="password" name="pass" minlength="10" autocomplete="new-password">
      </label>
    </div>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/pengguna')) ?>">Batal</a>
    </div>
  </form>
</div>
