<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b0b0d">
    <title>{{ $movie->title }} · Film Studio</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root { color-scheme: dark; --accent: #e50914; --ink: #f7f7f8; --muted: #a8a9b1; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; color: var(--ink); background: radial-gradient(ellipse at 50% 0%, rgba(229,9,20,.16), transparent 38%), #0b0b0d; font-family: Inter, 'Noto Sans Thai', Tahoma, sans-serif; }
        .topbar { border-bottom: 1px solid rgba(255,255,255,.09); background: rgba(11,11,13,.88); backdrop-filter: blur(14px); }
        .topbar-inner, .content { width: min(1120px, calc(100% - 32px)); margin: 0 auto; }
        .topbar-inner { min-height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 18px; }
        .brand { color: #fff; text-decoration: none; font: 700 20px/1.1 'Chakra Petch', 'Noto Sans Thai', sans-serif; letter-spacing: .1em; }
        .brand span { color: #ff2631; }
        .back { color: #c8c8cc; text-decoration: none; font-size: 13px; }
        .back:hover { color: #fff; }
        main { padding: 34px 0 54px; }
        .eyebrow { margin: 0 0 8px; color: #ff747b; font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; }
        h1 { margin: 0; font: 600 clamp(25px, 4vw, 38px)/1.2 'Chakra Petch', 'Noto Sans Thai', sans-serif; }
        .meta { display: flex; flex-wrap: wrap; gap: 10px 18px; margin: 12px 0 24px; color: var(--muted); font-size: 13px; }
        .player { position: relative; aspect-ratio: 16/9; overflow: hidden; border: 1px solid rgba(255,255,255,.1); border-radius: 16px; background: #000; box-shadow: 0 24px 70px rgba(0,0,0,.38); }
        .player video, .player iframe { display: block; width: 100%; height: 100%; border: 0; background: #000; }
        .empty { display: grid; height: 100%; place-items: center; padding: 24px; color: #a8a9b1; text-align: center; }
        .below { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 28px; margin-top: 26px; }
        .panel { padding: 20px; border: 1px solid rgba(255,255,255,.1); border-radius: 14px; background: rgba(24,24,28,.78); }
        .panel h2 { margin: 0 0 12px; font-size: 17px; }
        .description { color: #c2c2c8; line-height: 1.75; white-space: pre-line; }
        .episode-list { display: grid; gap: 8px; max-height: 360px; overflow: auto; }
        .episode { display: block; padding: 10px 12px; border: 1px solid rgba(255,255,255,.1); border-radius: 9px; color: #ddd; background: rgba(255,255,255,.03); text-decoration: none; font-size: 13px; }
        .episode:hover, .episode.active { border-color: rgba(229,9,20,.7); color: #fff; background: rgba(229,9,20,.16); }
        .poster { width: 100%; max-height: 340px; object-fit: cover; border-radius: 10px; background: #17171b; }
        .no-poster { display: grid; min-height: 240px; place-items: center; border-radius: 10px; color: #777; background: #17171b; }
        @media (max-width: 760px) { .below { grid-template-columns: 1fr; } .topbar-inner, .content { width: min(100% - 24px, 1120px); } main { padding-top: 24px; } }
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="/">FILM STUDIO <span>PLAY</span></a>
        <a class="back" href="/">กลับหน้าหลัก</a>
    </div>
</header>
<main class="content">
    <p class="eyebrow">Now Playing</p>
    <h1>{{ $movie->title }}</h1>
    <div class="meta">
        @if($movie->category)<span>หมวดหมู่: {{ $movie->category->name }}</span>@endif
        @if($movie->release_date)<span>ปี {{ $movie->release_date->year }}</span>@endif
        <span>เข้าชม {{ number_format((int) $movie->views) }} ครั้ง</span>
        @if($selectedEpisode)<span>กำลังเล่นตอนที่ {{ $selectedEpisode['number'] ?? '—' }}</span>@endif
    </div>

    <div class="player">
        @if($playUrl)
            @if(preg_match('/\.(m3u8|mp4|webm|ogg)(\?.*)?$/i', $playUrl))
                <video controls playsinline preload="metadata" poster="{{ $posterUrl ?: '' }}">
                    <source src="{{ $playUrl }}">
                    เบราว์เซอร์ของคุณไม่รองรับการเล่นวิดีโอ
                </video>
            @else
                <iframe src="{{ $playUrl }}" title="เครื่องเล่น {{ $movie->title }}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="no-referrer"></iframe>
            @endif
        @else
            <div class="empty">ยังไม่มีลิงก์วิดีโอสำหรับรายการนี้</div>
        @endif
    </div>

    <section class="below">
        <div class="panel">
            <h2>เรื่องย่อ</h2>
            <div class="description">{{ $movie->overview ?: 'ยังไม่มีเรื่องย่อสำหรับรายการนี้' }}</div>
        </div>
        <aside class="panel">
            @if($posterUrl)<img class="poster" src="{{ $posterUrl }}" alt="โปสเตอร์ {{ $movie->title }}">@else<div class="no-poster">ไม่มีโปสเตอร์</div>@endif
            @if($episodes->isNotEmpty())
                <h2 style="margin-top:18px">เลือกตอน</h2>
                <div class="episode-list">
                    @foreach($episodes as $episode)
                        <a class="episode {{ $selectedEpisode && (string)($selectedEpisode['id'] ?? '') === (string)($episode['id'] ?? '') ? 'active' : '' }}" href="{{ url('/watch/'.$movie->slug) }}?episode={{ urlencode((string)($episode['id'] ?? '')) }}">
                            ตอนที่ {{ $episode['number'] ?? '—' }} · {{ $episode['title'] ?? 'รับชมตอนนี้' }}
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </section>
</main>
</body>
</html>
