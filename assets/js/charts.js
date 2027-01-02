/* MHUTU — grafik dashboard di atas Apache ECharts (di-vendor: assets/vendor/echarts, tanpa CDN).
 * Pemuatan bertahap: data datang dari <script type="application/json"> yang dirakit server
 * (app/charts.php); tanpa ECharts / tanpa JS, grafik fallback di view tetap tampil.
 * Warna diambil dari variabel CSS tema (--ink, --gold, …) saat menggambar, lalu digambar ulang
 * saat tema berganti terang/gelap — grafik ikut tema AdminLTE, Gentelella, dan tema bawaan. */
(function () {
  'use strict';

  // warna semantik status booking → nama variabel CSS tema
  var WARNA_STATUS = { completed: 'navy', confirmed: 'ok', pending_payment: 'gold', draft: 'soft', cancelled: 'warn', other: 'soft' };

  function cssVar(el, name, fallback) {
    var v = '';
    try { v = getComputedStyle(el).getPropertyValue(name).trim(); } catch (e) {}
    return v !== '' ? v : fallback;
  }

  function palet(el) {
    return {
      ink: cssVar(el, '--ink', '#1a1410'), soft: cssVar(el, '--ink-soft', '#5b5140'), panel: cssVar(el, '--panel', '#ffffff'),
      line: cssVar(el, '--line', '#e8e2d2'), gold: cssVar(el, '--gold', '#c9a227'), gold2: cssVar(el, '--gold-2', '#e8c96a'),
      ok: cssVar(el, '--ok', '#1e7a46'), warn: cssVar(el, '--warn', '#b3261e'), info: cssVar(el, '--info', '#2f6db8'),
      navy: cssVar(el, '--navy-2', '#1b3a5b')
    };
  }

  /** "Rp 12.500.000" */
  function rpPenuh(v) {
    return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
  }
  /** "Rp 12,5 jt" / "Rp 142 jt" / "Rp 1,25 M" / "Rp 1,5 rb" — utk label sumbu */
  function rpRingkas(v) {
    var a = Math.abs(v);
    var f = function (x) { return ('' + (Math.round(x * 100) / 100)).replace('.', ','); };
    if (a >= 1e9) { return 'Rp ' + f(v / 1e9) + ' M'; }
    if (a >= 1e6) { return 'Rp ' + f(v / 1e6) + ' jt'; }
    if (a >= 1e3) { return 'Rp ' + f(v / 1e3) + ' rb'; }
    return 'Rp ' + v;
  }

  function teks(p, size) {
    return { color: p.soft, fontFamily: 'inherit', fontSize: size || 11 };
  }

  function sumbu(p) {
    return { axisLine: { lineStyle: { color: p.line } }, axisTick: { show: false }, axisLabel: Object.assign(teks(p), { hideOverlap: true }) };
  }

  function opsiTren(spec, p, ringkas) {
    var y = sumbu(p);
    y.type = 'value';
    y.axisLabel.formatter = rpRingkas;
    y.splitLine = { show: true, lineStyle: { color: p.line, opacity: 0.6 } };
    var x = sumbu(p);
    x.type = 'category';
    x.data = spec.x;
    x.boundaryGap = true;
    return {
      animationDuration: 450,
      textStyle: teks(p, 12),
      color: [p.gold, p.info],
      grid: { left: ringkas ? 6 : 12, right: ringkas ? 10 : 16, top: 40, bottom: 6, containLabel: true },
      tooltip: {
        trigger: 'axis', backgroundColor: p.panel, borderColor: p.line, textStyle: { color: p.ink, fontSize: 12.5 },
        valueFormatter: rpPenuh, axisPointer: { type: 'shadow', shadowStyle: { color: p.ink, opacity: 0.06 } }
      },
      legend: { top: 0, left: 0, itemWidth: 14, itemHeight: 10, icon: 'roundRect', textStyle: teks(p, 12) },
      xAxis: x,
      yAxis: y,
      series: [
        { name: spec.series[0].name, type: 'bar', data: spec.series[0].data, barMaxWidth: 28, itemStyle: { borderRadius: [4, 4, 0, 0] }, emphasis: { focus: 'series' } },
        { name: spec.series[1].name, type: 'line', data: spec.series[1].data, smooth: 0.2, symbolSize: 7, symbol: 'circle', lineStyle: { width: 2.5 }, emphasis: { focus: 'series' } }
      ],
      aria: { enabled: true, decal: { show: false } }
    };
  }

  function opsiDonat(spec, p, ringkas) {
    var data = spec.data.map(function (d) {
      return { name: d.name, value: d.value, itemStyle: { color: p[WARNA_STATUS[d.key] || 'soft'] } };
    });
    var total = spec.data.reduce(function (s, d) { return s + d.value; }, 0);
    return {
      animationDuration: 450,
      textStyle: teks(p, 12),
      tooltip: {
        trigger: 'item', backgroundColor: p.panel, borderColor: p.line, textStyle: { color: p.ink, fontSize: 12.5 },
        formatter: function (it) { return it.marker + ' ' + it.name + ': <b>' + it.value + '</b> (' + (total ? Math.round(it.value / total * 1000) / 10 : 0) + '%)'; }
      },
      legend: { bottom: 0, left: 'center', itemWidth: 12, itemHeight: 9, icon: 'circle', textStyle: teks(p, 12) },
      series: [{
        type: 'pie', radius: ['50%', '72%'], center: ['50%', ringkas ? '40%' : '44%'], avoidLabelOverlap: true,
        itemStyle: { borderColor: p.panel, borderWidth: 2 }, label: { color: p.ink, fontSize: 12.5, formatter: '{c}\n{b}' },
        labelLine: { lineStyle: { color: p.soft } }, data: data
      }],
      aria: { enabled: true, decal: { show: false } }
    };
  }

  function pasang(box) {
    var sumber = document.getElementById(box.dataset.mhutuChartSrc); // atribut milik MHUTU: "data-chart" dipakai bundel Gentelella utk auto-init
    if (!sumber) { return; }
    var spec;
    try { spec = JSON.parse(sumber.textContent); } catch (e) { return; }
    if (!spec || !spec.type) { return; }
    box.hidden = false; // perlu ukuran nyata utk init; bila menggambar gagal → disembunyikan lagi (fallback tetap)
    var chart = window.echarts.init(box, null, { renderer: 'canvas' });
    var gambar = function () {
      var p = palet(box);
      var ringkas = box.clientWidth > 0 && box.clientWidth < 440;
      chart.setOption(spec.type === 'donut' ? opsiDonat(spec, p, ringkas) : opsiTren(spec, p, ringkas), true);
    };
    try {
      gambar();
      box.parentElement.classList.add('is-chart');
    } catch (e) {
      box.hidden = true;
      return;
    }
    var ukur = function () { chart.resize(); };
    if (window.ResizeObserver) { new window.ResizeObserver(ukur).observe(box); } else { window.addEventListener('resize', ukur); }
    // toggle mode gelap di shell mengubah atribut <html> (data-bs-theme / data-theme) → warna variabel berubah
    if (window.MutationObserver) {
      new window.MutationObserver(gambar).observe(document.documentElement, { attributes: true, attributeFilter: ['data-bs-theme', 'data-theme', 'class', 'style'] });
    }
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    if (mq) { if (mq.addEventListener) { mq.addEventListener('change', gambar); } else if (mq.addListener) { mq.addListener(gambar); } }
  }

  function siap() {
    if (!window.echarts) { return; } // fallback SVG di view tetap tampil
    var kotak = document.querySelectorAll('[data-mhutu-chart]');
    for (var i = 0; i < kotak.length; i++) { pasang(kotak[i]); }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', siap); } else { siap(); }
})();
