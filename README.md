# Nasrict — Diiwaanka Dhismayaasha (Banaadir)

Nidaam diiwaangelinta dhismayaasha oo raacaya presentation-ka *NASRI_Final*.

## Waxa ku jira
| Meel | Waxa uu yahay |
|------|---------------|
| `index.html` | Bog web/mobile oo hal fayl ah: goob (degmo→waax→laan→daris), lambarka dhismaha, GPS (lat/lng → Plus Code), sawirka milkiilaha iyo dhismaha, qofka masuulka ah, liis iyo hubin. |
| `laravel/` | Qaybta server-ka (Laravel + Backpack + Sanctum): migrations, House ID, Plus Code, API, hubinta, amniga. Eeg `laravel/INDEX.md`. |

## Isku day index.html
Fur `index.html` browser-ka, ama (si GPS iyo kamarada u shaqeeyaan) ku fur **HTTPS** — tusaale GitHub Pages:
Settings → Pages → Deploy from a branch → `main` / `/ (root)`.

## Muhiim
- Repo-gan ka dhig **Private**. Ha geliin xog dhab ah (magacyo, taleefanno, sawirro) gudaha repo-ga.
- `index.html` hadda wuxuu isticmaalaa xog tusaale ah iyo `localStorage`; ku xir API-ga `laravel/` si loo wadaago.


## Wax-ka-beddelka iyo shahaadada
- Liiska diiwaanka ka fur diiwaanka si aad u aragto shahaadada dhismaha.
- Shahaadada waxaa laga daabici karaa batoonka **Daabac Shahaadada** iyadoo loo diyaariyey A4 landscape.
- Batoonka **Wax ka beddel diiwaanka** wuxuu furaa foomka, xogta hore iyo sawirrada waa la soo buuxiyaa.
- Latitude iyo Longitude gacanta ayaa loo sixi karaa haddii GPS-ku qaldo. Tusaale: `2.026699`, `45.321372`.
- QR code-ka shahaadada waxaa browser-ka ku abuura qrcodejs; xogta coordinates-ka looma diro adeeg QR dibadeed.

**Xusuusin:** Noocan GitHub Pages wuxuu xogta ku kaydiyaa `localStorage` ee browser-ka. Isbeddellada kuma wadaagaan qalabyo kala duwan ilaa frontend-ka lagu xiro Laravel API iyo database.
