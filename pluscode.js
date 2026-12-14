// Plus Code (Open Location Code, 10 digit) – isla algorithm-ka PHP-ga (App\Services\PlusCode)
const A = '23456789CFGHJMPQRVWX';
export function encode(lat, lng) {
  let la = Math.round(Math.min(Math.max(lat, -90), 89.999999) * 1e6 + 90e6);
  let ln = Math.round((((lng + 180) % 360) + 360) % 360 * 1e6);
  la = Math.floor(la / 125); ln = Math.floor(ln / 125);      // 1/8000 degree units
  let code = '';
  [160000, 8000, 400, 20, 1].forEach((d, i) => {
    code += A[Math.floor(la / d) % 20] + A[Math.floor(ln / d) % 20];
    if (i === 3) code += '+';
  });
  return code;
}
export const mapsUrl = (lat, lng) => `https://www.google.com/maps?q=${lat},${lng}`;

// Plus Code -> GPS (bartamaha qaybta ~14m)
export function decode(code) {
  const c = code.trim().toUpperCase().replace('+', '');
  if (!/^[23456789CFGHJMPQRVWX]{10}$/.test(c)) throw new Error('Plus Code khaldan');
  let la = 0, ln = 0;
  [160000, 8000, 400, 20, 1].forEach((d, i) => { la += A.indexOf(c[2 * i]) * d; ln += A.indexOf(c[2 * i + 1]) * d; });
  return { lat: +((la + 0.5) / 8000 - 90).toFixed(6), lng: +((ln + 0.5) / 8000 - 180).toFixed(6) };
}
// Muuji Plus Code-ka halkii GPS-ka: <span id="pc"> ku dhig lambarka
export function showPlusCode(el, lat, lng) {
  if (lat == null || lng == null) { el.textContent = '—'; return null; }
  const code = encode(lat, lng);
  el.innerHTML = `<b style="font-size:1.4em;letter-spacing:1px">${code}</b> <a target="_blank" href="${mapsUrl(lat, lng)}">Khariidad</a>`;
  return code;
}
