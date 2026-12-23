<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b0b0d">
    <title>คลังหนังและซีรีส์ · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { min-height: 100vh; color: #f7f7f8; background: radial-gradient(ellipse at 50% 0%, rgba(229,9,20,.14), transparent 38%), #0b0b0d; }
        .catalog-shell { width: min(1200px, calc(100% - 32px)); margin: 0 auto; }
        .brand { color: white; font: 700 20px/1.1 'Chakra Petch', 'Noto Sans Thai', sans-serif; letter-spacing: .1em; text-decoration: none; }
        .brand span { color: #ff2631; }
        .catalog-card { overflow: hidden; border-color: rgba(255,255,255,.12); background: #17171b; color: #fff; }
        .catalog-poster { width: 100%; aspect-ratio: 2/3; object-fit: cover; background: #222; }
        .catalog-empty { display: grid; aspect-ratio: 2/3; place-items: center; color: #777; }
    </style>
</head>
<body>
<header class="border-bottom border-secondary">
    <div class="catalog-shell d-flex flex-wrap justify-content-between align-items-center gap-3 py-3">
        <a class="brand" href="{{ route('catalog.index') }}">FILM STUDIO <span>PLAY</span></a>
        <div class="d-flex gap-2">
            @auth('member')
                <a class="btn btn-outline-light btn-sm" href="{{ route('membership.show') }}">บัญชีสมาชิก</a>
            @else
                <a class="btn btn-outline-light btn-sm" href="{{ route('member.login') }}">เข้าสู่ระบบ</a>
                <a class="btn btn-danger btn-sm" href="{{ route('member.register') }}">ทดลองใช้ฟรี 14 วัน</a>
            @endauth
        </div>
    </div>
</header>
<main class="catalog-shell py-4 py-md-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div><p class="text-danger small fw-bold mb-1">FILM & SERIES</p><h1 class="h2 mb-0">คลังหนังและซีรีส์</h1></div>
        <p class="text-secondary mb-0">ทดลองรับชมฟรี 14 วัน · 39 บาทต่อเดือน</p>
    </div>
    <form method="get" class="row g-2 mb-4">
        <div class="col-md-6"><input class="form-control" type="search" name="q" value="{{ $query }}" placeholder="ค้นหาชื่อเรื่องหรือเรื่องย่อ" aria-label="ค้นหาหนัง"></div>
        <div class="col-md-4">
            <select class="form-select" name="genre" aria-label="เลือกหมวดหมู่">
                <option value="">ทุกหมวดหมู่</option>
                @foreach($categories as $category)
                    <option value="{{ $category->slug }}" @selected($genre === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-danger">ค้นหา</button></div>
    </form>
    <div class="row g-3">
        @forelse($movies as $movie)
            <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                <a class="card catalog-card h-100 text-decoration-none" href="{{ route('watch', $movie->slug) }}">
                    @if($poster = \App\Support\MediaUrl::resolve($movie->poster_path))
                        <img class="catalog-poster" src="{{ $poster }}" alt="โปสเตอร์ {{ $movie->title }}" loading="lazy">
                    @else
                        <div class="catalog-empty">ไม่มีโปสเตอร์</div>
                    @endif
                    <div class="card-body p-3">
                        <h2 class="h6 mb-1">{{ $movie->title }}</h2>
                        <div class="small text-secondary">{{ $movie->category?->name ?? 'ซีรีส์' }} @if($movie->age_rating)· {{ $movie->age_rating }}@endif</div>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12"><div class="border border-secondary rounded p-5 text-center text-secondary">ไม่พบเรื่องที่ค้นหา</div></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $movies->links('pagination::bootstrap-5') }}</div>
</main>
</body>
</html>
