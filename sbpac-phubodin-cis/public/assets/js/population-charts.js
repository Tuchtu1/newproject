/* Population change charts — births / deaths / migration (one y-axis each) */
(function () {
  const { alpha, axis, noGrid, nf } = Charts.util;
  // สีตามเหตุการณ์ (คงที่ทุกกราฟ): เกิด s1 · ตาย s2 · ย้ายเข้า s3 · ย้ายออก s4
  const EV = (c) => ({ birth: c.s1, death: c.s2, move_in: c.s3, move_out: c.s4 });
  const LABEL = { birth: "เกิด", death: "ตาย", move_in: "ย้ายเข้า", move_out: "ย้ายออก" };
  const yr = (s) => "พ.ศ. " + s.year + (s.partial ? "*" : "");

  Charts.extend({
    popEvents(d, c) {
      const e = EV(c);
      return {
        type: "bar",
        data: {
          labels: d.series.map(yr),
          datasets: ["birth", "death", "move_in", "move_out"].map((k) => ({
            label: LABEL[k], data: d.series.map((s) => s[k]), backgroundColor: e[k], maxBarThickness: 18,
            borderColor: c.surface, borderWidth: 1,
          })),
        },
        options: {
          interaction: { mode: "index", intersect: false },
          plugins: { tooltip: { callbacks: { footer: (it) => { const s = d.series[it[0].dataIndex]; return "เพิ่มตามธรรมชาติ " + (s.natural >= 0 ? "+" : "") + s.natural + " · ย้ายถิ่นสุทธิ " + (s.net_mig >= 0 ? "+" : "") + s.net_mig; } } } },
          scales: { x: noGrid(c), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }) },
        },
      };
    },

    popLine(d, c) {
      const hist = d.series.map((s) => ({ x: yr(s), y: s.pop_end }));
      const start = { x: "พ.ศ. " + (d.first_year - 1), y: d.series[0].pop_start };
      const proj = d.projection.map((p) => ({ x: "พ.ศ. " + p.year + " (ประมาณการ)", y: p.pop }));
      const labels = [start.x, ...hist.map((h) => h.x), ...proj.map((p) => p.x)];
      const histData = [start.y, ...hist.map((h) => h.y), ...proj.map(() => null)];
      const projData = [...Array(hist.length).fill(null), hist[hist.length - 1].y, ...proj.map((p) => p.y)];
      return {
        type: "line",
        data: {
          labels,
          datasets: [
            { label: "ประชากร ณ สิ้นปี", data: histData, borderColor: c.s1, backgroundColor: alpha(c.s1, 0.12), fill: true, tension: 0.3, pointBackgroundColor: c.s1, pointBorderColor: c.surface, pointBorderWidth: 2 },
            { label: "ประมาณการ (อัตราเฉลี่ยคงที่)", data: projData, borderColor: c.s1, borderDash: [6, 5], pointRadius: 3, pointBackgroundColor: c.surface, pointBorderColor: c.s1, fill: false, tension: 0.3 },
          ],
        },
        options: {
          interaction: { mode: "index", intersect: false },
          plugins: { tooltip: { filter: (i) => i.raw !== null, callbacks: { label: (i) => i.dataset.label + ": " + nf(i.raw) + " คน" } } },
          scales: { x: noGrid(c, { ticks: { color: c.text2, maxRotation: 0, autoSkip: true, callback(v) { return this.getLabelForValue(v).replace(" (ประมาณการ)", "").replace("พ.ศ. ", ""); } } }), y: axis(c, { ticks: { color: c.text2, callback: (v) => nf(v) } }) },
        },
      };
    },

    pyramid(d, c) {
      return {
        type: "bar",
        data: {
          labels: d.pyramid.map((p) => p.label),
          datasets: [
            { label: "ชาย", data: d.pyramid.map((p) => -p.m), backgroundColor: c.s1, borderColor: c.surface, borderWidth: 1, barPercentage: 0.95, categoryPercentage: 0.95 },
            { label: "หญิง", data: d.pyramid.map((p) => p.f), backgroundColor: c.s5, borderColor: c.surface, borderWidth: 1, barPercentage: 0.95, categoryPercentage: 0.95 },
          ],
        },
        options: {
          indexAxis: "y",
          plugins: { tooltip: { callbacks: { label: (i) => i.dataset.label + ": " + nf(Math.abs(i.raw)) + " คน" } } },
          scales: {
            x: axis(c, { stacked: true, ticks: { color: c.text2, callback: (v) => nf(Math.abs(v)) } }),
            y: noGrid(c, { stacked: true }),
          },
        },
      };
    },

    popMonthly(d, c) {
      const e = EV(c);
      const keys = Object.keys(d.monthly);
      const th = ["ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
      return {
        type: "line",
        data: {
          labels: keys.map((k) => th[+k.slice(5) - 1] + " " + String(+k.slice(0, 4) + 543).slice(2)),
          datasets: ["birth", "death", "move_out"].map((k) => ({ label: LABEL[k], data: keys.map((m) => d.monthly[m][k]), borderColor: e[k], backgroundColor: e[k], pointRadius: 2.5, tension: 0.15 })),
        },
        options: { interaction: { mode: "index", intersect: false }, scales: { x: noGrid(c, { ticks: { color: c.text2, maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } }), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }) } },
      };
    },

    outAge(d, c) {
      return {
        type: "bar",
        data: { labels: d.out_age.map((b) => b.b + " ปี"), datasets: [{ label: "ผู้ย้ายออก", data: d.out_age.map((b) => +b.n), backgroundColor: c.s4, maxBarThickness: 40 }] },
        options: { plugins: { legend: { display: false } }, scales: { x: noGrid(c), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, precision: 0 } }) } },
      };
    },
  });
})();
