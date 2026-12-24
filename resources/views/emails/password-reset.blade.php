<!doctype html>
<html lang="so">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NASRICT-DHISMO Password Reset</title>
</head>
<body style="margin:0;padding:28px;background:#f2f6fb;font-family:Arial,Helvetica,sans-serif;color:#172b4d">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #dbe5f1;border-radius:16px;overflow:hidden">
        <tr><td style="padding:28px 30px;background:#12345b;color:#fff">
            <div style="font-size:13px;letter-spacing:1.3px;font-weight:bold">NASRICT GIS</div>
            <h1 style="margin:10px 0 0;font-size:25px">Dib u dejinta password-ka</h1>
        </td></tr>
        <tr><td style="padding:30px">
            <p style="font-size:16px;line-height:1.6">Salaan {{ $name }},</p>
            <p style="font-size:16px;line-height:1.6">Waxaa la codsaday in password-ka akoonkaaga NASRICT-DHISMO dib loo dejiyo. Riix badhanka hoose si aad u samaysato password cusub.</p>
            <p style="margin:28px 0">
                <a href="{{ $resetUrl }}" style="display:inline-block;padding:14px 24px;border-radius:9px;background:#0753b3;color:#fff;text-decoration:none;font-weight:bold">Dib u deji password-ka</a>
            </p>
            <p style="font-size:14px;line-height:1.6;color:#52657e">Link-gani wuxuu shaqaynayaa {{ $expiresMinutes }} daqiiqo oo keliya, hal marna waa la isticmaali karaa.</p>
            <p style="font-size:13px;line-height:1.6;color:#52657e">Haddii aadan codsan reset-kan, iska indhatir email-kan. Password-kaaga isma beddelayo ilaa aad link-ga isticmaasho.</p>
            <hr style="border:0;border-top:1px solid #e1e8f0;margin:26px 0">
            <p style="font-size:12px;line-height:1.6;color:#718096">Haddii badhanku shaqayn waayo, ku fur link-kan browser-kaaga:<br><a href="{{ $resetUrl }}" style="color:#0753b3;word-break:break-all">{{ $resetUrl }}</a></p>
        </td></tr>
    </table>
</body>
</html>
