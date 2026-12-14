# Render.com — sida loo shaqeeyo

## Waxa la saxay
1. **APP_KEY** — la'aanteed Laravel wuxuu bixiyaa 500 bogga hore. `start.sh` ayaa hadda abuura mid ku-meel-gaar ah haddii aan la dhigin.
2. **start.sh** — hubiya folders-ka storage, ka dibna bilaabo server-ka PORT-ka Render.
3. **config/view.php** — lagu daray (la'aanteed bogagga qaladka way dhacaan).
4. **trustProxies** — HTTPS-ka Render si sax ah u shaqeeyo.
5. **render.yaml** — Blueprint (ikhtiyaari).

## APP_KEY dhig (lagama maarmaan ah si joogto ah)
Kombuyuutarka (PHP leh): `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`
Kadibna Render > Service > Environment > Add: `APP_KEY` = qiimaha la soo saaray.

## Settings
- Language: Docker | Root Directory: bannaan | Dockerfile Path: `./Dockerfile`
- Health Check Path: `/health`
- Ha geli `.env` GitHub (waa ka go'an `.dockerignore`).

## Xusuus
Xogta interface-ka weli waa `localStorage` (browser kasta gooni). Server-ka lama dhex-galin.
