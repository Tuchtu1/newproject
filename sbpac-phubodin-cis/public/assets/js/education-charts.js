/* Education charts — one y-axis each, fixed status colours, axis titles live in the card (chart_card) */
(function () {
  const { alpha, axis, noGrid, nf } = Charts.util;
  const ST = ["กำลังเรียน", "ออกกลางคัน", "ไม่เคยเข้าเรียน", "จบการศึกษา/ไม่ได้เรียนต่อ"];
  const stColor = (c) => [c.s3, c.s2, c.s8, "#94a3b8"];
  const pctTick = (c) => ({ color: c.text2, callback: (v) => v + "%" });
  const targetLine = (labels, c, v = 95) => ({
    type: "line", label: "เป้าหมาย " + v + "%", data: labels.map(() => v), borderColor: c.text2, borderDash: [6, 5], borderWidth: 1.5, pointRadius: 0, pointHoverRadius: 0, fill: false, order: 0,
  });

  Charts.extend({
    // สัดส่วนสถานะการศึกษารายอายุ (100% stacked)
    eduAge(d, c) {
      const rows = d.by_age;
      const tot = rows.map((r) => ST.reduce((s, k) => s + r[k], 0) || 1);
      const col = stColor(c);
      return {
        type: "bar",
        data: {
          labels: rows.map((r) => r.age),
          datasets: ST.map((k, i) => ({
            label: k === "จบการศึกษา/ไม่ได้เรียนต่อ" ? "จบ/ไม่ได้เรียนต่อ" : k,
            data: rows.map((r, j) => +(r[k] / tot[j] * 100).toFixed(1)),
            raw: rows.map((r) => r[k]),
            backgroundColor: col[i], borderColor: c.surface, borderWidth: { top: 1.5 }, borderRadius: 0, categoryPercentage: 0.9, barPercentage: 0.95,
          })),
        },
        options: {
          interaction: { mode: "index", intersect: false },
          plugins: {
            tooltip: {
              callbacks: {
                title: (it) => "อายุ " + it[0].label + " ปี (" + nf(tot[it[0].dataIndex]) + " คน)",
                label: (i) => i.dataset.label + ": " + nf(i.dataset.raw[i.dataIndex]) + " คน (" + i.raw + "%)",
              },
            },
          },
          scales: { x: noGrid(c, { stacked: true }), y: axis(c, { stacked: true, max: 100, ticks: pctTick(c) }) },
        },
      };
    },

    eduReasons(d, c) {
      const keys = Object.keys(d.reasons);
      const total = keys.reduce((s, k) => s + d.reasons[k], 0) || 1;
      return {
        type: "bar",
        data: { labels: keys, datasets: [{ label: "จำนวนคน", data: keys.map((k) => d.reasons[k]), backgroundColor: keys.map((_, i) => (i < 2 ? c.s2 : alpha(c.s2, 0.55))), maxBarThickness: 22 }] },
        options: {
          indexAxis: "y",
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: (i) => nf(i.raw) + " คน (" + nf(i.raw / total * 100, 0) + "%)" } } },
          scales: {
            x: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }),
            y: noGrid(c, { ticks: { color: c.text, font: { size: 11 }, autoSkip: false, callback(v) { return this.getLabelForValue(v).split("/"); } } }),
          },
        },
      };
    },

    eduVillage(d, c) {
      const labels = d.villages.map((v) => "หมู่ " + v.moo);
      const ds = [["ปฐมวัย 3–5 ปี", "r_pre", c.s4], ["ภาคบังคับ 6–14 ปี", "r_6_14", c.s1], ["ม.ปลาย/อาชีวะ 15–17 ปี", "r_15_17", c.s7]];
      return {
        type: "bar",
        data: {
          labels,
          datasets: [
            ...ds.map(([l, k, col]) => ({ label: l, data: d.villages.map((v) => v[k]), backgroundColor: col, maxBarThickness: 34, borderColor: c.surface, borderWidth: 1, order: 1 })),
            targetLine(labels, c),
          ],
        },
        options: {
          interaction: { mode: "index", intersect: false },
          plugins: { legend: { labels: { filter: (l) => l.datasetIndex < 3 } }, tooltip: { filter: (i) => i.datasetIndex < 3, callbacks: { label: (i) => i.dataset.label + ": " + nf(i.raw, 1) + "%" } } },
          scales: { x: noGrid(c), y: axis(c, { min: 0, max: 100, ticks: pctTick(c) }) },
        },
      };
    },

    eduTravel(d, c) {
      const keys = Object.keys(d.travel);
      const total = keys.reduce((s, k) => s + d.travel[k], 0) || 1;
      // ลำดับเดียว (sequential) สีเดียว อ่อน → เข้ม ตามระยะเวลา · หอพักใช้สีแยก
      const ramp = [0.35, 0.5, 0.65, 0.82, 1];
      return {
        type: "bar",
        data: { labels: keys, datasets: [{ label: "นักเรียน", data: keys.map((k) => d.travel[k]), backgroundColor: keys.map((k, i) => (k === "พักหอพัก" ? c.s7 : alpha(c.s1, ramp[i] ?? 1))), maxBarThickness: 46 }] },
        options: {
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: (i) => nf(i.raw) + " คน (" + nf(i.raw / total * 100, 0) + "%)" } } },
          scales: { x: noGrid(c), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }) },
        },
      };
    },

    eduLiteracy(d, c) {
      const G = [["อ่านเขียนได้", c.s3], ["อ่านเขียนได้บ้าง", c.s4], ["อ่านเขียนไม่ได้", c.s2]];
      const tot = d.literacy.map((r) => G.reduce((s, [k]) => s + r[k], 0) || 1);
      return {
        type: "bar",
        data: {
          labels: d.literacy.map((r) => r.band),
          datasets: G.map(([k, col]) => ({ label: k, data: d.literacy.map((r, j) => +(r[k] / tot[j] * 100).toFixed(1)), raw: d.literacy.map((r) => r[k]), backgroundColor: col, borderColor: c.surface, borderWidth: { right: 1.5 }, borderRadius: 0, barPercentage: 0.7 })),
        },
        options: {
          indexAxis: "y",
          interaction: { mode: "index", intersect: false },
          plugins: { tooltip: { callbacks: { title: (it) => it[0].label + " (" + nf(tot[it[0].dataIndex]) + " คน)", label: (i) => i.dataset.label + ": " + nf(i.dataset.raw[i.dataIndex]) + " คน (" + i.raw + "%)" } } },
          scales: { x: axis(c, { stacked: true, max: 100, ticks: pctTick(c) }), y: noGrid(c, { stacked: true, ticks: { color: c.text } }) },
        },
      };
    },

    eduHighest(d, c) {
      const keys = Object.keys(d.hh_highest);
      const total = keys.reduce((s, k) => s + d.hh_highest[k], 0) || 1;
      return {
        type: "bar",
        data: { labels: keys, datasets: [{ label: "ครัวเรือน", data: keys.map((k) => d.hh_highest[k]), backgroundColor: keys.map((_, i) => (i < 3 ? c.s2 : c.s1)), maxBarThickness: 46 }] },
        options: (() => {
          // มือถือ: ป้ายระดับการศึกษายาว เรียงใต้แท่งแล้วทับกัน → ใช้แท่งแนวนอน ป้ายอยู่ด้านซ้าย
          const narrow = window.innerWidth < 640;
          const cat = noGrid(c, { ticks: { color: narrow ? c.text : c.text2, font: { size: 11 }, maxRotation: 0, autoSkip: false, callback(v) { return this.getLabelForValue(v).split("/"); } } });
          const val = axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } });
          return {
            indexAxis: narrow ? "y" : "x",
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: (i) => nf(i.raw) + " ครัวเรือน (" + nf(i.raw / total * 100, 0) + "%)" } } },
            scales: narrow ? { y: cat, x: val } : { x: cat, y: val },
          };
        })(),
      };
    },
  });
})();
