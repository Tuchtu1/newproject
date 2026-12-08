/* Offline-First field survey — IndexedDB queue + client-side vulnerability scorer (Blueprint §3.1, §7.1) */
const DB_NAME = "sbpac_offline_cis";
const STORE_NAME = "pending_surveys";
const ROSTER_STORE = "roster"; // รายชื่อประชากรสำหรับค้นหาตอนไม่มีสัญญาณ

function openOfflineDB() {
  return new Promise((resolve, reject) => {
    const req = indexedDB.open(DB_NAME, 2);
    req.onupgradeneeded = (e) => {
      const db = e.target.result;
      if (!db.objectStoreNames.contains(STORE_NAME)) {
        db.createObjectStore(STORE_NAME, { keyPath: "local_uuid" });
      }
      if (!db.objectStoreNames.contains(ROSTER_STORE)) {
        db.createObjectStore(ROSTER_STORE, { keyPath: "k" });
      }
    };
    req.onsuccess = () => resolve(req.result);
    req.onerror = () => reject(req.error);
  });
}

function uuid() {
  if (crypto.randomUUID) return crypto.randomUUID();
  return "xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx".replace(/[xy]/g, (c) => {
    const r = (Math.random() * 16) | 0;
    return (c === "x" ? r : (r & 0x3) | 0x8).toString(16);
  });
}

async function saveSurveyOffline(formDataObj) {
  const db = await openOfflineDB();
  formDataObj.local_uuid = formDataObj.local_uuid || uuid();
  formDataObj.captured_at = new Date().toISOString();
  await new Promise((res, rej) => {
    const tx = db.transaction(STORE_NAME, "readwrite");
    tx.objectStore(STORE_NAME).put(formDataObj);
    tx.oncomplete = res;
    tx.onerror = () => rej(tx.error);
  });
  return formDataObj.local_uuid;
}

async function listOfflineQueue() {
  const db = await openOfflineDB();
  return new Promise((res) => {
    const r = db.transaction(STORE_NAME, "readonly").objectStore(STORE_NAME).getAll();
    r.onsuccess = () => res(r.result.sort((a, b) => a.captured_at.localeCompare(b.captured_at)));
  });
}

async function deleteOffline(ids) {
  const db = await openOfflineDB();
  await new Promise((res) => {
    const tx = db.transaction(STORE_NAME, "readwrite");
    ids.forEach((id) => tx.objectStore(STORE_NAME).delete(id));
    tx.oncomplete = res;
  });
}
/* รายชื่อประชากร (ดาวน์โหลดตอนมีสัญญาณ เก็บในเครื่องไว้ค้นหาตอนออฟไลน์) */
async function loadRoster() {
  const db = await openOfflineDB();
  return new Promise((res) => {
    const r = db.transaction(ROSTER_STORE, "readonly").objectStore(ROSTER_STORE).get("all");
    r.onsuccess = () => res(r.result || null);
    r.onerror = () => res(null);
  });
}

