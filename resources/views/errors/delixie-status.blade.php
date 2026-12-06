<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} {{ $title }} | Delixie</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=3">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #131017;
            color: #f8f7f4;
            font: 1rem/1.55 system-ui, sans-serif;
        }
        main {
            position: relative;
            isolation: isolate;
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            align-items: center;
            overflow: hidden;
            padding: clamp(2rem, 6vw, 4rem) clamp(1.5rem, 6vw, 5rem);
        }
        .backdrop {
            position: absolute;
            inset: 0;
            z-index: -2;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: 64% center;
        }
        main::after {
            content: "";
            position: absolute;
            inset: 0;
            z-index: -1;
            background:
                linear-gradient(90deg, rgba(19, 16, 23, .94) 0%, rgba(19, 16, 23, .80) 46%, rgba(19, 16, 23, .26) 100%),
                linear-gradient(0deg, rgba(19, 16, 23, .45), transparent 50%);
        }
        section {
            width: min(100%, 72rem);
            margin-inline: auto;
        }
        .copy {
            max-width: 36rem;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: .65rem;
            margin-bottom: 1.5rem;
        }
        .brand img {
            padding: .3rem;
            border-radius: .7rem;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .15);
        }
        .code {
            margin: 0;
            color: #ff6eb4;
            font: 900 clamp(4.5rem, 11vw, 8.5rem)/.9 ui-monospace, monospace;
            letter-spacing: -.05em;
            font-variant-numeric: tabular-nums;
            text-shadow: 0 12px 32px rgba(230, 0, 122, .28);
        }
        h1 {
            margin: .65rem 0 1rem;
            color: #f8f7f4;
            font: 400 clamp(2.15rem, 5vw, 3.85rem)/1.04 Georgia, serif;
            letter-spacing: -.04em;
        }
        .description {
            color: #eee5ea;
            margin: 0 0 1.75rem;
            max-width: 30rem;
            line-height: 1.6;
        }
        a, button {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            border: 1px solid #e6007a;
            border-radius: 999px;
            padding: .6rem 1.25rem;
            background: #e6007a;
            color: #fff;
            font: inherit;
            font-size: .875rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color .15s ease;
        }
        a:hover, button:hover {
            background: #c60067;
            border-color: #c60067;
        }
        :is(a, button):focus-visible { outline: 2px solid #ff6eb4; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <img class="backdrop" src="/images/delixie-hero/auth-harbor.webp" alt="" width="1599" height="900" />
        <section aria-labelledby="status-heading">
            <div class="copy">
                <div class="brand"><img src="/favicon.svg?v=3" alt="" width="34" height="34"><strong>Delixie</strong></div>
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
