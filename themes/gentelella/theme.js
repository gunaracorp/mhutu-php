/* ═══════════════════════════════════════════════════════════════
   MHUTU × Gentelella — PEREKAT HOST
   Dimuat SEBELUM main-v4 (module) agar listener di bawah terpasang
   lebih dulu (urutan pemasangan menentukan siapa yang jalan dulu).
   Tugas: menyelaraskan perilaku default template (yang dirancang untuk
   halaman demo statis) dengan aplikasi server mhutu.
   ═══════════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  /* 1) Form TANPA atribut action jangan di-"submit palsukan" oleh template.
        Semua form admin mhutu sudah memakai action, tapi pengaman ini menjaga
        form baru di masa depan: penanganan submit diputus di fase capture. */
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.tagName === 'FORM') { f.setAttribute('data-demo-submit', 'false'); }
  }, true);

  /* 2) Chip status mhutu bukan chip interaktif: klik tidak boleh men-toggle
        kelas .active milik JS template (akan mengubah warna status). */
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || typeof t.closest !== 'function') { return; }
    if (t.closest('.content .chip') && !t.closest('.chip-close')) { e.stopImmediatePropagation(); }
  }, false);

  /* 3) Menu pengguna template memuat "Lock screen" (mhutu belum punya kunci
        layar). Item itu disingkapkan begitu popover muncul. */
  function tidyMenu(pop) {
    if (!pop || !pop.classList || !pop.classList.contains('menu-popover')) { return; }
    pop.querySelectorAll('.menu-item').forEach(function (b) {
      if (b.textContent.trim() === 'Lock screen') { b.remove(); }
    });
  }
  function watch() {
    if (!document.body || typeof MutationObserver === 'undefined') { return; }
    new MutationObserver(function (muts) {
      muts.forEach(function (m) { m.addedNodes.forEach(tidyMenu); });
    }).observe(document.body, { childList: true });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', watch); } else { watch(); }
})();
