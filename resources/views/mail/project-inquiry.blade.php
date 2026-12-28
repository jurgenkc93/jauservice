<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nueva solicitud de proyecto</title>
</head>
<body style="margin:0;background:#e5edff;color:#101e39;font:16px/1.55 Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0">
    <tr><td align="center" style="padding:24px 12px">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:white;border-top:5px solid #204fee;border-radius:14px;table-layout:fixed">
            <tr><td style="padding:6%;overflow-wrap:anywhere;word-break:break-word">
                <img src="{{ $message->embed(public_path('img/logo_web.png')) }}" width="144" alt="JauService" style="display:block;max-width:100%;height:auto">
                <h1 style="font-size:26px;line-height:1.2;margin:24px 0 6px">Nueva solicitud de proyecto</h1>
                <p style="margin:0 0 24px;color:#53647b">{{ $receivedAt }} · Ciudad de México</p>
                <strong>Nombre</strong><br>{{ $visitorName }}<br>
                <strong>Correo electrónico</strong><br>{{ $visitorEmail }}
                <h2 style="font-size:17px;margin:24px 0 8px">Descripción del proyecto</h2>
                <div style="background:#fafbfe;border-left:3px solid #204fee;padding:16px;margin-bottom:24px">{!! nl2br(e($projectDescription)) !!}</div>
                <a href="mailto:{{ str_replace('%40', '@', rawurlencode($visitorEmail)) }}" style="display:inline-block;background:#204fee;color:white;font-weight:bold;text-decoration:none;border-radius:8px;padding:13px 20px">Responder al prospecto</a>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
