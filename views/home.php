<?php /** MHUTU — Beranda: landing animasi penuh */ ?>
<!-- ═══════ HERO ANIMASI ═══════ -->
<section class="hero">
  <div class="hero-bg" aria-hidden="true">
    <span class="star s1"></span><span class="star s2"></span><span class="star s3"></span><span class="star s4"></span>
    <span class="star s5"></span><span class="star s6"></span><span class="star s7"></span><span class="star s8"></span>
    <span class="glow g1"></span><span class="glow g2"></span><span class="glow g3"></span>
    <div class="kaaba-float" aria-hidden="true">
      <svg viewBox="0 0 120 120" width="150" height="150" fill="none">
        <path d="M60 8 14 30v52l46 22 46-22V30L60 8z" fill="#0b0b0b" stroke="#c9a227" stroke-width="2"/>
        <path d="M14 30 60 52l46-22M60 52v52" stroke="#e8c96a" stroke-width="2"/>
        <rect x="50" y="58" width="20" height="14" fill="#c9a227" opacity=".9"/>
        <path d="M60 8 14 30v52l46 22 46-22V30L60 8z" fill="url(#gk)" opacity=".18"/>
        <defs><linearGradient id="gk" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#e8c96a"/><stop offset="1" stop-color="#0b0b0b"/></linearGradient></defs>
      </svg>
    </div>
  </div>
  <div class="container hero-inner">
    <p class="hero-eyebrow reveal"><?= e(t('hero_eyebrow')) ?></p>
    <h1 class="hero-title reveal d1">
      <?= e(t('hero_title')) ?>
      <span class="grad-text" data-typewriter='<?= e(json_encode([t('hero_rot_1'), t('hero_rot_2'), t('hero_rot_3')], JSON_UNESCAPED_UNICODE)) ?>'></span>
    </h1>
    <p class="hero-sub reveal d2"><?= e(t('hero_sub')) ?></p>
    <div class="hero-cta reveal d3">
      <a class="btn btn-lg" href="<?= e(u('/paket')) ?>"><?= e(t('cta_packages')) ?> <?= icon_svg('plane', 'ic-inline') ?></a>
      <a class="btn btn-lg btn-ghost" href="<?= e(u('/portal')) ?>"><?= e(t('cta_portal')) ?> <?= icon_svg('eye', 'ic-inline') ?></a>
    </div>
    <div class="hero-stats reveal d4">
      <?php
      $stats = [
        ['n' => (int)setting('stat_pilgrims'), 'suffix' => '+', 'label' => t('stat_pilgrims')],
        ['n' => (int)setting('stat_agents'), 'suffix' => '', 'label' => t('stat_agents')],
        ['n' => (int)setting('stat_packages'), 'suffix' => '+', 'label' => t('stat_packages')],
        ['n' => 100, 'suffix' => '%', 'label' => t('stat_audit')],
      ];
      foreach ($stats as $st): ?>
        <div class="stat">
          <span class="stat-n" data-count="<?= (int)$st['n'] ?>" data-suffix="<?= e($st['suffix']) ?>">0</span>
          <span class="stat-l"><?= e($st['label']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="hero-wave" aria-hidden="true"><svg viewBox="0 0 1440 90" preserveAspectRatio="none"><path d="M0,60 C240,90 480,10 720,35 C960,60 1200,80 1440,40 L1440,90 L0,90 Z" fill="#faf6ee"/></svg></div>
</section>

<!-- ═══════ LEGAL & EKOSISTEM (PT MHUTU GLOBAL SISTEM · MoU muhdin.id · arofahajj.com) ═══════ -->
<section style="border-top:1px solid rgba(13,27,42,.08);border-bottom:1px solid rgba(13,27,42,.08);background:#fffaf0" aria-label="Legalitas dan ekosistem">
  <div class="container" style="display:flex;flex-wrap:wrap;gap:10px 30px;align-items:center;justify-content:center;padding:18px 0">
    <span style="display:inline-flex;align-items:center;gap:8px;font-weight:800;color:#0d1b2a"><?= icon_svg('bank', 'ic-mini') ?> <?= e(setting('legal_entity', 'PT MHUTU GLOBAL SISTEM')) ?></span>
    <span style="display:inline-flex;align-items:center;gap:8px;color:#5a6a7a;font-size:14px"><?= icon_svg('users', 'ic-mini') ?> MoU resmi <?= e(setting('mou_partner', 'muhdin.id')) ?> — fasilitasi anggota hulu ke hilir</span>
    <span style="display:inline-flex;align-items:center;gap:8px;color:#5a6a7a;font-size:14px"><?= icon_svg('plane', 'ic-mini') ?> Sistem untuk <?= e(setting('partner_arofah', 'arofahajj.com')) ?></span>
    <span style="display:inline-flex;align-items:center;gap:8px;color:#5a6a7a;font-size:14px"><?= icon_svg('shield', 'ic-mini') ?> MHUTU — Manajemen Haji dan Umrah Terpadu</span>
  </div>
</section>

<!-- ═══════ KEUNGGULAN (3 pilar pembeda) ═══════ -->
<section class="section">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('why_eyebrow')) ?></p>
    <h2 class="section-title reveal"><?= e(t('why_title')) ?></h2>
    <div class="grid-3">
      <div class="card-feature reveal">
        <div class="card-ic"><?= icon_svg('shield') ?></div>
        <h3><?= e(t('why_1_title')) ?></h3>
        <p><?= e(t('why_1_desc')) ?></p>
        <ul class="mini-list">
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_1_p1')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_1_p2')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_1_p3')) ?></li>
        </ul>
      </div>
      <div class="card-feature reveal d1">
        <div class="card-ic"><?= icon_svg('bank') ?></div>
        <h3><?= e(t('why_2_title')) ?></h3>
        <p><?= e(t('why_2_desc')) ?></p>
        <ul class="mini-list">
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_2_p1')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_2_p2')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_2_p3')) ?></li>
        </ul>
      </div>
      <div class="card-feature reveal d2">
        <div class="card-ic"><?= icon_svg('scale') ?></div>
        <h3><?= e(t('why_3_title')) ?></h3>
        <p><?= e(t('why_3_desc')) ?></p>
        <ul class="mini-list">
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_3_p1')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_3_p2')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('why_3_p3')) ?></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- ═══════ FITUR MODUL (16 modul) ═══════ -->
<section class="section section-alt">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('modules_eyebrow')) ?></p>
    <h2 class="section-title reveal"><?= e(t('modules_title')) ?></h2>
    <p class="section-sub reveal"><?= e(t('modules_sub')) ?></p>
    <div class="module-grid">
      <?php
      $modules = [
        ['users', 'mod_jamaah'], ['plane', 'mod_paket'], ['kaaba', 'mod_kloter'], ['book', 'mod_manasik'],
        ['wallet', 'mod_keuangan'], ['chart', 'mod_laporan'], ['doc', 'mod_dokumen'], ['shield', 'mod_kepatuhan'],
        ['refresh', 'mod_komisi'], ['check', 'mod_readiness'], ['eye', 'mod_portal'], ['pin', 'mod_rooming'],
        ['lock', 'mod_mfa'], ['mail', 'mod_notifikasi'], ['moon', 'mod_multibahasa'], ['sun', 'mod_saas'],
      ];
      foreach ($modules as $i => [$icon, $key]): ?>
        <div class="module reveal <?= 'm' . ($i % 6) ?>">
          <span class="module-ic"><?= icon_svg($icon) ?></span>
          <span class="module-name"><?= e(t($key)) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════ PAKET PILIHAN ═══════ -->
