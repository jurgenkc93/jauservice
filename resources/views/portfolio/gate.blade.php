<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portafolio · Acceso privado</title>
    <link rel="stylesheet" href="{{ asset('css/portfolio.css') }}">
</head>
<body class="gate">
    <main class="gate-card">
        <div class="seal" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
        </div>
        <div class="eyebrow">Acceso privado</div>
        <h1>Portafolio</h1>
        @if ($available)
            <p>Escribe la contraseña que te compartieron para ver el portafolio.</p>
            <form method="post" action="{{ route('portfolio.unlock') }}">
                @csrf
                <label>Contraseña
                    <input type="password" name="password" autocomplete="current-password" required maxlength="72" autofocus>
                </label>
                @if (!empty($invalid))
                    <div class="feedback" role="alert">La contraseña es incorrecta. Vuelve a intentarlo.</div>
                @endif
                <button class="button primary">Ver portafolio <span aria-hidden="true">→</span></button>
            </form>
        @else
            <p>El portafolio aún no está disponible.</p>
        @endif
    </main>
</body>
</html>
