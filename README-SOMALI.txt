NASRICT-DHISMO: Certificate Layout Repair

Waxa uu sameynayo:
- Hal naqshad 3:4 portrait ah oo la mid ah tixraaca.
- Xogta bidix kore, code/QR/Plus Code bidix hoose.
- Sawirka qofka iyo dhismaha, barcode, iyo Agaasimaha tiirka midig.
- Digniinta sharciga ah hoosta.
- Mobile, tablet iyo desktop: isla layout-ka, cabbir ahaan si isle'eg ayuu u yaraanayaa.
- Wuxuu joojinayaa JavaScript-kii si otomaatig ah u yareynayey font-size-ka.
- Wuxuu saxayaa xisaabinta ballaca Code 128 barcode-ka si calaamadaha boosaska aysan u dhalin ballac taban.
- Qoraalka digniinta hoose wuxuu la mid yahay tixraaca aad dirtay.
- Waxaa la saaray xariiqa kala-soocidda ee ka koreeya qoraalka Agaasimaha.

Waxa uusan beddelin:
- Qoraalka xogta iyo labels-ka. Qoraalka digniinta waxaa si sax ah loogu soo celiyey tixraaca sawirkaaga.
- Xogta dhismayaasha ama sawirrada.
- Neon API, routes, QR/barcode generator iyo hawlaha edit/delete.
- Database-ka. Migration ama DB write ma jiro.

Rakibidda:
1. Ka soo dejiso ZIP-ga Downloads.
2. Terminal:
   mkdir -p "$HOME/Downloads/nasrict-cert-layout"
   unzip -o "$HOME/Downloads/nasrict-certificate-layout-repair.zip" -d "$HOME/Downloads/nasrict-cert-layout"
   PATCH="$(find "$HOME/Downloads/nasrict-cert-layout" -type f -name apply_patch.py -print -quit)"
   python3 "$PATCH" --project "$HOME/Desktop/nasrict-provider-fix"

3. Hubi:
   cd "$HOME/Desktop/nasrict-provider-fix"
   git diff --check
   git diff --stat
   git status --short

Backup buuxa waxaa lagu sameeyaa folder ka baxsan Git worktree-ga, ka hor beddelka.
Ha commit-gareyn ama push-gareyn ilaa preview-ga la hubiyo.
