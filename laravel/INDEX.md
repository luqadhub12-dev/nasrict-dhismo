# INDEX – Nasrict Dhismayaasha (raacaya NASRI_Final.pptx)

## 1. Rakibaad (kala hor fuli)
| # | Tallaabo | Amar / Fayl |
|---|----------|-------------|
| 1 | Ku koobi faylasha Laravel | `app/`, `database/`, `resources/`, `routes/`, `config/` |
| 2 | Provider | `config/app.php` -> `App\Providers\DhismoServiceProvider::class` |
| 3 | Disk gaar ah | `config/dhismo_filesystems_snippet.php` -> `config/filesystems.php` |
| 4 | Web routes | `routes/dhismo_web.php` -> `routes/backpack/custom.php` |
| 5 | Migration | `php artisan migrate` |
| 6 | Doorarka | `php artisan db:seed --class=DhismoRolesSeeder` |
| 7 | Guuritaan | `php artisan houses:import-legacy --dry` kadibna la'aan `--dry` |
| 8 | Tijaabo | `vendor/bin/phpunit tests/HouseIdTest.php` |

Paketooyin: `laravel/sanctum`, `spatie/laravel-permission`, `backpack/crud`.

## 2. Faylasha iyo Slide-ka ay daboolaan
| Slide | Mawduuc | Fayl |
|-------|---------|------|
| 2-3 | Xog hal meel, Web/App kala shaqo | `routes/dhismo.php`, `Http/Controllers/Api/HouseController.php` |
| 4 | Foomka | `Http/Requests/StoreHouseRequest.php`, `resources/js/house-form.js` |
| 5 | Location (gobol>degmo>waax>laan>daris) | `Models/BuildingHouse.php`, shaandhooyinka `Admin/HouseCrudController.php` |
| 6 | House ID | `Services/HouseIdService.php` |
| 7 | GPS = Plus Code (lambarka ayaa la muujiyaa; lat/lng gudaha) | `Services/PlusCode.php` (encode/decode), `resources/js/pluscode.js`, `BuildingHouse::saving` |
| 8 | Masuulka | `house_occupants` migration, qaybta `occupant.*` ee Request-ka |
| 9 | Sawirrada | `HouseController::photo`, `Providers/DhismoServiceProvider.php` (route sawir gaar ah) |
| 10 | Warqadda | `resources/views/admin/house_letter.blade.php` |
| 11 | Socodka 7 tallaabo | `house-form.js` (`getGps`, `prepare`, `submit`, `uploadPhoto`) |
| 12 | Hubinta | `Services/HouseVerifier.php`, `HouseController::verify` |
| 13 | Amniga | `Policies/BuildingHousePolicy.php`, `Models/AuditLog.php`, `DhismoRolesSeeder.php` |
| 14 | Dashboard | `HouseController::stats`, `resources/views/admin/dashboard.blade.php` |

## 2b. Bogga web-ka (hal fayl)
| Fayl | Waxa uu yahay |
|------|---------------|
| `public/index.html` | Bog isku-filan: Guudmar, Diiwaangeli dhisme (goob, lambarka dhismaha, GPS = Plus Code, dadka: milkiile/deggane/wakiil), Liiska + hubinta. Hadda wuxuu isticmaalaa xog tusaale ah iyo `localStorage`; si loogu xiro API-ga, beddel `houses.push(...)` codsi `POST /api/houses`, `GEO` -> xogta server-ka. |

## 3. API (Sanctum)
`GET /api/houses/stats` · `GET /api/houses/check` · `GET /api/houses` · `POST /api/houses` · `POST /api/houses/{id}/photos` · `POST /api/houses/{id}/verify`

## 4. Xaaladda
- La tijaabiyey: Plus Code JS (`2.026687, 45.321382` => `6HJ728GC+MH`).
- Aan la orin (PHP lama helin): migrations, controllers, views. Marka hore `migrate` iyo `phpunit`.
