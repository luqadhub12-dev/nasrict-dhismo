// Foomka diiwaangelinta (Web PWA / App WebView) – isla API. Slide 4, 5, 6, 7, 11
import { encode, decode, mapsUrl, showPlusCode } from './pluscode.js';

const api = (u, o = {}) => fetch('/api' + u, { credentials: 'same-origin', ...o,
  headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(o.headers || {}) } }).then(async r => {
    const j = await r.json().catch(() => ({})); if (!r.ok) throw j; return j; });

export function getGps() {                       // Tallaabo 5: Qabso GPS
  return new Promise((ok, no) => navigator.geolocation.getCurrentPosition(
    p => ok({ lat: +p.coords.latitude.toFixed(6), lng: +p.coords.longitude.toFixed(6) }), no,
    { enableHighAccuracy: true, timeout: 15000 }));
}

export async function prepare(laanId, daris, lat, lng) {   // Tallaabo 3-4: aqoonso + lambar
  const q = new URLSearchParams({ laan_id: laanId, daris, ...(lat ? { lat, lng } : {}) });
  const r = await api('/houses/check?' + q);
  return { nextNumber: r.next_number, nearby: r.nearby, plus: lat ? encode(lat, lng) : null, maps: lat ? mapsUrl(lat, lng) : null };
}

export const submit = body => api('/houses', { method: 'POST', body: JSON.stringify(body) });   // Tallaabo 6-7
export async function uploadPhoto(houseId, kind, file, gps) {
  const f = new FormData(); f.append('kind', kind); f.append('photo', file);
  if (gps) { f.append('lat', gps.lat); f.append('lng', gps.lng); }
  const r = await fetch(`/api/houses/${houseId}/photos`, { method: 'POST', body: f, headers: { Accept: 'application/json' }, credentials: 'same-origin' });
  if (!r.ok) throw await r.json(); return r.json();
}

// GPS -> Plus Code (lambarka ayaa la muujiyaa, ma aha lat/lng): ku dar <span id="pluscode"></span>
export async function captureAndShow(el = document.getElementById('pluscode')) {
  const g = await getGps();
  g.plus_code = showPlusCode(el, g.lat, g.lng);
  return g;                         // {lat, lng, plus_code} -> ku dar submit()
}
// Haddii GPS la'aan, qofku wuxuu qori karaa Plus Code -> lat/lng
export const fromPlusCode = code => { const g = decode(code); g.plus_code = encode(g.lat, g.lng); return g; };
