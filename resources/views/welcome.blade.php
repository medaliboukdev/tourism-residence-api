<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tourism Residence API</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #172d28;
            --muted: #49615a;
            --paper: #f6f4ec;
            --line: #cfdbd0;
            --accent: #205748;
            font-family: system-ui, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
        }

        main {
            display: grid;
            align-content: center;
            gap: clamp(2rem, 7vw, 5.5rem);
            min-height: 100vh;
            max-width: 72rem;
            margin-inline: auto;
            padding: 3rem clamp(1.5rem, 5vw, 4rem);
        }

        h1 {
            margin: 0;
            font-family: Georgia, serif;
            font-size: clamp(2.75rem, 7vw, 5.5rem);
            font-weight: 400;
            line-height: 1;
            letter-spacing: -.045em;
            text-wrap: balance;
        }

        p { line-height: 1.65; }

        .intro {
            max-width: 34rem;
            margin: 1.25rem 0 1.75rem;
            color: var(--muted);
            font-size: 1.125rem;
        }

        .actions { display: flex; flex-wrap: wrap; gap: .75rem 1.25rem; }

        .action {
            display: inline-flex;
            min-height: 2.75rem;
            align-items: center;
            padding: .625rem 1rem;
            border: 1px solid transparent;
            border-radius: .5rem;
            font-family: inherit;
            font-size: inherit;
            font-weight: 650;
        }

        .primary { background: var(--accent); color: white; text-decoration: none; }
        a.primary:hover { background: #154035; }
        .primary:disabled { background: #e5ebe2; color: var(--muted); }
        .secondary { color: var(--accent); text-underline-offset: .2em; }
        a:focus-visible { outline: 2px solid var(--accent); outline-offset: 4px; }

        .endpoint {
            align-self: center;
            padding: clamp(1.25rem, 4vw, 2rem);
            border: 1px solid var(--line);
            border-radius: 1.25rem;
            background: #eaf0e6;
        }

        .endpoint h2 { margin: 0 0 1rem; font-size: 1.125rem; }

        .request {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem .75rem;
            padding: .75rem;
            border-radius: .5rem;
            background: var(--ink);
            color: white;
            overflow-wrap: anywhere;
        }

        .request strong { color: #b9e4c6; }
        .endpoint p { margin: 1rem 0 0; color: var(--muted); }

        @media (min-width: 52rem) {
            main { grid-template-columns: 1.15fr 1fr; }
        }
    </style>
</head>
<body>
    @php($hasResidenceIndex = Route::has('api.residences.index'))

    <main>
        <section aria-labelledby="page-title">
            <h1 id="page-title">Tourism Residence API</h1>
            <p class="intro">Recherchez des résidences de tourisme en Europe et consultez les détails de leurs hébergements.</p>

            <div class="actions">
                @if ($hasResidenceIndex)
                    <a class="action primary" href="{{ route('api.residences.index', absolute: false) }}">Explorer l’API</a>
                @else
                    <button class="action primary" type="button" disabled aria-describedby="api-status">Explorer l’API</button>
                @endif
                <a class="action secondary" href="{{ url('/up') }}">État du service</a>
            </div>
        </section>

        <section class="endpoint" aria-labelledby="endpoint-title">
            <h2 id="endpoint-title">Catalogue des résidences</h2>
            <code class="request"><strong>GET</strong> /api/residences</code>
            @unless ($hasResidenceIndex)
                <p id="api-status">Le catalogue sera disponible après l’ajout de l’endpoint.</p>
            @endunless
        </section>
    </main>
</body>
</html>