async function fetchRoster() {
  const r = await fetch(App.url("field-offline/roster"), { credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest", Accept: "application/json" } });
  if (!r.ok) throw new Error("ดาวน์โหลดรายชื่อไม่สำเร็จ");
  const data = await r.json();
  const db = await openOfflineDB();
  await new Promise((res, rej) => {
    const tx = db.transaction(ROSTER_STORE, "readwrite");
    tx.objectStore(ROSTER_STORE).put({ k: "all", at: data.at, rows: data.rows });
    tx.oncomplete = res;
    tx.onerror = () => rej(tx.error);
  });
  return { at: data.at, rows: data.rows };
}

/* sync — refresh CSRF first (page may have been opened days ago), only remove records the server accepted */
async function syncOfflineQueueToServer() {
  if (!navigator.onLine) return { synced: 0, message: "ยังอยู่ในพื้นที่อับสัญญาณ" };
  const allRecords = await listOfflineQueue();
  if (allRecords.length === 0) return { synced: 0, message: "ไม่มีข้อมูลค้างซิงก์" };

  const tok = await fetch(App.url("api/v1/csrf"), { credentials: "same-origin", headers: { "X-Requested-With": "XMLHttpRequest" } });
  if (tok.status === 401) throw new Error("เซสชันหมดอายุ — กรุณาเข้าสู่ระบบใหม่ แล้วกดซิงก์อีกครั้ง (ข้อมูลยังอยู่ในเครื่อง)");
  const { hash } = await tok.json();

  const response = await fetch(App.url("api/v1/offline-sync"), {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": hash, "X-Requested-With": "XMLHttpRequest" },
    body: JSON.stringify({ records: allRecords }),
  });
  if (!response.ok) {
    const e = await response.json().catch(() => ({}));
    throw new Error(e.error || "ซิงก์ข้อมูลไม่สำเร็จ กรุณาลองใหม่เมื่อสัญญาณเสถียร");
  }
  const result = await response.json();
  await deleteOffline(result.records.map((r) => r.local_uuid));
  return result;
}

/* ย่อรูปจากกล้องให้เล็กก่อนเก็บในเครื่อง (ด้านยาวสุด 1280px, JPEG 75%) */
function compressPhoto(file, max = 1280, q = 0.75) {
  return new Promise((resolve, reject) => {
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      const s = Math.min(1, max / Math.max(img.width, img.height));
      const c = document.createElement("canvas");
      c.width = Math.round(img.width * s);
      c.height = Math.round(img.height * s);
      c.getContext("2d").drawImage(img, 0, 0, c.width, c.height);
      URL.revokeObjectURL(url);
      resolve(c.toDataURL("image/jpeg", q));
    };
    img.onerror = () => { URL.revokeObjectURL(url); reject(new Error("อ่านรูปไม่สำเร็จ")); };
    img.src = url;
  });
}

/* Client-side port of App\Libraries\VulnerabilityScorer (works with no signal) */
function scoreOffline(r) {
  const b = [];
  const age = +r.age || 0;
  const inc = +r.monthly_income_thb || 0;
  if (age >= 18) {
    if (inc < 3167) b.push(["รายได้ต่ำกว่าเกณฑ์ จปฐ.", 25]);
    else if (inc < 4000) b.push(["รายได้ใกล้เส้นเกณฑ์ จปฐ.", 12]);
  }
  if (r.legal_card_type && !r.legal_card_type.startsWith("บัตรประชาชนไทย")) b.push(["ยังไม่มีสัญชาติไทย", 18]);
  if ((r.health_right || "").includes("ไม่มีสิทธิ")) b.push(["ไร้สิทธิรักษาพยาบาล", 20]);
  else if ((r.health_right || "").includes("ท.99")) b.push(["สิทธิ ท.99", 8]);
  if ((r.electricity_source || "").includes("ไม่มีไฟฟ้า")) b.push(["ไม่มีไฟฟ้า", 15]);
  if ((r.water_source || "").includes("ลำห้วย")) b.push(["ตักน้ำจากลำห้วย", 10]);
  if (r.chronic_disease && !r.chronic_disease.includes("ไม่มีโรค")) b.push(["มีโรคประจำตัว", 12]);
  const g = r.vulnerability_group || "กลุ่มทั่วไป";
  if (g !== "กลุ่มทั่วไป") {
    const specific = ["ผู้พิการ", "ผู้สูงอายุมีโรคเรื้อรัง", "หญิงตั้งครรภ์", "เด็กวัยเรียนเฝ้าระวังโภชนาการ"].some((x) => g.includes(x));
    b.push([specific ? "กลุ่มเปราะบางเฉพาะ" : "กลุ่มเปราะบางอื่น", specific ? 18 : 10]);
  }
  const score = Math.min(100, b.reduce((a, x) => a + x[1], 0));
  return { score, tier: score >= 55 ? "red" : score >= 30 ? "yellow" : "green", breakdown: b };
}
