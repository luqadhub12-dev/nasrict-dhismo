# NASRICT-DHISMO: tilmaamo muhiim ah

## Waxa la ilaaliyey
- `index.html`-kii asalka ahaa lama beddelin.
- Faylasha Laravel snippets-kii hore lama beddelin.
- Interface-ka asalka ah waxaa nuqul ahaan loogu diyaariyey `public/nasrict-interface.html` si Laravel u soo bandhigo isla muuqaalka.

## Waxa lagu daray
- Laravel 12 project skeleton.
- `composer.json`, `artisan`, `bootstrap/app.php`, `public/index.php`, routes iyo config.
- Dockerfile PHP 8.4.
- `bootstrap/cache` iyo storage directories waxaa la abuuraa ka hor `composer install`, si loo xalliyo qaladkii Render.

## Xaddidaad muhiim ah
Interface-ka asalka ahi wuxuu adeegsadaa localStorage. Sidaas darteed xogtu weli browser-ka ayay ku kaydsanaysaa. ZIP-kan ma sheeganayo in API/database sync ama login ammaan ah la dhammaystiray. Qaybaha Laravel ee ku jira `laravel/` waa snippets hore, mana aha in loo qaato kuwo si toos ah u shaqaynaya ilaa la dhexgeliyo oo la tijaabiyo.

## Render
- Root Directory: bannaan (repository root).
- Dockerfile Path: `./Dockerfile`.
- Docker Build Context Directory: `.`.
- Docker Command: bannaan, isticmaal CMD-ka Dockerfile.
- Health Check Path: `/health`.
- Ku xiro PostgreSQL marka backend-ka database la hawlgelinayo.
- Ha gelin token ama password gudaha GitHub.
