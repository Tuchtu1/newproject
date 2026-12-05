/* Energy charts — one axis each, fixed colours per category (never cycled) */
(function () {
  const { axis, noGrid, nf } = Charts.util;
  const pctTick = (c) => ({ color: c.text2, callback: (v) => v + "%" });
  const subLabel = (s) => "ม." + s.moo + " " + s.name.replace(/^บ้าน/, "");

  // 100% stacked horizontal bars per subvillage
  const stacked100 = (d, c, keys, labels, colors, totalOf, unit) => {
    const rows = d.sub;
    const tot = rows.map((s) => totalOf(s) || 1);
    return {
      type: "bar",
      data: {
        labels: rows.map(subLabel),
        datasets: keys.map((k, i) => ({
          label: labels[i],
          data: rows.map((s, j) => +(s[k] / tot[j] * 100).toFixed(1)),
          raw: rows.map((s) => s[k]),
          backgroundColor: colors[i], borderColor: c.surface, borderWidth: { right: 2 }, borderRadius: 0, barPercentage: 0.78, categoryPercentage: 0.9,
        })),
      },
      options: {
        indexAxis: "y",
        interaction: { mode: "index", intersect: false },
        plugins: {
          tooltip: {
            callbacks: {
              title: (it) => it[0].label + " (" + nf(tot[it[0].dataIndex]) + " " + unit + ")",
              label: (i) => i.dataset.label + ": " + nf(i.dataset.raw[i.dataIndex]) + " " + unit + " (" + i.raw + "%)",
            },
          },
        },
        scales: { x: axis(c, { stacked: true, max: 100, ticks: pctTick(c) }), y: noGrid(c, { stacked: true, ticks: { color: c.text, font: { size: 11 } } }) },
      },
    };
  };

  Charts.extend({
    enSource(d, c) {
      const cfg = stacked100(d, c, ["solar_home", "microgrid", "none"], ["โซลาร์เซลล์ครัวเรือน", "ไมโครกริดชุมชน", "ไม่มีไฟฟ้า"], [c.s4, c.s1, c.s8], (s) => s.hh, "ครัวเรือน");
      cfg.$meta = "ครัวเรือน · n = " + nf(d.kpi.hh);
      return cfg;
    },
    enStatus(d, c) {
      const cfg = stacked100(d, c, ["working", "partial", "broken"], ["ใช้งานได้ดี", "ใช้ได้บางส่วน", "ชำรุด/ใช้ไม่ได้"], [c.s3, c.s4, c.s8], (s) => s.working + s.partial + s.broken, "หลัง");
      cfg.$meta = "บ้านที่มีระบบ · n = " + nf(d.kpi.with_sys);
      return cfg;
    },
    enHours(d, c) {
      const keys = Object.keys(d.hist);
      const tot = keys.reduce((s, k) => s + d.hist[k], 0) || 1;
      return {
        type: "bar",
        $meta: "บ้านที่มีระบบ · n = " + nf(tot),
        data: { labels: keys, datasets: [{ label: "ครัวเรือน", data: keys.map((k) => d.hist[k]), backgroundColor: keys.map((k) => (k === "0" || k === "1–2" ? c.s8 : c.s1)), maxBarThickness: 46, borderRadius: 4 }] },
        options: {
          plugins: { legend: { display: false }, tooltip: { callbacks: { title: (it) => it[0].label + " ชม./วัน", label: (i) => nf(i.raw) + " ครัวเรือน (" + nf(i.raw / tot * 100, 1) + "%)" } } },
          scales: { x: noGrid(c, { ticks: { color: c.text } }), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }) },
        },
      };
    },
    enUses(d, c) {
      const keys = Object.keys(d.uses).sort((a, b) => d.uses[b] - d.uses[a]);
      return {
        type: "bar",
        $meta: "บ้านที่มีระบบ · n = " + nf(d.kpi.with_sys),
        data: { labels: keys.map((k) => d.useLabels[k]), datasets: [{ label: "ร้อยละของบ้าน", data: keys.map((k) => d.uses[k]), backgroundColor: c.s1, maxBarThickness: 20, borderRadius: 4 }] },
        options: {
          indexAxis: "y",
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: (i) => i.raw + "% ของบ้านที่มีระบบ" } } },
          scales: { x: axis(c, { beginAtZero: true, max: 100, ticks: pctTick(c) }), y: noGrid(c, { ticks: { color: c.text, font: { size: 11 } } }) },
        },
      };
    },
  });
})();
