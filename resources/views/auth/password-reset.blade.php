<!doctype html>
<html lang="so">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <meta name="color-scheme" content="light">
    <title>NASRICT-DHISMO | Dib u deji password-ka</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px;background:#eef4fb;color:#17365d;font-family:Arial,Helvetica,sans-serif}
        main{max-width:480px;margin:7vh auto;background:#fff;border:1px solid #dce6f2;border-radius:18px;padding:30px;box-shadow:0 12px 40px rgba(20,50,90,.09)}
        h1{font-size:25px;margin:0 0 10px}p{color:#5c6f86;line-height:1.55}label{display:block;font-weight:bold;margin:18px 0 7px}
        input{width:100%;padding:13px 14px;border:1px solid #cad7e6;border-radius:9px;font-size:16px}
        button{width:100%;margin-top:22px;padding:14px;background:#123b70;color:#fff;border:0;border-radius:9px;font-size:16px;font-weight:bold;cursor:pointer}
        button:disabled{opacity:.6;cursor:wait}#status{margin-top:16px;padding:12px;border-radius:8px;display:none;line-height:1.5}#status.good{display:block;background:#e4f3e9;color:#17623b}#status.bad{display:block;background:#fff0ed;color:#9b2c20}
        a{color:#0753b3}small{color:#6b7c93}
    </style>
</head>
<body>
<main>
    <div style="font-weight:bold;letter-spacing:1.5px;color:#1763b1;margin-bottom:18px">NASRICT GIS</div>
    <h1>Dib u deji password-ka</h1>
    <p>Geli password cusub. Waa inuu ugu yaraan 12 xaraf yahay. Link-gani hal mar ayuu shaqaynayaa, wuxuuna dhacayaa 60 daqiiqo kadib.</p>
    <form id="reset-form">
        <input type="hidden" id="reset-token" value="{{ $token }}">
        <label for="reset-email">Email-ka akoonka</label>
        <input id="reset-email" type="email" value="{{ $email }}" required autocomplete="email">
        <label for="reset-password">Password cusub</label>
        <input id="reset-password" type="password" minlength="12" maxlength="200" required autocomplete="new-password">
        <label for="reset-confirm">Ku celi password-ka cusub</label>
        <input id="reset-confirm" type="password" minlength="12" maxlength="200" required autocomplete="new-password">
        <button id="reset-submit" type="submit">Kaydi password-ka cusub</button>
    </form>
    <div id="status" role="status" aria-live="polite"></div>
    <p><small>Haddii aadan codsan reset-kan, xir boggan. Password-kaagii hore isma beddelayo ilaa reset-ku guulaysto.</small></p>
</main>
<script>
(() => {
    const form = document.getElementById('reset-form');
    const button = document.getElementById('reset-submit');
    const status = document.getElementById('status');
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const password = document.getElementById('reset-password').value;
        const confirmation = document.getElementById('reset-confirm').value;
        if (password.length < 12) return show('Password-ku waa inuu ugu yaraan 12 xaraf noqdaa.', false);
        if (password !== confirmation) return show('Labada password isma waafaqaan.', false);
        button.disabled = true;
        button.textContent = 'Waa la kaydinayaa…';
        try {
            const response = await fetch('/api/auth/reset-password', {
                method: 'POST',
                headers: {'Accept':'application/json','Content-Type':'application/json'},
                body: JSON.stringify({
                    email: document.getElementById('reset-email').value.trim(),
                    token: document.getElementById('reset-token').value,
                    password,
                    password_confirmation: confirmation
                })
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const errors = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                throw new Error(data.message || errors || 'Password-ka lama beddeli karin. Codso link cusub.');
            }
            form.reset();
            show((data.message || 'Password-ka waa la beddelay.') + ' Hadda waxaad ku noqon kartaa NASRICT oo login samayn kartaa.', true);
            const link = document.createElement('a');
            link.href = '/nasrict-interface.html';
            link.textContent = 'Ku noqo NASRICT-DHISMO';
            link.style.display = 'inline-block';
            link.style.marginTop = '12px';
            status.appendChild(document.createElement('br'));
            status.appendChild(link);
        } catch (error) {
            show(error.message, false);
        } finally {
            button.disabled = false;
            button.textContent = 'Kaydi password-ka cusub';
        }
    });
    function show(message, good) {
        status.className = good ? 'good' : 'bad';
        status.textContent = message;
    }
})();
</script>
</body>
</html>
