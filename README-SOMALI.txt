NASRICT-DHISMO CSV IMPORT UPDATE

Waxa ku jira:
- data/NASRICT-DEGMOYIN-CSV-UPLOAD.csv: 10 degmo oo wata code, gobol Banaadir, diiwaangaliye iyo taariikh.
- data/NASRICT-WAAXOOYIN-CSV-UPLOAD.csv: 10 waax oo wata degmada ay ka tirsan yihiin, code, diiwaangaliye iyo taariikh.
- data/*TEMPLATE.csv: templates madhan oo xog cusub lagu buuxin karo.
- index.html iyo nasrict-interface.html: interface-ka leh badhamada CSV upload.
- public/nasrict-interface.html: copy-ga Render.
- manifest.webmanifest iyo sw.js, icons: PWA.

SIDA LOO ISTICMAALO:
1. Fur Maamulka Goobaha.
2. Marka hore upload garee NASRICT-DEGMOYIN-CSV-UPLOAD.csv.
3. Kadib upload garee NASRICT-WAAXOOYIN-CSV-UPLOAD.csv.
4. CSV-ga waaxyaha, magaca degmada waa inuu la mid noqdaa degmada jirta.
5. Upload-ku waa MERGE: magacyada jira wuu cusboonaysiin karaa, laamaha hore ma tirtirayo.
6. Koodhadhku waa laba xaraf/lambar sida xogta hadda jirta.

GITHUB / RENDER:
- GitHub root: ku beddel index.html, kuna dar nasrict-interface.html, manifest.webmanifest, sw.js, icon-192.png, icon-512.png.
- Render public/: ku beddel public/nasrict-interface.html, kuna dar public/manifest.webmanifest, public/sw.js, public/icon-192.png, public/icon-512.png.
- Ha tirtirin Dockerfile, public/index.php, routes, config ama faylasha kale ee Laravel.

MUHIIM:
Xogta goobaha weli waxaa lagu kaydiyaa localStorage ee browser-ka. CSV import-ku wuxuu ku kaydiyaa browser-ka aad ku upload-gareyso oo keliya; si ay shaqaalaha oo dhan ula wadaagaan xogta, backend iyo database dhexe ayaa loo baahan yahay.
