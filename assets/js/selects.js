/* MHUTU — Kotak pilih yang bisa dicari (Tom Select 2 di-vendor), v3.6.0
 * ──────────────────────────────────────────────────────────────────────
 * Penyempurnaan bertahap: TANPA JavaScript <select> asli tetap berfungsi normal.
 * Aset hanya dimuat di halaman yang select-nya ditandai `data-mhutu-select`
 * (lihat admin_extra_assets() di app/helpers.php). Dipakai untuk daftar panjang:
 * jamaah, booking, akun, item, supplier, paket — bukan untuk pilihan 3–5 opsi.
 *
 * - Urutan opsi tetap dari server (sortField: $order), seluruh opsi bisa digulir (maxOptions).
 * - Nilai terpilih tetap disimpan di <select> asli → formulir dikirim seperti biasa; `required` tetap berlaku.
 * - Select yang muncul kemudian (baris formulir ditambah lewat JS) dipasang otomatis.
 */
(function () {
  'use strict';
  var TomSelect = window.TomSelect;
  if (!TomSelect) { return; } // aset gagal dimuat → select biasa tetap berfungsi

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function pasang(sel) {
    if (sel.dataset.mhutuSelectInit || sel.tagName !== 'SELECT') { return; }
    sel.dataset.mhutuSelectInit = '1';
    new TomSelect(sel, {
      allowEmptyOption: true,                  // opsi kosong "— pilih —" boleh dipilih kembali
      maxOptions: null,                         // seluruh daftar, bukan 50 pertama
      sortField: [{ field: '$order' }],        // urutan dari server dipertahankan
      searchField: ['text'],
      hideSelected: false,
      closeAfterSelect: true,
      placeholder: sel.getAttribute('placeholder') || undefined,
      render: {
        no_results: function (q) {
          return '<div class="no-results">Tidak ada yang cocok untuk "' + escapeHtml(q.input) + '"</div>';
        }
      }
    });
  }

  function pasangDalam(node) {
    if (!node || node.nodeType !== 1 || (node.closest && node.closest('.ts-wrapper'))) { return; } // buangan dropdown milik Tom Select sendiri
    if (node.matches && node.matches('select[data-mhutu-select]')) { pasang(node); }
    if (node.querySelectorAll) { node.querySelectorAll('select[data-mhutu-select]').forEach(pasang); }
  }

  document.querySelectorAll('select[data-mhutu-select]').forEach(pasang);
  if (document.body && window.MutationObserver) {
    new MutationObserver(function (mutasi) {
      mutasi.forEach(function (m) { m.addedNodes.forEach(pasangDalam); });
    }).observe(document.body, { childList: true, subtree: true });
  }
  window.mhutuSelects = { pasang: pasang };
})();
