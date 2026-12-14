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


## Mobile design, certificate seal/hologram and geography administration
- Responsive interface for phones, tablets and desktop.
- Owner/person photo uses `object-fit: contain`; building photo uses `object-fit: cover`.
- Certificate preview is shown before printing and prints in A4 portrait.
- An administrator can upload the organization's authorized official stamp and a supplied hologram image from **Maamulka Goobaha**.
- If no approved stamp file is provided, the stamp area remains blank.
- Hologram artwork is decorative unless replaced with a real, organization-issued security feature.
- Add regions, districts, waaxyo and branches with name and two-character code from **Maamulka Goobaha**.
- Newly added geography appears in the registration form.
- Current geography, stamp and registration data are browser-local (`localStorage`); a central Laravel/MySQL service is required for shared multi-user data.


## Certificate wording update
NASRICT-DHISMO CERTIFICATE TEXT UPDATE

- Cinwaanka shahaadada: WARQADDA DIWAANGALINTA DHISMAHA & DHULKA.
- Cinwaanka English: Land & Building Registration Certificate.
- Meeshii shaabadda, haddii aan shaabad muuqaal ah la gelin, waxaa muuqanaya “JAMHUURIYADDA FEDERAALKA SOOMAALIYA”.
- Shaabad rasmi ah oo sawir ah waxaa weli lagu dari karaa Maamulka Goobaha.



## Latest Frontend Functions
- New registrations start with a blank form. After saving, the form resets for the next record.
- Select **Dhisme** or **Dhul** to choose the correct property category and photo label.
- Telephone inputs include a country calling-code selector. Somalia **+252** is the default.
- Records have **Preview**, **Edit**, and **Delete** actions.
- Certificate has a preview step before printing and is formatted for A4 portrait.
- The official Republic name is above the title. The stamp area stays blank until an authorized stamp image is uploaded.
- The **Users** tab stores a local staff roster with admin, agent and verifier roles.
- The **Admin** tab shows counts and provides JSON backup/restore.
- The **Maamulka Goobaha** tab lets an operator add regions, districts, waaxyo and laamo.

## Important deployment limitation
The Users and Admin pages in this GitHub Pages build are browser-local management screens, not secure authentication or server-side access control. Records, users, geography and certificate images are saved in localStorage on the current browser. For secure multi-user operation, connect the frontend to Laravel authentication, policies and a MySQL database on PHP hosting. Do not use this public static build to store confidential citizen data.


## Qodobka isbeddelka lahaanshaha iyo hantida
Shahaadadani waxay ku salaysan tahay xogta ku jirta diiwaanka rasmiga ah. Waa in dib loo hubiyaa lana cusboonaysiiyaa marka dhulka ama dhismaha la iibiyo, la hibeeyo, dhaxal lagu wareejiyo ama si kale loo beddelo lahaanshihiisa; sidoo kale marka wax laga beddelo qaab-dhismeedka, cabbirka, xuduudaha ama isticmaalka hantida. Isbeddel kasta waa in loo soo gudbiyaa hay’adda awoodda u leh. Wax-ka-beddelka, cusboonaysiinta, beddelka ama burinta shahaadadan waxaa samayn karta oo keliya hay’adda awoodda u leh, kadib hubin iyo tixgelin dukumentiyada rasmiga ah ee taageeraya. Shahaadadani keligeed ma aha dukumenti wareejin lahaansho, mana beddelayso waraaqaha ama caddeymaha lahaanshaha ee sharciga ah.


## Certificate layout fit update
CERTIFICATE LAYOUT FIT UPDATE

- Widened certificate details column to accommodate longer names and longer field values.
- Long text wraps instead of clipping or overflowing.
- Reduced owner/person and building/land photo size while preserving fit behavior.
- Reduced barcode dimensions and moved House/Land Record ID and explanatory text beneath the barcode.
- Reduced stamp and certificate side-panel dimensions to preserve usable page space.
- Added compact A4 print rules and responsive mobile overrides.


## Cusboonaysiinta codsiga 2026-12-14

Faahfaahinta isbeddellada, xaddidaadaha kaydinta iyo tallaabooyinka Render ka eeg `UPDATE-2026-12-14-REQUESTED-CHANGES-SO.md`. Foomku wuxuu xogta ku kaydiyaa localStorage ilaa backend database API si buuxda loogu xiro.
