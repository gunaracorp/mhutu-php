// tables-detectors.js — uji fungsi murni pendeteksi jenis data di assets/js/tables.js (urutan tabel daftar:
// tanggal d-m-Y & ISO, "2 Januari 2027" + Hijriah, angka gaya Indonesia). Tanpa dependensi — hanya Node bawaan.
// Dijalankan di CI (job "unit"): node tests/js/tables-detectors.js assets/js/tables.js
global.window = { DataTable: { ext: { type: { detect: [], order: {} } } } };
global.document = { querySelectorAll: function () { return []; }, body: null };
eval(require('fs').readFileSync(process.argv[2], 'utf8'));
var t = window.mhutuTables, pre = window.DataTable.ext.type.order, det = window.DataTable.ext.type.detect, gagal = 0, total = 0;
function cek(nama, hasil, harap) { total++; if (hasil !== harap) { gagal++; console.log('GAGAL', nama, '→', hasil, '(harap', harap, ')'); } }
var D = function (y, m, d) { return Date.UTC(y, m - 1, d); };
cek('tanggal d-m-Y', t.keTanggal('02-01-2027'), D(2027, 1, 2));
cek('tanggal d/m/Y + jam', t.keTanggal('2/1/2027 07:49'), D(2027, 1, 2));
cek('tanggal ISO', t.keTanggal('2027-01-02 12:05:27'), D(2027, 1, 2));
cek('29 Feb kabisat', t.keTanggal('29-02-2028'), D(2028, 2, 29));
cek('29 Feb non-kabisat', t.keTanggal('29-02-2027'), null);
cek('31 Apr tak sah', t.keTanggal('31-04-2027'), null);
cek('bulan Indonesia + Hijriah', t.keBulan('2 Januari 2027 · (24 Syakban 1448 H)'), D(2027, 1, 2));
cek('bulan Indonesia Desember', t.keBulan('31 Desember 2026'), D(2026, 12, 31));
cek('bulan Arab tak dikenal', t.keBulan('24 Syakban 1448 H'), null);
cek('Rp ribuan', t.keAngka('Rp 1.234.567'), 1234567);
cek('Rp 400', t.keAngka('Rp 400'), 400);
cek('desimal koma', t.keAngka('1.234,56'), 1234.56);
cek('persen', t.keAngka('12,5%'), 12.5);
cek('negatif', t.keAngka('-1.500'), -1500);
cek('negatif rapat', t.keAngka('-1500'), -1500);
cek('desimal tunggal', t.keAngka('1,5'), 1.5);
cek('nol', t.keAngka('0'), 0);
cek('"400 jt" bukan angka', t.keAngka('400 jt'), null);
cek('kode bukan angka', t.keAngka('MHU-2026-0001'), null);
cek('telepon ber-titik bukan angka', t.keAngka('0812.3456.7890'), null);
cek('strip bukan angka', t.keAngka('—'), null);
cek('versi 3 titik bukan angka', t.keAngka('3.10.6'), null);
cek('1.2 bukan angka (ambigu)', t.keAngka('1.2'), null);
// detektor: dikembalikan sebagai JENIS (string) bila cocok
var jenis = function (v) { for (var i = 0; i < det.length; i++) { var r = det[i](v); if (r) { return r; } } return null; };
cek('deteksi tanggal', jenis('02-01-2027'), 'mhutu-tanggal');
cek('deteksi bulan', jenis('2 Januari 2027'), 'mhutu-bulan');
cek('deteksi angka', jenis('Rp 1.234.567'), 'mhutu-angka');
cek('deteksi teks biasa', jenis('Budi Santoso'), null);
// pre-order: null → Infinity (baris tanpa nilai mengumpul di akhir, tak merusak urutan)
cek('pre tanggal nol', pre['mhutu-tanggal-pre']('02-01-2027') < pre['mhutu-tanggal-pre']('03-01-2027'), true);
cek('pre tanggal kosong', pre['mhutu-tanggal-pre']('—'), Infinity);
cek('pre angka (ribuan > satuan)', pre['mhutu-angka-pre']('Rp 1.999') > pre['mhutu-angka-pre']('Rp 2'), true);
cek('pre angka kosong', pre['mhutu-angka-pre']('—'), Infinity);
console.log(gagal === 0 ? 'OK: ' + total + ' pemeriksaan pendeteksi tables.js' : 'GAGAL: ' + gagal + ' dari ' + total + ' pemeriksaan');
process.exit(gagal === 0 ? 0 : 1);