<section class="section">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('pkgs_eyebrow')) ?></p>
    <h2 class="section-title reveal"><?= e(t('pkgs_title')) ?></h2>
    <div class="grid-4">
      <?php foreach (($packages ?? []) as $p): ?>
        <a class="card-pkg reveal" href="<?= e(u('/paket/' . $p['slug'])) ?>">
          <span class="pkg-badge"><?= e(str_replace('_', ' ', strtoupper((string)$p['type']))) ?></span>
          <span class="pkg-days"><?= icon_svg('clock', 'ic-mini') ?> <?= (int)$p['durationDays'] ?> <?= e(t('days')) ?></span>
          <h3><?= e(tf($p, 'name')) ?></h3>
          <p class="pkg-desc"><?= e(excerpt_of(tf($p, 'description'), 90)) ?></p>
          <span class="pkg-price"><?= e(money((int)$p['publishedPriceAmount'])) ?></span>
          <span class="pkg-more"><?= e(t('see_detail')) ?> →</span>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="center"><a class="btn btn-outline btn-lg" href="<?= e(u('/paket')) ?>"><?= e(t('cta_all_packages')) ?></a></p>
  </div>
</section>

<!-- ═══════ ALUR DIGITAL (4 langkah) ═══════ -->
<section class="section section-alt">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('flow_eyebrow')) ?></p>
    <h2 class="section-title reveal"><?= e(t('flow_title')) ?></h2>
    <div class="flow">
      <?php $steps = ['flow_1', 'flow_2', 'flow_3', 'flow_4'];
      foreach ($steps as $i => $k): ?>
        <div class="flow-step reveal <?= 'd' . $i ?>">
          <span class="flow-n"><?= $i + 1 ?></span>
          <h3><?= e(t($k . '_t')) ?></h3>
          <p><?= e(t($k . '_d')) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════ TESTIMONI ═══════ -->
