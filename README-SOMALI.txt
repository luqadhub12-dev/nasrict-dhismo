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


CUSBOONAYSIIN: MAGAC-RAADIN IYO CODE AUTO-FILL

- Maamulka Goobaha > Ku dar Waax: markaad qorto qayb ka mid ah magac waax hore loo soo geliyey, liis ayaa kuu soo baxaya. Dooro magaca saxda ah, magaca oo dhamaystiran iyo code-kiisa ayaa si toos ah u buuxsamaya.
- Maamulka Goobaha > Ku dar Laan: isla habkaas ayaa u shaqaynaya laamaha hore loo diiwaangeliyey.
- Liiska waaxyaha wuxuu muujinayaa degmada iyo gobolka; liiska laamuhu wuxuu muujinayaa waaxda iyo degmada, si magacyo isku mid ah loo kala garto.
- Haddii magaca hore uga jiro isla degmada/waaxda la doortay, nidaamku wuxuu ku tusayaa code-kiisa halkii uu nuqul labaad samayn lahaa.
- Soo geli CSV-ga Degmooyinka iyo Waaxyaha marka hore. Autocomplete-ku wuxuu ka akhrinayaa xogta GEO ee browser-kan.
- Kaydinta wali waa localStorage ee browser-ka. Qalab kasta wuxuu u baahan yahay import u gaar ah ilaa database dhexe lagu xiro.

DEPLOY: Ku beddel index.html, nasrict-interface.html, iyo public/nasrict-interface.html faylasha la socda. Ilaali Dockerfile iyo faylasha Laravel.


CUSBOONAYSIIN: TIRTIRIDDA WAAXAHA IYO LAAMAHA

Meesha laga helo:
1. Fur Maamulka Goobaha.
2. Hoos ugu dhaadhac qaybta “6. Maamulka, sixidda iyo tirtiridda goobaha”.
3. Waxaad ka raadin kartaa degmo, waax, laan ama code.
4. Riix “Tirtir laan” si aad u tirtirto laan khaldan.
5. Riix “Tirtir waax” si aad u tirtirto waax iyo laamaheeda. Nidaamku wuxuu weydiinayaa xaqiijin.
6. Haddii waaxda ama laanta lagu isticmaalay diiwaanno dhisme/dhul, nidaamku wuu xannibayaa tirtiridda si uusan u dhaawicin diiwaannadaas. Marka hore sax diiwaannada goobtaas isticmaalaya.
7. Tirtiridda degmada sidoo kale waxay u baahan tahay xaqiijin, waxaana laga hortagayaa haddii ay ku xiran tahay diiwaanno jira.

Fiiro: xogtu wali browser-ka ayay ku kaydsan tahay. Isbeddelka ka muuqda browser-kan keliya ayuu saameeyaa ilaa database dhexe lagu xiro.
