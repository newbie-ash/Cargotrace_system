<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} {{ $title }} | Delixie</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f8f7f4; color: #1c1c1e; font: 1rem/1.55 system-ui, sans-serif; }
        main { min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: 1rem; }
        section { display: grid; grid-template-columns: 1fr 1fr; width: min(100%, 72rem); overflow: hidden; border: 1px solid #dcd7d3; border-radius: 1.5rem; background: #fff; }
        .scene { min-height: 29rem; background: #171620 url('/images/delixie-hero/auth-harbor.webp') center / cover no-repeat; }
        .copy { align-self: center; padding: clamp(1.5rem, 5vw, 3.25rem); }
        .brand { display: flex; align-items: center; gap: .6rem; margin-bottom: 1.5rem; }
        .brand img { padding: .2rem; border-radius: 50%; background: #1c1c1e; }
        .code { margin: 0; color: #a60057; font: 700 .875rem ui-monospace, monospace; }
        h1 { margin: .5rem 0 1rem; font: 400 clamp(2.25rem, 5vw, 4.25rem)/1 Georgia, serif; letter-spacing: -.045em; }
        .description { color: #5b575b; margin: 0 0 1.5rem; }
        a, button { display: inline-flex; min-height: 44px; align-items: center; border: 1px solid #a60057; border-radius: 999px; padding: .55rem 1rem; background: #a60057; color: white; font: inherit; font-size: .875rem; font-weight: 700; text-decoration: none; cursor: pointer; }
        :is(a, button):focus-visible { outline: 2px solid #a60057; outline-offset: 3px; }
        @media (max-width: 47.99rem) {
            section { grid-template-columns: 1fr; }
            .scene { min-height: 11rem; order: 1; }
        }
    </style>
</head>
<body>
    <main>
        <section aria-labelledby="status-heading">
            <div class="scene" aria-hidden="true"></div>
            <div class="copy">
                <div class="brand"><img src="/favicon.svg" alt="" width="32" height="32"><strong>Delixie</strong></div>
                <p class="code">{{ $status }}</p>
                <h1 id="status-heading">{{ $title }}</h1>
                <p class="description">{{ $description }}</p>
                @if ($status === 403 && request()->hasSession() && request()->user())
                    <form action="/logout" method="post">
                        @csrf
                        <button type="submit">Keluar ke Beranda</button>
                    </form>
                @else
                    <a href="{{ $status === 503 ? '/maintenance' : '/' }}">{{ $status === 503 ? 'Cek status layanan' : 'Kembali ke Beranda' }}</a>
                @endif
            </div>
        </section>
    </main>
</body>
</html>
