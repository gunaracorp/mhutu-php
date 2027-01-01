<?php /** MHUTU Admin — Tampilan & Tema (v3.3.0) */
$themes = $themes ?? theme_list();
$active = $active ?? theme_active();
$defaultT = $default ?? theme_default();
$personal = $personal ?? false;
$canDefault = $can_default ?? false;
$saved = $saved ?? false;
?>
<?php if ($saved): ?><div class="alert ok">Pilihan tema tersimpan. Perubahan langsung terlihat di seluruh panel admin.</div><?php endif; ?>
<?php if ($personal): ?>
  <div class="alert warn">
    Anda memakai tema pribadi <strong><?= e($themes[$active]['name'] ?? $active) ?></strong> untuk sesi login ini
    (default sistem: <strong><?= e($themes[$defaultT]['name'] ?? $defaultT) ?></strong>).
    Bila tampilan terasa rusak, selalu aman membuka <code class="nw"><?= e(admin_url('/?theme=mhutu')) ?></code>.
  </div>
<?php endif; ?>

<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
<?php foreach ($themes as $id => $t): $on = $id === $active; $pv = $t['preview']; ?>
  <div class="kpi<?= $on ? ' gold' : '' ?>" style="display:flex;flex-direction:column;gap:10px">
    <div style="border:1px solid var(--line);border-radius:10px;overflow:hidden;height:70px;display:flex;background:<?= e($pv['bg']) ?>" aria-hidden="true">
      <div style="width:28%;background:<?= e($pv['sidebar']) ?>;padding:9px;display:flex;flex-direction:column;gap:4px">
        <span style="height:5px;border-radius:2px;background:<?= e($pv['accent']) ?>;width:60%;display:block"></span>
        <span style="height:3px;border-radius:2px;background:rgba(255,255,255,.28);width:82%;display:block"></span>
        <span style="height:3px;border-radius:2px;background:rgba(255,255,255,.28);width:66%;display:block"></span>
        <span style="height:3px;border-radius:2px;background:rgba(255,255,255,.14);width:74%;display:block"></span>
      </div>
      <div style="flex:1;padding:9px;display:flex;flex-direction:column;gap:6px;justify-content:center">
        <span style="height:7px;width:38%;background:rgba(0,0,0,.14);border-radius:3px;display:block"></span>
        <span style="height:26px;background:rgba(255,255,255,.9);border:1px solid rgba(0,0,0,.08);border-left:3px solid <?= e($pv['accent']) ?>;border-radius:5px;display:block"></span>
      </div>
    </div>
    <div>
      <div class="kpi-l"><?= e($t['name']) ?>
        <?php if ($on): ?> <span class="chip ok">AKTIF</span><?php endif; ?>
        <?php if ($id === $defaultT): ?> <span class="chip gold">DEFAULT</span><?php endif; ?>
      </div>
      <div class="kpi-s" style="margin-top:6px"><?= e($t['desc']) ?></div>
    </div>
    <div class="hint">
      v<?= e($t['version']) ?> · <?= e($t['license']) ?>
      <?php if ($t['vendor']): ?> · <?= e(implode(', ', array_map(static fn($k, $v) => $k . ' ' . $v, array_keys($t['vendor']), $t['vendor']))) ?><?php endif; ?>
      <?php if (!empty($t['source'])): ?> · <a href="<?= e($t['source']) ?>" target="_blank" rel="noopener">sumber</a><?php endif; ?>
    </div>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
      <?php foreach ($t['supports'] as $s): ?><span class="chip gray"><?= e($s) ?></span><?php endforeach; ?>
    </div>
    <?php if (!$on): ?>
      <div><a class="btn btn-sm btn-ghost" href="<?= e(admin_url('/tema?theme=' . $id)) ?>">Pratinjau</a></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Terapkan Tema</h2>
    <form method="post" action="<?= e(admin_url('/tema/pilih')) ?>" class="form">
      <?= csrf_field() ?>
      <label>Pilih tema
        <select name="theme" required>
          <?php foreach ($themes as $id => $t): ?>
            <option value="<?= e($id) ?>" <?= $id === $active ? 'selected' : '' ?>><?= e($t['name']) ?> — v<?= e($t['version']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Berlaku untuk
        <select name="scope">
          <option value="me">Hanya saya (sampai logout / diganti)</option>
          <?php if ($canDefault): ?><option value="all">SEMUA ADMIN — jadi default sistem (DIREKTUR)</option><?php endif; ?>
        </select>
      </label>
      <?php if (!$canDefault): ?><p class="hint">Mengubah default untuk semua admin hanya untuk role <strong>DIREKTUR</strong>. Anda: <strong><?= e($_SESSION['admin_role'] ?? '') ?></strong>.</p><?php endif; ?>
      <div><button class="btn" type="submit">SIMPAN PILIHAN</button></div>
    </form>
  </div>
  <div class="panel">
    <h2>Cara Kerja &amp; Pemulihan</h2>
    <dl class="fact-list">
      <div><dt>Tema aktif sekarang</dt><dd><?= e($themes[$active]['name'] ?? $active) ?></dd></div>
      <div><dt>Default sistem</dt><dd><?= e($themes[$defaultT]['name'] ?? $defaultT) ?></dd></div>
      <div><dt>Jumlah tema terpasang</dt><dd><?= count($themes) ?></dd></div>
      <div><dt>Folder tema</dt><dd class="mono">themes/&lt;id&gt;/</dd></div>
    </dl>
    <p class="hint" style="margin-top:12px">
      Urutan prioritas: <strong>?theme=</strong> (pratinjau sesi) → pilihan pribadi → default sistem → tema bawaan.
      Tema dengan aset hilang otomatis jatuh ke tema bawaan — panel tidak pernah blank.
    </p>
    <p class="hint">Jalur pemulihan: buka <code class="nw"><?= e(admin_url('/?theme=mhutu')) ?></code>. Mengganti tema tercatat di audit trail.</p>
    <?php if ($personal): ?>
      <form method="post" action="<?= e(admin_url('/tema/reset')) ?>" style="margin-top:12px">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-ghost" type="submit">IKUTI DEFAULT SISTEM</button>
      </form>
    <?php endif; ?>
  </div>
</div>
