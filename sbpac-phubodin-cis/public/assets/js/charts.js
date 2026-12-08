/* 10 executive charts — Chart.js 4, theme-aware, one y-axis each */
(function () {
  const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
  const S = () => ({
    s1: css("--s1"), s2: css("--s2"), s3: css("--s3"), s4: css("--s4"),
    s5: css("--s5"), s6: css("--s6"), s7: css("--s7"), s8: css("--s8"),
    crit: css("--crit"), warn: css("--warn"), good: css("--good"),
    text: css("--text"), text2: css("--text-2"), grid: css("--grid"), surface: css("--surface"), line: css("--border-strong"),
  });
  const nf = (n, d = 0) => Number(n || 0).toLocaleString("th-TH", { maximumFractionDigits: d, minimumFractionDigits: d });
  const alpha = (hex, a) => {
    const h = hex.replace("#", "");
    const n = parseInt(h.length === 3 ? h.split("").map((c) => c + c).join("") : h, 16);
    return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${a})`;
  };
  const short = (s) => String(s).replace(/\s*\(.*?\)\s*/g, "").trim();
  /* ป้ายภาษาไทยยาวบนจอแคบ: ตัดเป็น 2 บรรทัดตามขอบคำ (Intl.Segmenter) แทนการล้นออกนอกกราฟ */
  const wrap2 = (s, max = 14) => {
    s = String(s);
    if (s.length <= max) return s;
    let words = [s];
    try { words = Array.from(new Intl.Segmenter("th", { granularity: "word" }).segment(s), (x) => x.segment); } catch (e) { /* ไม่รองรับ: แบ่งกลางคำ */ }
    if (words.length < 2) return [s.slice(0, Math.ceil(s.length / 2)), s.slice(Math.ceil(s.length / 2))];
    let a = "", i = 0;
    while (i < words.length && (a + words[i]).length <= s.length / 2 + 2) a += words[i++];
    if (!a) a = words[i++];
    return [a.trim(), words.slice(i).join("").trim()].filter(Boolean);
  };
  /* ตัดข้อความไทยตามขอบคำให้ยาวไม่เกิน max ตัวอักษร + "…" */
  const cutTh = (s, max) => {
    s = String(s);
    if (s.length <= max) return s;
    let words;
    try { words = Array.from(new Intl.Segmenter("th", { granularity: "word" }).segment(s), (x) => x.segment); } catch (e) { return s.slice(0, max - 1) + "…"; }
    let a = "";
    for (const w of words) { if ((a + w).length > max - 1) break; a += w; }
    return (a || s.slice(0, max - 1)).trim() + "…";
  };
  /* ป้ายแกนหมวดหมู่แนวตั้ง (กราฟแท่งแนวนอน) บนจอแคบ: ไม่ให้ยาวจนล้นขอบซ้ายหรือดันพื้นที่กราฟ
     แถวน้อย → ตัด 2 บรรทัด · แถวมาก → ย่อด้วย "…" (ชื่อเต็มดูได้ในกล่องข้อมูลเมื่อแตะ) */
  function fitCatLabel(v) {
    const l = this.getLabelForValue(v);
    if (this.axis !== "y" || typeof l !== "string" || window.innerWidth >= 640) return l; // เฉพาะมือถือ
    const max = Math.max(8, Math.floor((this.chart.width * 0.4) / 6.4));
    if (l.length <= max) return l;
    const rows = this.getLabels().length;
    if (rows * 32 < this.chart.height - 40) {
      const w = wrap2(l, max);
      return Array.isArray(w) ? w.map((x) => cutTh(x, max)) : w;
    }
    return cutTh(l, max);
  }

  const registry = {};

  /* คำอธิบายสีแบบ HTML ใต้กราฟ: ชิปที่คลิกซ่อน/แสดงชุดข้อมูลได้ (แทน legend ที่วาดในแคนวาส) */
  const escH = (t) => String(t).replace(/[&<>"]/g, (m) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[m]));
  const htmlLegend = {
    id: "htmlLegend",
    beforeInit(chart) {
      const raw = chart.config.options && chart.config.options.plugins && chart.config.options.plugins.legend;
      if (raw && raw.display === false) return;
      chart.$htmlLegend = true;
      chart.options.plugins.legend.display = false;
    },
    afterUpdate(chart) {
      if (!chart.$htmlLegend) return;
      const lo = chart.options.plugins.legend.labels;
      let items = lo.generateLabels(chart);
      if (lo.filter) items = items.filter((it) => lo.filter(it, chart.data));
      const sig = items.map((it) => it.text + (it.hidden ? 0 : 1)).join("|");
      if (chart.$legendSig === sig) return;
      chart.$legendSig = sig;
      let box = chart.$legendEl;
      if (!box) {
        const anchor = chart.canvas.closest(".chart-plot") || chart.canvas.parentElement;
        box = document.createElement("div");
        box.className = "chart-legend js-legend";
        box.setAttribute("role", "group");
        box.setAttribute("aria-label", "คำอธิบายสี — คลิกเพื่อซ่อนหรือแสดง");
        anchor.insertAdjacentElement("afterend", box);
        chart.$legendEl = box;
        box.addEventListener("click", (ev) => {
          const b = ev.target.closest(".lg-item");
          if (!b) return;
          const i = +b.dataset.i, type = chart.config.type;
          if (["pie", "doughnut", "polarArea"].includes(type)) chart.toggleDataVisibility(i);
          else chart.setDatasetVisibility(i, !chart.isDatasetVisible(i));
          chart.update();
        });
      }
      const pie = ["pie", "doughnut", "polarArea"].includes(chart.config.type);
      box.innerHTML = items.map((it) => {
        const ds = pie ? null : chart.data.datasets[it.datasetIndex];
        const isLine = !!ds && (ds.type || chart.config.type) === "line";
        const solid = (v) => typeof v === "string" && v !== "#fff" && v !== "#ffffff" && !/rgba?\([^)]*,\s*0(\.0+)?\)$/.test(v);
        // สีจากชุดข้อมูลโดยตรง (legend ของ Chart.js ใช้สีจุด ซึ่งบางกราฟเป็นสีขาว)
        const pick = [isLine ? ds.borderColor : ds && ds.backgroundColor, it.fillStyle, it.strokeStyle, ds && ds.borderColor].find(solid) || "var(--text-3)";
        const dashed = isLine && ds.borderDash && ds.borderDash.length;
        const sw = `<span class="lg-sw${isLine ? " lg-line" : ""}${dashed ? " dashed" : ""}" style="--c:${pick}"></span>`;
        return `<button type="button" class="lg-item${it.hidden ? " off" : ""}" data-i="${pie ? it.index : it.datasetIndex}" aria-pressed="${!it.hidden}" title="คลิกเพื่อ${it.hidden ? "แสดง" : "ซ่อน"}">${sw}<span>${escH(it.text)}</span></button>`;
      }).join("");
    },
    afterDestroy(chart) {
      if (chart.$legendEl) chart.$legendEl.remove();
    },
  };

  function defaults(c) {
    if (!Chart.registry.plugins.get("htmlLegend")) Chart.register(htmlLegend);
    Chart.defaults.font.family = "'IBM Plex Sans Thai', Sarabun, sans-serif";
    Chart.defaults.font.size = 12;
    Chart.defaults.color = c.text2;
    Chart.defaults.borderColor = c.grid;
    Chart.defaults.maintainAspectRatio = false;
    if (Chart.defaults.scales && Chart.defaults.scales.category) Chart.defaults.scales.category.ticks.callback = fitCatLabel;
    // ระดับอนิเมชันตามที่ผู้ดูแลระบบตั้ง: off = นิ่ง · subtle = ปกติ · lively = ทยอยวาดทีละแท่ง/จุด
    const motion = document.documentElement.dataset.motion || "subtle";
    // ต้อง “เติม” ค่าเข้า Chart.defaults.animation ห้ามแทนทั้งก้อน: Chart.js ใช้รายชื่อคีย์ของออบเจ็กต์นี้ (type, fn, from, to …)
    // ในการตั้งค่าอนิเมชันแต่ละคุณสมบัติ ถ้าแทนทั้งก้อน คีย์ type หาย → สีไม่มีตัวแปลงค่า → "this._fn is not a function" ตอนชี้เมาส์
    if (motion === "off") {
      Object.assign(Chart.defaults.animation, { duration: 0, delay: 0 });
      Chart.defaults.transitions.active.animation.duration = 0;
    } else {
      Object.assign(Chart.defaults.animation, {
        duration: motion === "lively" ? 1400 : 1200,
        easing: motion === "lively" ? "easeOutBack" : "easeOutQuart",
        delay: motion === "lively"
          ? (ctx) => (ctx.type === "data" && ctx.mode === "default" && !ctx.chart.$animDone ? Math.min(ctx.dataIndex, 24) * 45 + ctx.datasetIndex * 110 : 0)
          : 0,
        onComplete: (ctx) => { if (ctx && ctx.chart) ctx.chart.$animDone = true; },
      });
    }
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.pointStyle = "rectRounded";
    Chart.defaults.plugins.legend.labels.boxWidth = 10;
    Chart.defaults.plugins.legend.labels.boxHeight = 10;
    Chart.defaults.plugins.legend.labels.padding = 14;
    Chart.defaults.plugins.legend.labels.color = c.text;
    Chart.defaults.plugins.legend.position = "bottom";
    const tt = Chart.defaults.plugins.tooltip;
    tt.backgroundColor = "rgba(10,16,34,.94)";
    tt.titleColor = "#fff";
    tt.bodyColor = "#e5e9f3";
    tt.padding = 12;
    tt.cornerRadius = 12;
    tt.boxPadding = 6;
    tt.usePointStyle = true;
    tt.titleFont = { weight: "600", size: 13 };
    Chart.defaults.elements.bar.borderRadius = 4;
    Chart.defaults.elements.bar.borderSkipped = "start";
    Chart.defaults.elements.line.borderWidth = 2;
    Chart.defaults.elements.point.radius = 4;
    Chart.defaults.elements.point.hoverRadius = 6;
  }

  const gapBar = (c) => ({ borderWidth: { top: 0, right: 0, bottom: 0, left: 0 }, borderColor: c.surface });
  const axis = (c, extra = {}) => Object.assign({ grid: { color: c.grid, drawTicks: false }, border: { display: false }, ticks: { padding: 8, color: c.text2 } }, extra);
  // แกนหมวดหมู่: มีเส้นฐาน (baseline) ให้เห็นขอบล่างของกราฟชัดเจน
  const noGrid = (c, extra = {}) => Object.assign({ grid: { display: false }, border: { display: true, color: c.line || c.grid, width: 1.5 }, ticks: { padding: 6, color: c.text2 } }, extra);

  /* horizontal reference line plugin (for JPT income threshold) */
  const refLine = {
    id: "refLine",
    afterDatasetsDraw(chart, _a, opts) {
      if (!opts || opts.value === undefined) return;
      const { ctx, chartArea, scales } = chart;
      const x = scales.x.getPixelForValue(opts.value);
      ctx.save();
      ctx.strokeStyle = opts.color;
      ctx.setLineDash([5, 4]);
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.moveTo(x, chartArea.top);
      ctx.lineTo(x, chartArea.bottom);
      ctx.stroke();
      ctx.setLineDash([]);
      // ป้ายอยู่เหนือพื้นที่กราฟ (layout.padding.top) จึงไม่ทับแท่ง/จุดข้อมูล · ขยับไม่ให้ล้นขอบบนจอแคบ
      ctx.fillStyle = opts.color;
      ctx.font = "600 11px 'IBM Plex Sans Thai', sans-serif";
      const w = ctx.measureText(opts.label).width;
      const lx = Math.max(chartArea.left, Math.min(x - w / 2, chart.width - w - 2));
      ctx.textAlign = "left";
      ctx.textBaseline = "alphabetic";
      ctx.fillText(opts.label, lx, chartArea.top - 7);
      ctx.restore();
    },
  };

  /* เส้นเป้าหมายแนวนอน (แกน y) เช่น เป้าหมายสัดส่วนกลุ่มแดง */
  const hRef = {
    id: "hRef",
    afterDatasetsDraw(chart, _a, opts) {
      if (!opts || opts.value === undefined || opts.value === null) return;
      const { ctx, chartArea, scales } = chart;
      const y = scales.y.getPixelForValue(opts.value);
      ctx.save();
      ctx.strokeStyle = opts.color;
      ctx.setLineDash([5, 4]);
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.moveTo(chartArea.left, y);
      ctx.lineTo(chartArea.right, y);
      ctx.stroke();
      // ป้ายเป็น "คำอธิบายเส้นประ" เหนือพื้นที่กราฟ (ไม่วางบนแท่ง ซึ่งบนมือถือจะทับกัน)
      ctx.font = "600 11px 'IBM Plex Sans Thai', sans-serif";
      const w = ctx.measureText(opts.label).width;
      const ty = chartArea.top - 8;
      const tx = Math.max(chartArea.left + 22, chartArea.right - w);
      ctx.beginPath();
      ctx.setLineDash([4, 3]);
      ctx.moveTo(tx - 20, ty - 4);
      ctx.lineTo(tx - 5, ty - 4);
      ctx.stroke();
      ctx.setLineDash([]);
      ctx.fillStyle = opts.color;
      ctx.textAlign = "left";
      ctx.textBaseline = "alphabetic";
      ctx.fillText(opts.label, tx, ty);
      ctx.restore();
    },
  };
  const tgt = (k) => (window.DASH && DASH.targets && DASH.targets[k] && DASH.targets[k].target !== null ? +DASH.targets[k].target : null);

  /* center label for doughnut */
  const centerText = {
    id: "centerText",
    afterDraw(chart, _a, opts) {
      if (!opts || !opts.title) return;
      const { ctx } = chart;
      const m = chart.getDatasetMeta(0).data[0];
      if (!m) return;
      ctx.save();
      ctx.textAlign = "center";
      ctx.fillStyle = opts.color;
      ctx.font = "600 26px 'IBM Plex Sans Thai', sans-serif";
      ctx.fillText(opts.title, m.x, m.y + 4);
      ctx.font = "400 11px 'IBM Plex Sans Thai', sans-serif";
      ctx.fillStyle = opts.sub;
      ctx.fillText(opts.subtitle, m.x, m.y + 22);
      ctx.restore();
    },
  };

  const builders = {
    /* 1 */ pop(d, c) {
      const v = d.villages;
      return {
        type: "bar",
        data: {
          labels: v.map((x) => "หมู่ " + x.moo_no),
          datasets: [
            { label: "ประชากร (N)", data: v.map((x) => +x.total_population), backgroundColor: c.s1, ...gapBar(c), maxBarThickness: 34 },
            { label: "หลังคาเรือน", data: v.map((x) => +x.total_households), backgroundColor: c.s2, maxBarThickness: 34 },
            { label: "กลุ่มตัวอย่าง (n)", data: v.map((x) => +x.sample_target), backgroundColor: c.s3, maxBarThickness: 34 },
          ],
        },
        options: {
          scales: { x: noGrid(c), y: axis(c, { beginAtZero: true, ticks: { color: c.text2, callback: (t) => nf(t) } }) },
          plugins: { tooltip: { callbacks: { afterTitle: (it) => v[it[0].dataIndex].village_name_th, label: (i) => ` ${i.dataset.label}: ${nf(i.raw)}` } } },
        },
        $meta: `ประชากรตามทะเบียน · ${nf(d.population)} คน`,
        $drill: (i) => ({ moo: v[i].moo_no }),
      };
    },

    /* 2 */ nat(d, c) {
      const v = d.villages;
      return {
        type: "bar",
        data: {
          labels: v.map((x) => "หมู่ " + x.moo_no),
          datasets: [
            { label: "สัญชาติไทย", data: v.map((x) => +x.pop_thai), backgroundColor: c.s1, stack: "nat", maxBarThickness: 30 },
            { label: "ไม่ใช่สัญชาติไทย", data: v.map((x) => +x.pop_non_thai), backgroundColor: c.s2, stack: "nat", maxBarThickness: 30 },
            { label: "ชาย", data: v.map((x) => +x.pop_male), backgroundColor: c.s7, stack: "sex", maxBarThickness: 30 },
            { label: "หญิง", data: v.map((x) => +x.pop_female), backgroundColor: c.s5, stack: "sex", maxBarThickness: 30 },
          ],
        },
        options: {
          datasets: { bar: { borderWidth: 2, borderColor: c.surface, borderSkipped: false, borderRadius: 4 } },
          scales: { x: noGrid(c, { stacked: true }), y: axis(c, { stacked: true, ticks: { color: c.text2, callback: (t) => nf(t) } }) },
          plugins: {
            tooltip: {
              callbacks: {
                label: (i) => {
                  const x = v[i.dataIndex];
                  const tot = +x.total_population;
                  return ` ${i.dataset.label}: ${nf(i.raw)} คน (${nf((i.raw / tot) * 100, 1)}%)`;
                },
              },
            },
          },
        },
        $meta: `ประชากรตามทะเบียน · ${nf(d.population)} คน`,
        $drill: (i, ds) => Object.assign({ moo: v[i].moo_no }, [{ nationality: "thai" }, { nationality: "non" }, { gender: "ชาย" }, { gender: "หญิง" }][ds]),
      };
    },

    /* 3 */ legal(d, c) {
      const labels = Object.keys(d.legal);
      const vals = Object.values(d.legal);
      const total = vals.reduce((a, b) => a + b, 0);
      return {
        type: "doughnut",
        data: { labels: labels.map(short), datasets: [{ data: vals, backgroundColor: [c.s1, c.s2, c.s3, c.s4], borderColor: c.surface, borderWidth: 3, hoverOffset: 10, borderRadius: 6 }] },
        options: {
          cutout: "68%",
          plugins: {
            legend: { position: "right", labels: { color: c.text, generateLabels: (ch) => Chart.overrides.doughnut.plugins.legend.labels.generateLabels(ch).map((l, i) => Object.assign(l, { text: `${l.text}  ${nf(vals[i])}` })) } },
            tooltip: { callbacks: { title: (it) => labels[it[0].dataIndex], label: (i) => ` ${nf(i.raw)} คน (${nf((i.raw / total) * 100, 1)}%)` } },
            centerText: { title: nf(total), subtitle: "คน (n)", color: c.text, sub: c.text2 },
          },
        },
        plugins: [centerText],
        $drill: (i) => ({ legal: labels[i] }),
      };
    },

    /* 4 */ subv(d, c, opts = {}) {
      const s = d.subvillages;
      return {
        type: "bar",
        data: {
          labels: s.map((x) => `${x.name} (ม.${x.moo})`),
          datasets: [
            { label: "แดง · วิกฤต", data: s.map((x) => x.red), backgroundColor: c.crit },
            { label: "เหลือง · เฝ้าระวัง", data: s.map((x) => x.yellow), backgroundColor: c.warn },
            { label: "เขียว · ปกติ", data: s.map((x) => x.green), backgroundColor: c.good },
          ],
        },
        options: {
          indexAxis: "y",
          datasets: { bar: { borderWidth: 2, borderColor: c.surface, borderSkipped: false, borderRadius: 4, maxBarThickness: 22 } },
          scales: { x: axis(c, { stacked: true, beginAtZero: true }), y: noGrid(c, { stacked: true, ticks: { color: c.text, padding: 6 } }) },
          onHover: (e, el) => (e.native.target.style.cursor = el.length ? "pointer" : "default"),
          onClick: (_e, el) => el.length && opts.onPick && opts.onPick(s[el[0].index]),
          plugins: { tooltip: { callbacks: { footer: (it) => `รวม ${s[it[0].dataIndex].n} คน · คลิกเพื่อกรองรายชื่อ` } } },
        },
      };
    },

    /* 5 */ tier(d, c) {
      const moos = Object.keys(d.tier_by_village);
      const t = d.tier_by_village;
      const pct = (m, k) => {
        const tot = t[m].red + t[m].yellow + t[m].green;
        return tot ? (t[m][k] / tot) * 100 : 0;
      };
      const ds = (k, label, color) => ({ label, data: moos.map((m) => pct(m, k)), raw: moos.map((m) => t[m][k]), backgroundColor: color });
      return {
        type: "bar",
        data: { labels: moos.map((m) => "หมู่ " + m), datasets: [ds("red", "แดง · วิกฤต", c.crit), ds("yellow", "เหลือง · เฝ้าระวัง", c.warn), ds("green", "เขียว · ปกติ", c.good)] },
        options: {
          layout: { padding: { top: tgt("red") === null ? 0 : 22 } },
          datasets: { bar: { borderWidth: 2, borderColor: c.surface, borderSkipped: false, borderRadius: 4, maxBarThickness: 46 } },
          scales: { x: noGrid(c, { stacked: true }), y: axis(c, { stacked: true, max: 100, ticks: { color: c.text2, callback: (v) => v + "%" } }) },
          plugins: {
            tooltip: { callbacks: { label: (i) => ` ${i.dataset.label}: ${i.dataset.raw[i.dataIndex]} คน (${nf(i.raw, 1)}%)` } },
            hRef: { value: tgt("red"), label: `เป้าหมายกลุ่มแดง ≤ ${tgt("red")}%`, color: c.text, bg: alpha("#ffffff", 0.85) },
          },
        },
        plugins: [hRef],
        $drill: (i, ds) => ({ moo: moos[i], tier: ["red", "yellow", "green"][ds] }),
      };
    },

    /* 6 */ budget(d, c) {
      const p = d.projects;
      return {
        type: "bar",
        data: {
          labels: p.map((x) => x.project_code),
          datasets: [
            { label: "งบจัดสรร (ล้านบาท)", data: p.map((x) => x.budget_allocated_thb / 1e6), backgroundColor: alpha(c.s1, 0.35), borderColor: c.s1, borderWidth: 1.5, maxBarThickness: 16 },
            { label: "เบิกจ่ายจริง (ล้านบาท)", data: p.map((x) => x.budget_disbursed_thb / 1e6), backgroundColor: c.s1, maxBarThickness: 16 },
          ],
        },
        options: {
          indexAxis: "y",
          scales: { x: axis(c, { beginAtZero: true, ticks: { color: c.text2, callback: (v) => v + " ลบ." } }), y: noGrid(c, { ticks: { color: c.text } }) },
          plugins: {
            tooltip: {
              callbacks: {
                title: (it) => p[it[0].dataIndex].project_name,
                label: (i) => ` ${i.dataset.label}: ${nf(i.raw, 2)}`,
                footer: (it) => {
                  const x = p[it[0].dataIndex];
                  return `เจ้าภาพ: ${x.agency_name_th || x.lead_agency_code}\nความก้าวหน้า ${x.progress_percent}% · เบิกจ่าย ${nf((x.budget_disbursed_thb / x.budget_allocated_thb) * 100, 1)}%`;
                },
              },
            },
          },
        },
      };
    },

    /* 7 */ radar(d, c) {
      const colors = [c.s1, c.s2, c.s3];
      return {
        type: "radar",
        data: {
          labels: d.radar_labels,
          datasets: Object.entries(d.radar).map(([moo, vals], i) => ({
            label: "หมู่ " + moo, data: vals, borderColor: colors[i % 3], backgroundColor: alpha(colors[i % 3], 0.12), pointBackgroundColor: colors[i % 3], pointBorderColor: c.surface, pointBorderWidth: 2,
          })).concat(tgt("power") === null ? [] : [{
            label: "ค่าเป้าหมาย (ตัวอย่าง)", data: ["power", "water", "road", "health", "income"].map(tgt), borderColor: c.text2, borderDash: [5, 4], borderWidth: 1.5, backgroundColor: "transparent", pointRadius: 0, pointHoverRadius: 3, $target: true,
          }]),
        },
        options: {
          scales: { r: { min: 0, max: 100, angleLines: { color: c.grid }, grid: { color: c.grid }, pointLabels: { color: c.text, padding: 6, callback: (l) => (window.innerWidth < 480 ? wrap2(l, 10) : l), font: (x) => ({ size: x.chart.width < 420 ? 10 : 11.5 }) }, ticks: { display: false, stepSize: 25 } } },
          layout: { padding: { left: 4, right: 4 } },
          plugins: { tooltip: { callbacks: { label: (i) => ` ${i.dataset.label}: ${nf(i.raw, 1)}%` } } },
        },
        $drill: (i, ds) => (ds < Object.keys(d.radar).length ? { moo: Object.keys(d.radar)[ds], lack: ["power", "water", "road", "health", "income"][i] } : null),
      };
    },

    /* 8 */ age(d, c) {
      const bands = Object.keys(d.ages).reverse();
      return {
        type: "bar",
        data: {
          labels: bands,
          datasets: [
            { label: "ชาย", data: bands.map((b) => -d.ages[b][0]), backgroundColor: c.s7, borderSkipped: "end" },
            { label: "หญิง", data: bands.map((b) => d.ages[b][1]), backgroundColor: c.s5 },
          ],
        },
        options: {
          indexAxis: "y",
          datasets: { bar: { maxBarThickness: 22, borderRadius: 4 } },
          scales: { x: axis(c, { stacked: true, ticks: { color: c.text2, callback: (v) => Math.abs(v) } }), y: noGrid(c, { stacked: true, ticks: { color: c.text } }) },
          plugins: { tooltip: { callbacks: { title: (it) => "อายุ " + it[0].label + " ปี", label: (i) => ` ${i.dataset.label}: ${Math.abs(i.raw)} คน` } } },
        },
        $drill: (i, ds) => ({ age: bands[i].replace("+", "-"), gender: ds === 0 ? "ชาย" : "หญิง" }),
      };
    },

    /* 9 */ income(d, c) {
      const o = d.occupations;
      return {
        type: "bar",
        data: {
          labels: o.map((x) => short(x.name)),
          datasets: [
            { type: "bar", label: "ช่วงรายได้ (ต่ำสุด–สูงสุด)", data: o.map((x) => [x.min, x.max]), backgroundColor: alpha(c.s3, 0.35), borderColor: c.s3, borderWidth: 1.5, borderSkipped: false, maxBarThickness: 14 },
            { type: "scatter", label: "รายได้เฉลี่ย", data: o.map((x, i) => ({ x: x.avg, y: i })), backgroundColor: c.s3, borderColor: c.surface, borderWidth: 2, pointRadius: 6, pointHoverRadius: 8, yAxisID: "y" },
          ],
        },
        options: {
          indexAxis: "y",
          layout: { padding: { top: 20, right: 6 } },
          scales: { x: axis(c, { beginAtZero: true, ticks: { color: c.text2, callback: (v) => nf(v) } }), y: noGrid(c, { type: "category", ticks: { color: c.text, font: { size: 11 } } }) },
          plugins: {
            refLine: { value: 3167, label: "เกณฑ์ จปฐ. 3,167 ฿", color: c.crit },
            tooltip: {
              callbacks: {
                title: (it) => o[it[0].dataIndex].name,
                label: (i) => {
                  const x = o[i.dataIndex];
                  return i.dataset.type === "scatter" ? ` เฉลี่ย ${nf(x.avg)} บาท/เดือน (${x.n} คน)` : ` ช่วง ${nf(x.min)} – ${nf(x.max)} บาท`;
                },
              },
            },
          },
        },
        plugins: [refLine],
        $drill: (i) => ({ occupation: o[i].name }),
      };
    },

    /* 10 */ needs(d, c) {
      const needs = d.needs;
      const moos = Object.keys(d.tier_by_village);
      const colors = [c.s1, c.s2, c.s3];
      const max = Math.max(1, ...needs.flatMap((n) => Object.values(n.by_moo)));
      return {
        type: "bubble",
        data: {
          datasets: moos.map((m, mi) => ({
            label: "หมู่ " + m,
            data: needs.map((n, ni) => ({ x: mi, y: ni, v: n.by_moo[m] || 0, need: n.need, agency: n.agency })),
            // ขนาดวงกลมย่อตามความกว้างพื้นที่กราฟ (มือถือ) ไม่ให้ทับกัน/ล้นขอบ
            radius: (x) => {
              // ประมาณพื้นที่วาดจากขนาดแคนวาส (chartArea ยังไม่พร้อมตอนคำนวณขนาดครั้งแรก)
              const ch = x.chart;
              const cell = Math.min((ch.width * (ch.width < 420 ? 0.5 : 0.6)) / moos.length, (ch.height - 50) / needs.length);
              const big = Math.max(8, Math.min(27, cell / 2 - 3));
              return x.raw ? Math.max(3, big * (5 + (x.raw.v / max) * 22) / 27) : 4;
            },
            backgroundColor: alpha(colors[mi % 3], 0.75), borderColor: c.surface, borderWidth: 2,
          })),
        },
        options: {
          layout: { padding: { left: 4, right: 18, top: 10 } },
          scales: {
            x: axis(c, { min: -0.6, max: moos.length - 0.4, afterBuildTicks: (sc) => { sc.ticks = moos.map((_, i) => ({ value: i })); }, ticks: { stepSize: 1, autoSkip: false, maxRotation: 0, color: c.text, callback: (v) => (Number.isInteger(v) && moos[v] ? "หมู่ " + moos[v] : "") } }),
            y: axis(c, { min: -0.6, max: needs.length - 0.4, reverse: true, ticks: { stepSize: 1, color: c.text, font: { size: 11 }, callback: function (v) { return Number.isInteger(v) && needs[v] ? (this.chart.width < 420 ? wrap2(short(needs[v].need)) : short(needs[v].need)) : ""; } } }),
          },
          plugins: { tooltip: { callbacks: { title: (it) => it[0].raw.need, label: (i) => ` ${i.dataset.label}: ${i.raw.v} คน`, footer: (it) => "เจ้าภาพหลัก: " + it[0].raw.agency } } },
        },
        $drill: (i, ds) => ({ moo: moos[ds], need: needs[i].need.slice(0, 8) }),
      };
    },

    /* แนวโน้มตามรอบสำรวจ: สัดส่วนแดง/เหลือง/เขียว + เส้นเป้าหมายกลุ่มแดง */
    trend(d, c) {
      const t = (d.trend || []).filter((x) => x.n > 0);
      const pct = (x, k) => (x.n ? (x[k] / x.n) * 100 : 0);
      const ds = (k, label, color) => ({ label, data: t.map((x) => pct(x, k)), raw: t.map((x) => x[k]), backgroundColor: color });
      return {
        type: "bar",
        data: { labels: t.map((x) => (x.current ? ["รอบ " + x.code, "(ปัจจุบัน)"] : "รอบ " + x.code)), datasets: [ds("red", "แดง · วิกฤต", c.crit), ds("yellow", "เหลือง · เฝ้าระวัง", c.warn), ds("green", "เขียว · ปกติ", c.good)] },
        options: {
          layout: { padding: { top: tgt("red") === null ? 0 : 22 } },
          datasets: { bar: { borderWidth: 2, borderColor: c.surface, borderSkipped: false, borderRadius: 4, maxBarThickness: 56 } },
          scales: { x: noGrid(c, { stacked: true }), y: axis(c, { stacked: true, max: 100, ticks: { color: c.text2, callback: (v) => v + "%" } }) },
          plugins: {
            tooltip: { callbacks: { label: (i) => ` ${i.dataset.label}: ${nf(i.dataset.raw[i.dataIndex])} คน (${nf(i.raw, 1)}%)`, footer: (it) => `สำรวจ ${nf(t[it[0].dataIndex].n)} คน · คะแนนเฉลี่ย ${t[it[0].dataIndex].avg}` } },
            hRef: { value: tgt("red"), label: `เป้าหมายกลุ่มแดง ≤ ${tgt("red")}%`, color: c.text, bg: alpha("#ffffff", 0.85) },
          },
        },
        plugins: [hRef],
        $meta: "n = " + t.map((x) => x.code + " " + nf(x.n)).join(" · ") + " คน",
      };
    },

    /* ผลของการช่วยเหลือ: ร้อยละที่หลุดจากกลุ่มแดง */
    impact(d, c) {
      const m = d.impact || {};
      const rows = [["ได้รับการช่วยเหลือแล้ว", m.assisted || {}], ["ยังไม่ได้รับการช่วยเหลือ", m.not || {}]];
      return {
        type: "bar",
        data: { labels: rows.map((r) => r[0]), datasets: [{ label: "ร้อยละที่ออกจากกลุ่มแดง", data: rows.map((r) => r[1].rate || 0), backgroundColor: [c.good, c.line], maxBarThickness: 34 }] },
        options: {
          indexAxis: "y",
          scales: { x: axis(c, { beginAtZero: true, max: 100, ticks: { color: c.text2, callback: (v) => v + "%" } }), y: noGrid(c, { ticks: { color: c.text } }) },
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: (i) => ` ออกจากกลุ่มแดง ${nf(rows[i.dataIndex][1].out)} จาก ${nf(rows[i.dataIndex][1].n)} คน (${nf(i.raw, 1)}%)` } } },
        },
        $meta: `กลุ่มแดงในรอบ ${m.from || "—"} ที่มีข้อมูลรอบ ${m.to || "—"} · n = ${nf(((m.assisted || {}).n || 0) + ((m.not || {}).n || 0))} คน`,
        $drill: (i) => ({ tier: "red", status: i === 0 ? "assist:done" : "assist:none" }),
      };
    },
  };

  /* ---------- เครื่องมือประจำกราฟ: ตารางข้อมูล · ดาวน์โหลด PNG · n และวันที่ข้อมูล · คลิกดูรายชื่อ ---------- */
  const fmtCell = (v) => {
    if (v === null || v === undefined) return "—";
    if (Array.isArray(v)) return nf(v[0]) + "–" + nf(v[1]);
    if (typeof v === "object") return nf(v.v !== undefined ? v.v : v.x);
    return nf(Math.abs(v), Number.isInteger(v) ? 0 : 1);
  };
  const asOf = () => {
    const g = Charts.data && Charts.data.generated_at ? new Date(Charts.data.generated_at.replace(" ", "T")) : new Date();
    return g.toLocaleDateString("th-TH", { day: "numeric", month: "short", year: "numeric" });
  };
  function tableHtml(chart) {
    const d = chart.data, sets = d.datasets.filter((s) => !s.$target);
    let labels = d.labels || [];
    if (chart.config.type === "bubble") labels = (sets[0] ? sets[0].data : []).map((p) => short(p.need || p.y));
    const head = "<tr><th></th>" + sets.map((s) => `<th>${escH(s.label || "")}</th>`).join("") + "</tr>";
    const pie = ["pie", "doughnut"].includes(chart.config.type);
    const body = labels.map((l, i) => "<tr><th>" + escH(l) + "</th>" + (pie ? `<td>${fmtCell(sets[0].data[i])}</td>` : sets.map((s) => `<td>${fmtCell(s.raw ? s.raw[i] : s.data[i])}</td>`).join("")) + "</tr>").join("");
    return `<table class="chart-table-t">${pie ? `<tr><th></th><th>จำนวน</th></tr>` : head}${body}</table>`;
  }
  function download(chart, card) {
    const src = chart.canvas, pad = 16, head = 40;
    const out = document.createElement("canvas");
    out.width = src.width + pad * 2;
    out.height = src.height + head + pad * 2;
    const x = out.getContext("2d");
    x.fillStyle = css("--surface") || "#fff";
    x.fillRect(0, 0, out.width, out.height);
    x.fillStyle = css("--text") || "#111";
    x.font = "600 " + Math.round(15 * (window.devicePixelRatio || 1)) + "px 'IBM Plex Sans Thai', sans-serif";
    const title = card.querySelector(".card-title");
    x.fillText(title ? title.textContent.trim() : "", pad, pad + 18);
    x.drawImage(src, pad, head + pad);
    const a = document.createElement("a");
    a.download = (title ? title.textContent.trim().slice(0, 40) : "chart") + ".png";
    a.href = out.toDataURL("image/png");
    a.click();
  }
  function decorate(chart, meta) {
    const card = chart.canvas.closest(".chart-card");
    if (!card || card.$tools) return;
    card.$tools = true;
    const foot = document.createElement("div");
    foot.className = "chart-foot";
    const tools = document.createElement("div");
    tools.className = "chart-tools";
    tools.innerHTML = `<button type="button" class="chart-tool" data-t="table" aria-pressed="false" title="แสดงข้อมูลเป็นตาราง"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18M9 4v16"/></svg><span>ตาราง</span></button><button type="button" class="chart-tool" data-t="png" title="ดาวน์โหลดภาพกราฟ (PNG)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-3.5 h-3.5"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg><span>PNG</span></button>`;
    const plot = card.querySelector(".chart-plot");
    const tbl = document.createElement("div");
    tbl.className = "chart-table";
    tbl.hidden = true;
    plot.insertAdjacentElement("afterend", tbl);
    tools.addEventListener("click", (e) => {
      const b = e.target.closest(".chart-tool");
      if (!b) return;
      const live = registry[chart.$key] || chart;
      if (b.dataset.t === "png") return download(live, card);
      const on = tbl.hidden;
      tbl.hidden = !on;
      b.setAttribute("aria-pressed", String(on));
      if (on) tbl.innerHTML = tableHtml(live);
    });
    const stamp = document.createElement("div");
    stamp.className = "chart-stamp";
    const n = Charts.data && Charts.data.sample !== undefined ? "n = " + nf(Charts.data.sample) + " คน" : "";
    stamp.textContent = [meta || n, "ข้อมูล ณ " + asOf(), chart.$drill ? "คลิกที่กราฟเพื่อดูรายชื่อ" : ""].filter(Boolean).join(" · ");
    foot.appendChild(stamp);
    foot.appendChild(tools);
    (card.querySelector(".chart-body") || card).appendChild(foot);
  }
  function make(key, el, data, c, o) {
    const cfg = builders[key](data, c, o || {});
    const meta = cfg.$meta, drill = cfg.$drill;
    delete cfg.$meta;
    delete cfg.$drill;
    if (drill && !(cfg.options && cfg.options.onClick)) {
      cfg.options = cfg.options || {};
      cfg.options.onHover = (e, els) => (e.native.target.style.cursor = els.length ? "pointer" : "default");
      cfg.options.onClick = (_e, els) => {
        if (!els.length) return;
        const p = drill(els[0].index, els[0].datasetIndex);
        if (!p) return;
        const q = new URLSearchParams(Charts.opts.drillBase || "");
        Object.entries(p).forEach(([k, v]) => q.set(k, v));
        location.href = (window.App ? App.url("residents") : "residents") + "?" + q.toString();
      };
    }
    const ch = new Chart(el, cfg);
    ch.$key = key;
    ch.$drill = !!drill;
    decorate(ch, meta);
    return ch;
  }

  const Charts = {
    data: null,
    opts: {},
    render(data, opts = {}) {
      Charts.data = data;
      Charts.opts = opts;
      const c = S();
      defaults(c);
      Object.keys(builders).forEach((key) => {
        const el = document.getElementById("chart-" + key);
        if (!el) return;
        if (registry[key]) registry[key].destroy();
        registry[key] = make(key, el, data, c, opts[key]);
      });
    },
    /* render each chart the first time it scrolls into view, so its entry animation is seen */
    lazy(data, opts = {}) {
      Charts.data = data;
      Charts.opts = opts;
      defaults(S());
      const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
          if (!e.isIntersecting) return;
          const key = e.target.id.replace("chart-", "");
          if (!registry[key] && builders[key]) registry[key] = make(key, e.target, Charts.data, S(), Charts.opts[key]);
          io.unobserve(e.target);
        });
      }, { threshold: 0.25 });
      Object.keys(builders).forEach((k) => {
        const el = document.getElementById("chart-" + k);
        if (el) io.observe(el);
      });
    },
    get: (k) => registry[k],
    /* หน้าอื่นเพิ่มกราฟของตัวเองได้ โดยใช้ธีม/สีชุดเดียวกัน */
    extend(b) { Object.assign(builders, b); },
    util: { S, alpha, axis, noGrid, nf, short, gapBar, hRef, wrap2, cutTh, fitCatLabel },
  };
  window.Charts = Charts;
  const rebuild = () => {
    if (!Charts.data) return;
    const c = S();
    defaults(c);
    Object.keys(registry).forEach((key) => {
      const el = registry[key].canvas;
      registry[key].destroy();
      registry[key] = make(key, el, Charts.data, c, Charts.opts[key]);
    });
  };
  document.addEventListener("themechange", rebuild);
  // ฟอนต์ไทยโหลดช้ากว่ากราฟบนมือถือ: วัดขนาดข้อความใหม่เมื่อฟอนต์พร้อม ไม่ให้ป้ายแกนยาวเกินพื้นที่แล้วถูกแท่งกราฟบัง
  if (document.fonts && document.fonts.status !== "loaded") document.fonts.ready.then(() => { if (Object.keys(registry).length) rebuild(); });
})();
