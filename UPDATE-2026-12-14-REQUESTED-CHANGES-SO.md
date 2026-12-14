# Nasrict-Dhismo: cusboonaysiinta codsiga

## Isbeddellada interface-ka
- Shahaadada waxaa loo dejiyey A4 Portrait (210 × 297 mm), iyadoo la ilaalinayo astaanta qaranka, cinwaanka, shaabadda/hologram-ka, sawirrada, barcode-ka, QR code-ka iyo GPS/Plus Code.
- GPS-ka waa laga qariyey foomka diiwaangelinta. Marka la kaydinayo, browser-ku wuxuu codsanayaa GPS cusub; haddii qofku diido ama GPS-ku aanu helin goob, kaydinta waa la joojinayaa.
- Habka muuqda: goobta (gobol, degmo, waax, laan, daris, lambarka dhismaha), nooca hantida iyo cabbirka, macluumaadka qofka, sawirrada, kadibna batoonka Kaydi.
- Balac × dherer wuxuu xisaabiyaa bedka m². Tirada dabaqyada waxay muuqataa marka nooca hantidu yahay Dabaq.
- Sawirrada qofka iyo dhismaha/dhulka waa khasab ka hor kaydinta.
- Marka Kaydi la riixo, interface-ka hadda jira wuxuu ku kaydiyaa browser-ka iyadoo la adeegsanayo localStorage.

## Xaddidaadaha aan la qarin
- localStorage waa kaydka browser-ka ee qalabkaas. Xogtu si toos ah uguma wada gudubto qalab kale, shaqaale kale ama server-ka Render.
- Laravel scaffold-ka iyo snippets-ka ku jira `laravel/` waa saldhigyo/integration references. Ma aha API backend dhamaystiran oo frontend-ka hadda si toos ah ugu xiran, mana jiraan migration-yo la isku waafajiyey oo xaqiijinaya database-ka oo dhan.
- Sidaas darteed ha gelin xog muwaadiniin oo dhab ah ilaa authentication, authorization, database migrations, private photo storage, backup iyo API integration la dhammeeyo lana tijaabiyo.
- GPS browser-ka laguma khasbi karo inuu Settings-ka telefoonka iskiis u furo. App-ku wuu codsan karaa oggolaansho, wuuna joojin karaa save haddii Location aan la oggolaan.

## Render
- Root directory: repository root.
- Runtime: Docker, iyadoo `Dockerfile` ku jiro root.
- Health check: `/health`.
- `APP_KEY` ku dar Render Environment adiga oo isticmaalaya qiime sir ah oo aad adigu soo saarto. Ha gelin GitHub.
- Database-ka PostgreSQL iyo migration-yada ha lagu darin xogta live ilaa schema-ga si gaar ah loo xaqiijiyo.
