/* MHUTU — pelengkap tanggal Hijriah (Umm al-Qura) untuk elemen [data-hijri="YYYY-MM-DD"].
 * Elemen ditempel oleh hijri_hint() (app/helpers.php) di samping tanggal Masehi; teksnya
 * dihitung di browser lewat Intl bawaan — tanpa pustaka, tanpa permintaan jaringan.
 * Browser tanpa kalender Islam di ICU-nya (atau tanggal tak valid) → elemen dilepas:
 * tanggal Masehi tetap tampil utuh, tak ada penanda kosong.
 * Sumber kebenaran tetap tanggal Masehi (ISO) di server; ini perkiraan hitungan tabel —
 * tanggal resmi mengikuti rukyat Kemenag (dapat berbeda sehari).
 */
(function () {
  'use strict';

  var LOCALE = 'id-u-ca-islamic-umalqura-nu-latn';
  var cache = {};

  /** "10 Zulhijah 1447 H" untuk tanggal ISO — null bila tak didukung/tak valid. */
  function hijriId(isoDate) {
    if (typeof isoDate !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) { return null; }
    if (Object.prototype.hasOwnProperty.call(cache, isoDate)) { return cache[isoDate]; }
    var out = null;
    try {
      var d = new Date(isoDate + 'T00:00:00Z');
      if (!isNaN(d.getTime())) {
        var f = new Intl.DateTimeFormat(LOCALE, { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
        if (f.resolvedOptions().calendar === 'islamic-umalqura') { out = f.format(d); }
      }
    } catch (e) { out = null; }
    cache[isoDate] = out;
    return out;
  }

  /** Isi semua penanda di root (default: seluruh dokumen). Aman dipanggil ulang. */
  function fill(root) {
    var nodes = (root || document).querySelectorAll('[data-hijri]');
    for (var i = 0; i < nodes.length; i++) {
      var n = nodes[i];
      if (n.hasAttribute('data-hijri-done')) { continue; }
      var text = hijriId(n.getAttribute('data-hijri'));
      if (text === null) {
        if (n.parentNode) { n.parentNode.removeChild(n); }
        continue;
      }
      n.textContent = (n.getAttribute('data-prefix') || '') + '(' + text + ')';
      n.setAttribute('data-hijri-done', '1');
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { fill(document); });
  } else {
    fill(document);
  }
  // Untuk konten yang baru ditambahkan setelah halaman termuat (fetch lalu innerHTML dsb.):
  window.mhutuHijri = { format: hijriId, fill: fill };
})();
