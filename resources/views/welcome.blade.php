<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tourism Residence API</title>
    <link rel="stylesheet" href="{{ asset('css/welcome.css') }}">
</head>
<body>
    <main>
        <section aria-labelledby="page-title">
            <h1 id="page-title">Tourism Residence API</h1>
            <p class="intro">Recherchez des résidences de tourisme en Europe et consultez les détails de leurs hébergements.</p>

            <div class="actions">
                @if (app()->isLocal() || Gate::allows('viewApiDocs'))
                    <a class="action primary" href="{{ route('scramble.docs.ui', absolute: false) }}">Explorer l’API</a>
                @endif
                <a class="action secondary" href="{{ url('/up') }}">État du service</a>
            </div>
        </section>

        <section class="endpoint" aria-labelledby="endpoint-title">
            <h2 id="endpoint-title">Catalogue des résidences</h2>
            <code class="request"><strong>GET</strong> /api/residences</code>
            @unless (Route::has('api.residences.index'))
                <p>Le catalogue sera disponible après l’ajout de l’endpoint.</p>
            @endunless
        </section>
    </main>
</body>
</html>
