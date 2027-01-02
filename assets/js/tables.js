/* MHUTU — Tabel daftar: urutkan & cari (DataTables 3 di-vendor), v3.6.0
 * ──────────────────────────────────────────────────────────────────────
 * Penyempurnaan bertahap: TANPA JavaScript tabel HTML asli tetap utuh dan terbaca.
 * Aset (CSS + dataTables.min.js) hanya dimuat di halaman yang tabelnya ditandai
 * `data-mhutu-table` (lihat admin_extra_assets() di app/helpers.php).
 *
 *   <table class="tbl" data-mhutu-table>          → urutkan + kotak cari + info (daftar lengkap)
 *   <table class="tbl" data-mhutu-table="urut">  → hanya urutkan halaman ini (daftar sudah dicari
 *                                                  dan dipaginasi server — kotak cari ganda justru membingungkan)
 *
 * Urutan awal TIDAK diubah (server tetap penentu urutan; DataTables defaultnya mengurutkan kolom 1).
 * Pengurutan/cari berlaku pada baris yang ada di halaman — paginasi tetap milik server.
 * Jenis data dikenali dari format MHUTU: tanggal dd-mm-yyyy[ hh:mm], "2 Januari 2027"
 * (lengkap dengan pelengkap Hijriah), angka gaya Indonesia (Rp 1.234.567 · 12,5% · 1.234,56).
 */
(function () {
  'use strict';
  var DataTable = window.DataTable;
  if (!DataTable) { return; } // aset gagal dimuat → tabel biasa tetap terbaca

  var BULAN = ['januari', 'februari', 'maret', 'april', 'mei', 'juni', 'juli', 'agustus', 'september', 'oktober', 'november', 'desember'];

  /** "02-01-2027 07:49" / "2/1/2027" / ISO "2027-01-02 07:49:01" → milidetik UTC; null bila bukan tanggal */
  function keTanggal(s) {
    var iso = /^\s*(\d{4})-(\d{1,2})-(\d{1,2})\b/.exec(s);
    var m = iso || /^\s*(\d{1,2})[-/](\d{1,2})[-/](\d{4})\b/.exec(s);
    if (!m) { return null; }
    var d = +(iso ? m[3] : m[1]), mo = +(iso ? m[2] : m[2]), y = +(iso ? m[1] : m[3]);
    var t = Date.UTC(y, mo - 1, d), u = new Date(t); // 31-04 / 29-02 non-kabisat / bulan 13 → Date "menormalkan" → bukan tanggal sah
    return u.getUTCFullYear() === y && u.getUTCMonth() === mo - 1 && u.getUTCDate() === d ? t : null;
  }

  /** "2 Januari 2027 · (24 Syakban 1448 H)" → milidetik UTC; null bila bukan */
  function keBulan(s) {
    var m = /^\s*(\d{1,2}) ([A-Za-z]+) (\d{4})\b/.exec(s);
    if (!m) { return null; }
    var i = BULAN.indexOf(m[2].toLowerCase());
    if (i < 0) { return null; }
    return Date.UTC(+m[3], i, +m[1]);
  }

  /** "Rp 1.234.567" · "1.234,56" · "12,5%" · "-1.500" → bilangan; null bila bukan angka */
  function keAngka(s) {
    var m = /^\s*(-?)\s*(?:Rp\s+)?(\d{1,3}(?:\.\d{3})+|\d+)(,\d+)?\s?(%?)$/.exec(s);
    if (!m) { return null; }
    var v = parseFloat(m[2].replace(/\./g, '') + (m[3] ? m[3].replace(',', '.') : ''));
    return m[1] ? -v : v;
  }

  /* Pendeteksi jenis: dicoba SEBELUM bawaan DataTables (angka "1.234" dibaca ribuan, bukan 1,234) */
  var deteksi = [
    function (d) { return keTanggal(d) !== null ? 'mhutu-tanggal' : null; },
    function (d) { return keBulan(d) !== null ? 'mhutu-bulan' : null; },
    function (d) { return keAngka(d) !== null ? 'mhutu-angka' : null; }
  ];
  for (var i = deteksi.length - 1; i >= 0; i--) { DataTable.ext.type.detect.unshift(deteksi[i]); }
  DataTable.ext.type.order['mhutu-tanggal-pre'] = function (d) { var t = keTanggal(d); return t === null ? Infinity : t; };
  DataTable.ext.type.order['mhutu-bulan-pre'] = function (d) { var t = keBulan(d); return t === null ? Infinity : t; };
  DataTable.ext.type.order['mhutu-angka-pre'] = function (d) { var t = keAngka(d); return t === null ? Infinity : t; };

  /** Tabel tanpa <thead> (baris <th> di badan tabel) → baris itu dipindah ke <thead> yang baru.
   *  <tbody> yang ada tetap dipakai — DataTables hanya membaca tbody PERTAMA, jadi jangan membuat yang baru. */
  function normalkanKepala(table) {
    if (table.tHead && table.tHead.rows.length) { return; }
    var body = table.tBodies[0];
    if (!body || !body.rows.length) { return; }
    var kepala = body.rows[0];
    var sel = Array.prototype.slice.call(kepala.cells);
    if (!sel.length || sel.some(function (c) { return c.tagName !== 'TH'; })) { return; } // bukan baris header: tabel dibiarkan biasa
    var thead = document.createElement('thead');
    thead.appendChild(kepala); // memindahkan baris keluar dari tbody
    table.insertBefore(thead, table.firstChild);
  }

  /** Kolom tanpa judul (aksi) atau berkelas .no-sort: tak bisa diurutkan/dicari */
  function aturanKolom(table) {
    var ths = Array.prototype.slice.call(table.tHead.rows[0].cells);
    return [{
      targets: ths.map(function (th, i) { return (th.textContent.trim() === '' || th.classList.contains('no-sort')) ? i : -1; })
        .filter(function (i) { return i >= 0; }),
      orderable: false,
      searchable: false
    }];
  }

  function pasang(table) {
    if (table.dataset.mhutuTableInit) { return; }
    table.dataset.mhutuTableInit = '1';
    var hanyaUrut = table.getAttribute('data-mhutu-table') === 'urut';
    normalkanKepala(table);
    if (!table.tHead || !table.tHead.rows.length) { return; } // tanpa header sama sekali: biarkan tabel biasa
    new DataTable(table, {
      paging: false,          // paginasi milik server
      lengthChange: false,
      searching: !hanyaUrut,
      ordering: true,
      order: [],              // urutan awal tetap dari server
      info: true,
      autoWidth: false,       // lebar kolom mengikuti isi tabel (idem dengan tabel HTML asli)
      searchDelay: 250,
      columnDefs: aturanKolom(table),
      language: {
        search: 'Cari:',
        searchPlaceholder: 'Cari di tabel ini…',
        info: hanyaUrut ? '_TOTAL_ baris di halaman ini' : '_TOTAL_ baris ditampilkan',
        infoFiltered: ' (disaring dari _MAX_ baris)',
        infoEmpty: 'Tidak ada baris',
        zeroRecords: 'Tidak ada baris yang cocok',
        thousands: '.',
        aria: {
          orderable: ': aktifkan untuk mengurutkan',
          orderableRemove: ': hapus pengurutan',
          orderableReverse: ': balik urutan',
          paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
      }
    });
    table.classList.add('is-dt');
  }

  document.querySelectorAll('table[data-mhutu-table]').forEach(pasang);
  window.mhutuTables = {
    pasang: pasang,
    keTanggal: keTanggal,
    keBulan: keBulan,
    keAngka: keAngka
  };
})();
