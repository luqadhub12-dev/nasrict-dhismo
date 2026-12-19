NASRICT update for GitHub + Render

1) Replace public/nasrict-interface.html in the repository with this file.
   This is the Laravel/Render interface. It includes the administration submenu
   (Maamulka > Goobaha / Shaqaalaha) and the corrected certificate layout.

2) Replace the repository-root index.html with this package's index.html.
   GitHub Pages is static hosting and cannot execute Laravel/PHP. The redirect
   makes the GitHub Pages URL open the live Render application instead of the
   old standalone index page. The root nasrict-interface.html is also a redirect
   for anyone opening that old static entry point directly.

3) No migration is included or required. Do not run php artisan migrate for this update.

Important: the certificate CSS has been reworked to use fixed CSS Grid proportions
so the QR/Plus Code panel, photos, barcode, director block, and legal notice retain
separate areas at desktop, tablet, and mobile sizes. Verify it in Render after deploy.