<section class="section">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('testi_eyebrow')) ?></p>
    <h2 class="section-title reveal"><?= e(t('testi_title')) ?></h2>
    <div class="grid-3">
      <?php foreach (all_testimonials() as $i => $tm): ?>
        <figure class="card-testi reveal <?= 'd' . ($i % 3) ?>">
          <div class="testi-stars"><?= str_repeat('★', (int)($tm['rating'] ?? 5)) ?></div>
          <blockquote><?= e($tm['text_id'] ?? $tm['text'] ?? '') ?></blockquote>
          <figcaption><?= e($tm['name'] ?? '') ?> · <?= e($tm['role'] ?? '') ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ═══════ HARGA SaaS ═══════ -->
<section class="section section-dark pricing">
  <div class="container">
    <p class="section-eyebrow reveal"><?= e(t('price_eyebrow')) ?></p>
    <h2 class="section-title reveal"><?= e(t('price_title')) ?></h2>
    <p class="section-sub reveal"><?= e(t('price_sub')) ?></p>
    <div class="grid-3">
      <div class="price-card reveal">
        <h3>Basic</h3>
        <span class="price-num">Rp 499rb<span class="price-per">/bln</span></span>
        <ul>
          <li><?= icon_svg('check', 'ic-mini') ?> 5 pengguna · 100 booking/bln</li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_core')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_portal')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> Dukungan email</li>
        </ul>
        <a class="btn btn-outline" href="<?= e(u('/kontak')) ?>"><?= e(t('cta_demo')) ?></a>
      </div>
      <div class="price-card featured reveal d1">
        <span class="price-tag"><?= e(t('price_popular')) ?></span>
        <h3>Pro</h3>
        <span class="price-num">Rp 1,49jt<span class="price-per">/bln</span></span>
        <ul>
          <li><?= icon_svg('check', 'ic-mini') ?> 25 pengguna · 1.000 booking/bln</li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_core')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_agent')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_inventory')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> Dukungan WhatsApp prioritas</li>
        </ul>
        <a class="btn" href="<?= e(u('/kontak')) ?>"><?= e(t('cta_demo')) ?></a>
      </div>
      <div class="price-card reveal d2">
        <h3>Enterprise</h3>
        <span class="price-num">Rp 3,99jt<span class="price-per">/bln</span></span>
        <ul>
          <li><?= icon_svg('check', 'ic-mini') ?> Pengguna &amp; booking tak terbatas</li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_all')) ?></li>
          <li><?= icon_svg('check', 'ic-multi') ?> <?= e(t('price_saas_multi')) ?></li>
          <li><?= icon_svg('check', 'ic-mini') ?> <?= e(t('price_slack')) ?></li>
        </ul>
        <a class="btn btn-outline" href="<?= e(u('/kontak')) ?>"><?= e(t('cta_contact')) ?></a>
      </div>
    </div>
  </div>
</section>

<!-- ═══════ CTA AKHIR ═══════ -->
<section class="section cta-final">
  <div class="container center">
    <h2 class="reveal"><?= e(t('cta_final_title')) ?></h2>
    <p class="reveal d1"><?= e(t('cta_final_sub')) ?></p>
    <div class="hero-cta reveal d2">
      <a class="btn btn-lg" href="<?= e(u('/kontak')) ?>"><?= e(t('cta_contact')) ?></a>
      <a class="btn btn-lg btn-ghost" href="<?= e(wa_link(setting('wa_number'), t('wa_greeting'), true)) ?>" target="_blank" rel="noopener">WhatsApp <?= icon_svg('phone', 'ic-inline') ?></a>
    </div>
  </div>
</section>
