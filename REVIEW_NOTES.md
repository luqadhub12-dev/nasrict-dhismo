# Nasrict-Dhismo: natiijada dib-u-eegista

## Waxa la beddelay
- `index.html`: GPS-ka waxaa laga beddelay hal cabbir (`getCurrentPosition`) loona beddelay cabbirro isdaba-joog ah (`watchPosition`).
- GPS-ku wuxuu isku dayayaa ilaa 45 ilbiriqsi, wuxuuna dooranayaa cabbirka ugu saxnaanta badan.
- Haddii saxnaanta GPS-ku ka badan tahay 100 mitir, coordinates iyo Plus Code waa la tusayaa, balse diiwaanka lama kaydinayo.
- Xadka 100 mitir waa la hayey si looga fogaado diiwaangelin goob aan la hubin.

## Xaaladda mashruuca sida uu ZIP-ku ahaa
- `index.html` wuxuu adeegsadaa `localStorage`; xogta lama wadaago qalabyo kala duwan, mana aha database dhexe.
- `laravel/` wuxuu ka kooban yahay faylal lagu dhex darayo Laravel app hore u jira, mana aha Laravel project buuxa oo iskiis u rakiban.
- `laravel/INDEX.md` wuxuu sheegayaa in la isticmaalo Laravel Sanctum, Spatie Permission iyo Backpack.
- Migration-ka wuxuu ku tiirsan yahay jadwallo hore u jira sida `users`, `laans`, `sub_districts` iyo `categories`.
- `Laan`, `District` iyo `SubDistrict` Models laguma darin ZIP-kan.
- PHP snippet-ka `laravel/config/dhismo_filesystems_snippet.php` waa qayb config ah oo lagu dhex darayo `config/filesystems.php`, mana aha PHP file madax-bannaan.
- JavaScript-ka `index.html` wuxuu ka gudbay hubinta syntax-ka Node.js.
- 23 PHP files oo madax-bannaan waxay ka gudbeen `php -l`. PHP config snippet-ka si gooni ah looma lint-gareyn karo sababtoo ah waa array fragment.

## Arrimaha u baahan in la dhammeystiro ka hor isticmaal rasmi ah
1. Ku xidh `index.html` API-ga Laravel, halkii uu ku tiirsanaan lahaa `localStorage`.
2. Ku dar Laravel project skeleton iyo Composer dependencies sax ah, ama geli faylashan Laravel app hore u jira.
3. Ku dar Models-ka iyo migrations-ka xogta gobollada, degmooyinka, waaxyaha iyo laamaha.
4. Xaddid API list/stats/check/photo routes iyadoo lagu salaynayo roles iyo ownership.
5. Ku dar authorization gudaha `HouseController::photo`, si user aan loo oggolayn uusan sawir ugu lifaaqi karin guri kale.
6. Tijaabi migrations, API, uploads iyo role permissions gudaha Laravel server dhab ah.
7. Ka dhig GitHub repository-ga Private ka hor inta aan lagu darin xog shaqsiyeed ama sawirro dad.

## Hosting
- GitHub Pages: frontend static ah oo keliya.
- Laravel + MySQL: waxay u baahan yihiin PHP hosting/server iyo database.
- GitHub Pages ma fulin karo PHP ama Laravel.
