/* Leaflet GIS: households (R/A/G), landmarks, hazard zones */
(function () {
  const TIER = { red: "#dc3c3d", yellow: "#fbb315", green: "#0aac23" };
  const TIER_LABEL = { red: "วิกฤต", yellow: "เฝ้าระวัง", green: "ปกติ" };
  const SEV = (s) => (s.includes("สูงมาก") ? "#dc3c3d" : s.includes("ปานกลาง") ? "#f47230" : "#fbb315");
  const LM = {
    "สุขศาลาพระราชทาน": ["🏥", "#dc3c3d"],
    "ศูนย์การเรียนชุมชน (ศศช.)": ["📚", "#257de0"],
    "โรงไฟฟ้าโซลาร์ไมโครกริด": ["☀️", "#f2a600"],
    "ถังเก็บน้ำประปาภูเขากลาง": ["💧", "#00b894"],
    "จุดจอด 4WD / ท่าเรือชุมชน": ["🚙", "#6a4ce2"],
    "หน่วยพิทักษ์ป่า / จุดตรวจความมั่นคง": ["🛡️", "#047857"],
  };
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

  const tiles = {
    street: () => L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19, attribution: "© OpenStreetMap" }),
    satellite: () => L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}", { maxZoom: 19, attribution: "Imagery © Esri" }),
    // CARTO dark ต้องใช้ API key แล้ว (ขึ้นลายน้ำ) → ใช้ Esri Dark Gray (ไม่ต้องใช้คีย์) + ชั้นชื่อสถานที่
    dark: () => L.layerGroup([
      L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}", { maxZoom: 19, maxNativeZoom: 16, attribution: "Tiles © Esri" }),
      L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}", { maxZoom: 19, maxNativeZoom: 16 }),
    ]),
  };

  let cache = null;
  async function layers() {
    if (!cache) cache = await App.api("api/v1/gis-layers");
    return cache;
  }

  function householdMarker(h) {
    const color = TIER[h.tier];
    const popup = `<div style="min-width:220px"><div style="font-size:11px;color:#64748b">${esc(h.code)} · บ้านเลขที่ ${esc(h.house_no)}</div>
      <div style="font-weight:600">ครอบครัว${esc(h.name || "")}</div>
      <div style="color:#64748b;font-size:12px">ม.${h.moo} ${esc(h.subvillage)} · สมาชิก <b>${h.members}</b> คน${h.red ? ` · <b style="color:#dc3c3d">วิกฤต ${h.red} คน</b>` : ""}</div>
      <div style="margin:8px 0;display:flex;align-items:center;gap:8px"><span style="background:${color};color:#fff;border-radius:8px;padding:2px 8px;font-weight:600">${h.score}</span>
      <span>${TIER_LABEL[h.tier]} (สูงสุดในบ้าน)</span></div>
      <div style="font-size:12px">สภาพบ้าน: ${esc(h.cond)}</div>
      <div style="font-size:12px">ความต้องการ: ${esc(h.need)}</div>
      <a href="${App.url("households/" + h.id)}" style="display:inline-block;margin-top:8px;color:var(--brand);font-weight:600">เปิดข้อมูลครอบครัว →</a></div>`;
    const r = 4 + Math.min(5, h.members * 0.7);
    if (h.tier === "red" && h.score >= 75) {
      const s = Math.round(r * 2 + 2);
      return L.marker([h.lat, h.lng], {
        icon: L.divIcon({ className: "", html: `<div class="pulse-marker" style="width:${s}px;height:${s}px;background:${color};border:2px solid #fff"></div>`, iconSize: [s, s] }),
        zIndexOffset: 500,
      }).bindPopup(popup);
    }
    return L.circleMarker([h.lat, h.lng], { radius: r, color: "#fff", weight: 1.5, fillColor: color, fillOpacity: 0.9 }).bindPopup(popup);
  }

  function landmarkMarker(l) {
    const [emo, col] = LM[l.landmark_type] || ["📍", "#1e3a8a"];
    return L.marker([+l.latitude, +l.longitude], {
      icon: L.divIcon({ className: "", html: `<div class="pin" style="background:${col}"><span>${emo}</span></div>`, iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -28] }),
      zIndexOffset: 800,
    }).bindPopup(`<div style="min-width:220px"><div style="font-size:11px;color:${col};font-weight:600">${esc(l.landmark_type)}</div>
      <div style="font-weight:600">${esc(l.landmark_name)}</div>
      <div style="margin-top:4px;font-size:12px">สถานะ: <b>${esc(l.operational_status)}</b></div>
      <div style="margin-top:4px;font-size:12px;color:#64748b">${esc(l.detail_note || "")}</div></div>`);
  }

  function hazardCircle(z) {
    const col = SEV(z.severity_level);
    return L.circle([+z.center_lat, +z.center_lng], { radius: +z.radius_meters, color: col, weight: 2, dashArray: "6 6", fillColor: col, fillOpacity: 0.16 })
      .bindPopup(`<div style="min-width:230px"><div style="font-size:11px;color:${col};font-weight:600">⚠ ${esc(z.hazard_type)}</div>
      <div style="font-weight:600">${esc(z.zone_name)}</div>
      <div style="font-size:12px;margin-top:4px">ระดับ: <b style="color:${col}">${esc(z.severity_level)}</b> · รัศมี ${Number(z.radius_meters).toLocaleString()} ม.</div>
      <div style="font-size:12px;margin-top:6px;color:#475569"><b>แผนบรรเทา:</b> ${esc(z.mitigation_plan)}</div></div>`);
  }

  const SbMap = {
    TIER, TIER_LABEL, LM, SEV, tiles,

    async mini(id) {
      const el = document.getElementById(id);
      if (!el) return;
      const map = L.map(el, { zoomControl: false, attributionControl: false, scrollWheelZoom: false }).setView([15.39, 98.59], 11);
      let tl = (App.isDark() ? tiles.dark() : tiles.street()).addTo(map);
      document.addEventListener("themechange", (e) => { map.removeLayer(tl); tl = (e.detail.dark ? tiles.dark() : tiles.street()).addTo(map); });
      try {
        const d = await layers();
        d.hazards.forEach((z) => hazardCircle(z).addTo(map));
        d.households.filter((h) => h.tier === "red").forEach((h) => householdMarker(h).addTo(map));
        d.landmarks.forEach((l) => landmarkMarker(l).addTo(map));
        const b = L.latLngBounds(d.households.map((h) => [h.lat, h.lng]));
        if (b.isValid()) map.fitBounds(b.pad(0.15));
      } catch (e) {
        el.innerHTML = '<div class="p-6 text-sm muted">โหลดแผนที่ไม่สำเร็จ: ' + esc(e.message) + "</div>";
      }
      setTimeout(() => map.invalidateSize(), 400);
      return map;
    },

    async full(id) {
      const map = L.map(id, { zoomControl: false, preferCanvas: true }).setView([15.39, 98.59], 11);
      L.control.zoom({ position: "bottomright" }).addTo(map);
      L.control.scale({ imperial: false, position: "bottomleft" }).addTo(map);
      const bases = { street: tiles.street(), satellite: tiles.satellite(), dark: tiles.dark() };
      let base = App.isDark() ? "dark" : "street";
      bases[base].addTo(map);

      const d = await layers();
      const groups = {
        red: L.layerGroup(d.households.filter((h) => h.tier === "red").map(householdMarker)),
        yellow: L.layerGroup(d.households.filter((h) => h.tier === "yellow").map(householdMarker)),
        green: L.layerGroup(d.households.filter((h) => h.tier === "green").map(householdMarker)),
        landmarks: L.layerGroup(d.landmarks.map(landmarkMarker)),
        hazards: L.layerGroup(d.hazards.map(hazardCircle)),
        // ขอบเขตแปลงกลุ่มบ้าน (ถ้ามี) · เส้นประ = ประมาณจากหมุดครัวเรือน
        boundaries: L.layerGroup(
          d.subvillages.filter((s) => s.boundary).map((s) =>
            L.geoJSON(s.boundary, {
              style: { color: s.boundary_source === "auto" ? "#475569" : "#1e3a8a", weight: 2, dashArray: s.boundary_source === "auto" ? "5 5" : null, fill: true, fillOpacity: 0.04 },
              interactive: false,
            })
          )
        ),
        villages: L.layerGroup(
          d.subvillages.map((s) =>
            L.marker([+s.base_lat, +s.base_lng], {
              icon: L.divIcon({ className: "", html: `<div style="transform:translate(-50%,-140%);white-space:nowrap;background:#fff;color:#1a1c21;font:600 11px 'IBM Plex Sans Thai',sans-serif;padding:2px 7px;border-radius:5px;border:1px solid #cdcbc3;box-shadow:0 1px 2px rgba(0,0,0,.12)">${esc(s.subvillage_name_th)} · ม.${s.moo_no}</div>`, iconSize: [0, 0] }),
              interactive: false,
            })
          )
        ),
      };
      Object.values(groups).forEach((g) => g.addTo(map));
      const b = L.latLngBounds(d.households.map((h) => [h.lat, h.lng]));
      if (b.isValid()) map.fitBounds(b.pad(0.12));

      /* ตัวชี้วัดรายกลุ่มบ้าน: ระบายสีทั้งแปลงถ้ามีขอบเขต ไม่มีก็ใช้วงกลมที่จุดกลาง (ขนาด = จำนวนคน) · สี = เทียบค่าเป้าหมาย */
      let indLayer = null;
      const css = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
      const indicator = (key) => {
        if (indLayer) { map.removeLayer(indLayer); indLayer = null; }
        if (!key) return null;
        const t = (d.targets || {})[key] || { direction: key === "red" ? "down" : "up", target: null, label: key };
        const tg = t.target === null ? null : +t.target;
        const grade = (v) => {
          if (v === null || tg === null) return css("--text-3");
          if (t.direction === "down") return v <= tg ? css("--good") : v <= tg * 1.5 ? css("--warn") : css("--crit");
          return v >= tg ? css("--good") : v >= tg - 15 ? css("--warn") : css("--crit");
        };
        const maxN = Math.max(1, ...d.subv_stats.map((s) => s.n));
        indLayer = L.layerGroup(d.subv_stats.map((s) => {
          const v = s.v[key];
          const col = grade(v);
          const shape = s.boundary
            ? L.geoJSON(s.boundary, { style: { color: "#fff", weight: 2, fillColor: col, fillOpacity: 0.5 } })
            : L.circleMarker([s.lat, s.lng], { radius: 14 + Math.sqrt(s.n / maxN) * 26, color: "#fff", weight: 2, fillColor: col, fillOpacity: 0.55 });
          const c = shape.bindPopup(`<div style="min-width:200px"><b>${esc(s.name)}</b> · ม.${s.moo}<div style="font-size:12px;color:#64748b">${esc(t.label || key)}</div>
              <div style="font-size:20px;font-weight:700;color:${col}">${v === null ? "—" : v + "%"}</div>
              <div style="font-size:12px">เป้าหมาย ${tg === null ? "—" : (t.direction === "down" ? "≤ " : "≥ ") + tg + "%"} · n = ${s.n} คน · คะแนนเฉลี่ย ${s.avg}</div></div>`);
          const lbl = L.marker([s.lat, s.lng], { interactive: false, icon: L.divIcon({ className: "", iconSize: [0, 0], html: `<div style="transform:translate(-50%,-50%);font:700 12px 'IBM Plex Sans Thai',sans-serif;color:#111;text-shadow:0 0 3px #fff,0 0 3px #fff">${v === null ? "—" : Math.round(v) + "%"}</div>` }) });
          return L.layerGroup([c, lbl]);
        })).addTo(map);
        return { label: t.label, target: tg, direction: t.direction, polygons: d.subv_stats.filter((s) => s.boundary).length, total: d.subv_stats.length };
      };

      return {
        map, data: d,
        indicator,
        toggle(key, on) { on ? groups[key].addTo(map) : map.removeLayer(groups[key]); },
        base(name) { if (name === base) return; map.removeLayer(bases[base]); base = name; bases[base].addTo(map); },
        flyTo(lat, lng, z = 14) { map.flyTo([lat, lng], z, { duration: 1.4 }); },
        fit() { map.flyToBounds(b.pad(0.12), { duration: 1.2 }); },
      };
    },
  };
  window.SbMap = SbMap;
})();
