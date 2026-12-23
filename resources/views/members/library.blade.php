<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-dark text-light min-vh-100">
<main class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">{{ $title }}</h1>
        <a href="{{ route('membership.show') }}" class="btn btn-outline-light">บัญชีของฉัน</a>
    </div>
    <div class="row g-3">
        @forelse($movies as $movie)
            @if($movie)
                <div class="col-6 col-md-4 col-lg-3">
                    <a class="card bg-black border-secondary h-100 text-decoration-none text-light" href="{{ route('watch', $movie->slug) }}">
                        @if($poster = \App\Support\MediaUrl::resolve($movie->poster_path))
                            <img src="{{ $poster }}" class="card-img-top" alt="{{ $movie->title }}" loading="lazy">
                        @endif
                        <div class="card-body"><strong>{{ $movie->title }}</strong><div class="small text-secondary">{{ $movie->category?->name }}</div></div>
                    </a>
                </div>
            @endif
        @empty
            <p class="text-secondary">ยังไม่มีรายการ</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $movies->links('pagination::bootstrap-5') }}</div>
</main>
</body>
</html>
