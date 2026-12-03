<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>LunasKU | @yield('title')</title></head>
<body style="margin:0;padding:0;background:#eef1f7;color:#172033;font-family:Arial,Helvetica,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">@yield('preheader')</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" bgcolor="#eef1f7" style="background:#eef1f7;"><tr><td align="center" style="padding:24px 12px;">
        <!--[if mso]><table role="presentation" width="600"><tr><td><![endif]-->
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;table-layout:fixed;">
            <tr><td bgcolor="#211b42" style="padding:26px 28px;background:#211b42;border-radius:14px 14px 0 0;">
                <p style="margin:0;font-size:30px;line-height:36px;font-weight:bold;color:#ffffff;letter-spacing:-1px;">Lunas<span style="color:#c4b5fd;">KU.</span></p>
                <p style="margin:7px 0 0;color:#d4c9f5;font-size:11px;font-weight:bold;letter-spacing:1.3px;">PERSONAL FINANCE / DEBT TRACKER</p>
            </td></tr>
            <tr><td bgcolor="#ffffff" style="padding:30px 26px;background:#ffffff;border:1px solid #e2e8f0;line-height:1.65;font-size:15px;overflow-wrap:anywhere;">@yield('body')</td></tr>
            <tr><td bgcolor="#211b42" align="center" style="padding:22px 20px;background:#211b42;border-radius:0 0 14px 14px;color:#d4c9f5;font-size:12px;line-height:1.6;">
                <strong style="color:#fff;">LunasKU · Kelola hutang, raih kebebasan.</strong><br>Email otomatis dari aplikasi. Mohon tidak membalas pesan ini.<br>&copy; {{ date('Y') }} LunasKU
            </td></tr>
        </table>
        <!--[if mso]></td></tr></table><![endif]-->
    </td></tr></table>
</body></html>
