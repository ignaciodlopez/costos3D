<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Costos3D</title>
    {{-- Estilos en línea: la página tiene que verse aunque fallen los assets o la base de datos. --}}
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f1f5f9;
               font-family: 'Segoe UI', system-ui, sans-serif; color: #0f172a; }
        .box { max-width: 480px; margin: 24px; padding: 32px; background: #fff; border: 1px solid #e2e8f0;
               border-radius: 12px; box-shadow: 0 1px 2px rgb(0 0 0 / .05); }
        .code { font-size: 13px; font-weight: 600; color: #2563eb; letter-spacing: .05em; }
        h1 { margin: 8px 0 12px; font-size: 22px; }
        p { margin: 0 0 12px; color: #475569; line-height: 1.5; font-size: 14px; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 12px; word-break: break-all; }
        @media (prefers-color-scheme: dark) {
            body { background: #1a1d23; color: #e5e7eb; }
            .box { background: #23272e; border-color: #343a43; box-shadow: none; }
            .code { color: #7cb4f0; }
            p { color: #b4bcc8; }
            code { background: #1a1d23; }
        }
        a { display: inline-block; margin-top: 8px; padding: 8px 16px; background: #2563eb; color: #fff;
            border-radius: 6px; text-decoration: none; font-size: 14px; font-weight: 500; }
    </style>
</head>
<body>
<div class="box">
    <div class="code">ERROR @yield('code')</div>
    <h1>@yield('title')</h1>
    @yield('message')
    <a href="{{ url('/') }}">Volver a la calculadora</a>
</div>
</body>
</html>
