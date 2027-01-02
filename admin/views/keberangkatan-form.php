<?php /** MHUTU Admin — Form keberangkatan */ $r = $row ?? null; ?>
<div class="panel" style="max-width:760px">
  <h2><?= $r ? 'Ubah Keberangkatan' : 'Keberangkatan Baru' ?></h2>
  <form class="form" method="post" action="<?= e(admin_url('/keberangkatan/save')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
    <div class="form-row">
      <label>Kode kloter<input name="code" required value="<?= e($r['code'] ?? '') ?>" placeholder="DEP-UMR9-0301"></label>
      <label>Paket
        <select name="packageId" required data-mhutu-select>
          <?php foreach ($pkgs as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= (int)($r['packageId'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['code']) ?> — <?= e($p['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="form-row">
      <label>Tanggal & jam berangkat<input type="datetime-local" name="departureDate" value="<?= e(date('Y-m-d\TH:i', strtotime((string)($r['departureDate'] ?? '+30 days')))) ?>"></label>
      <label>Tanggal kembali<input type="date" name="returnDate" value="<?= e($r['returnDate'] ? date('Y-m-d', strtotime((string)$r['returnDate'])) : '') ?>"></label>
    </div>
    <div class="form-row">
      <label>Kapasitas<input type="number" name="capacity" min="1" max="500" value="<?= (int)($r['capacity'] ?? 30) ?>"></label>
      <label>Sudah terisi<input type="number" name="reserved" min="0" value="<?= (int)($r['reserved'] ?? 0) ?>"></label>
      <label>Status
        <select name="status">
          <?php foreach (['draft' => 'Draft', 'open' => 'Terbuka', 'closed' => 'Ditutup', 'departed' => 'Berangkat', 'completed' => 'Selesai'] as $v => $lbl): ?>
            <option value="<?= $v ?>" <?= ($r['status'] ?? 'open') === $v ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <div style="display:flex;gap:10px">
      <button class="btn" type="submit">SIMPAN</button>
      <a class="btn btn-ghost" href="<?= e(admin_url('/keberangkatan')) ?>">Batal</a>
    </div>
  </form>
</div>
