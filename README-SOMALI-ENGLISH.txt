NASRICT | SOMALI + ENGLISH + CERTIFICATE LAYOUT LOCKED

WHAT CHANGED
- The main NASRICT interface now shows Somali and English labels for navigation, headings, form labels and common actions.
- The printed building/land certificate retains the supplied portrait layout: data table at upper left, owner/building photos at right, code/QR/Plus Code panel at lower left, barcode and director beneath the photos, and legal notice across the bottom.
- The certificate preview scales proportionally to mobile screen width. The print version is A4 portrait.
- Existing registration, CSV, autocomplete, edit/delete and administration code from the source file is retained.

GITHUB / RENDER
1. Keep the existing Laravel files. Do not replace or delete Dockerfile, routes, bootstrap, config or storage.
2. Replace the repository root index.html with this package's index.html only if using GitHub Pages.
3. For the Render Laravel view, replace public/nasrict-interface.html with this package's public/nasrict-interface.html.
4. Copy manifest.webmanifest and sw.js to the same public folder as the HTML entrypoint. Copy icon-192.png and icon-512.png there too.
5. Commit and push to the same branch that Render deploys.

NOTE
This update is a front-end HTML/CSS/JS change. It does not add a central database or server-side authentication. Existing browser localStorage behavior is unchanged. The visual barcode pattern remains presentation-only unless connected to a real barcode encoder.
