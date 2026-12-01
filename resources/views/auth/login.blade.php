<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prijava — Raspored učionica</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <div class="container" style="max-width: 420px; margin-top: 80px;">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h1 class="h4 mb-3">Raspored učionica</h1>
                <p class="text-muted">Prijavite se svojim <strong>{{ '@' . config('raspored.dozvoljeni_domen') }}</strong> Google nalogom.</p>

                @if (session('greska'))
                    <div class="alert alert-danger text-start">{{ session('greska') }}</div>
                @endif

                <a href="{{ route('auth.google') }}" class="btn btn-primary w-100">Prijavi se preko Google naloga</a>
            </div>
        </div>
    </div>
</body>
</html>
