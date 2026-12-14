NASRICT-DHISMO: FULL FRONTEND UPDATE

Registration:
- Separate record type: Dhisme or Dhul.
- Asset types change depending on the selected record type.
- After saving, the form is cleared completely for the next new record.
- The “Foom cusub / Nadiifi” button starts a clean form.
- GPS supports manual latitude/longitude correction and Plus Code recalculation.
- GPS requests high accuracy and gathers multiple readings.
- Phone fields include selectable international country calling codes, with Somalia +252 selected by default.

Certificate:
- Official Republic name is placed above the certificate title.
- Title is “WARQADDA DIWAANGALINTA DHISMAHA & DHULKA”.
- Certificate preview appears before printing.
- Stamp area is blank unless an authorized stamp image is uploaded.
- Hologram badge has no printed security-hologram label.
- Person photo uses contain, property/building photo uses the appropriate fit.
- Mobile-friendly certificate and A4 landscape print layout.

Management:
- Edit, Delete and Preview actions are available from the records list.
- Maamulka Goobaha manages regions, districts, waaxyo and branches.
- Users page stores staff names, usernames, contact phone, department, role and active status.
- Admin page shows system counts and lets the browser data be backed up or restored as JSON.
- User role labels match the Laravel role names: admin, agent and verifier.

Important limitations:
- Users and Admin screens currently manage a local browser roster, not secure sign-in or server-side permissions.
- Houses, users, geography and certificate branding remain in browser localStorage.
- GitHub Pages hosts only static HTML/CSS/JavaScript. Laravel and MySQL require a separate PHP server and database.
- Do not store real confidential citizen data in a public GitHub repository.
