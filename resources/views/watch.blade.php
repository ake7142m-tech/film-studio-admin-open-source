<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b0b0d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $movie->title }} · Film Studio</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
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
        .player-error { position: absolute; inset: 0; z-index: 3; display: grid; place-content: center; gap: 8px; padding: 20px; color: white; background: rgba(0,0,0,.88); text-align: center; }
        .player-error[hidden] { display: none; }
        .player video, .player iframe { display: block; width: 100%; height: 100%; border: 0; background: #000; }
        .player video { object-fit: contain; }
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
        .player-tools { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-top: 10px; }
        .player-tools button, .player-tools a { border: 1px solid rgba(255,255,255,.16); border-radius: 8px; padding: 8px 12px; color: #eee; background: #202024; text-decoration: none; font-size: 12px; cursor: pointer; }
        .player-tools button:hover, .player-tools a:hover { border-color: var(--accent); }
        .episode-pages { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
        .episode-pages button { border: 1px solid #444; border-radius: 7px; padding: 5px 9px; color: #ddd; background: #202024; cursor: pointer; }
        .episode-pages button.active { border-color: var(--accent); background: rgba(229,9,20,.2); }
        @media (max-width: 760px) { .below { grid-template-columns: 1fr; } .topbar-inner, .content { width: min(100% - 24px, 1120px); } main { padding-top: 24px; } }
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="{{ route('catalog.index') }}">FILM STUDIO <span>PLAY</span></a>
        <a class="back" href="{{ route('catalog.index') }}">กลับหน้าหลัก</a>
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
                <video id="watch-video" controls playsinline preload="metadata" poster="{{ $posterUrl ?: '' }}" data-movie-id="{{ $movie->id }}" data-episode-id="{{ $selectedEpisode['id'] ?? '' }}" data-progress="{{ $history?->progress_seconds ?? 0 }}" data-hls="{{ str_ends_with(strtolower(parse_url($playUrl, PHP_URL_PATH) ?? ''), '.m3u8') ? '1' : '0' }}">
                    @foreach(($selectedEpisode['subtitles'] ?? []) as $subtitle)
                        @if(is_array($subtitle) && !empty($subtitle['url']))
                            <track kind="subtitles" src="{{ $subtitle['url'] }}" srclang="{{ $subtitle['language'] ?? 'th' }}" label="{{ $subtitle['label'] ?? 'ซับไตเติล' }}" @if(!empty($subtitle['default'])) default @endif>
                        @endif
                    @endforeach
                    <source src="{{ $playUrl }}">
                    เบราว์เซอร์ของคุณไม่รองรับการเล่นวิดีโอ
                </video>
            @else
                <iframe src="{{ $playUrl }}" title="เครื่องเล่น {{ $movie->title }}" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="no-referrer"></iframe>
            @endif
        @else
            <div class="empty">ยังไม่มีลิงก์วิดีโอสำหรับรายการนี้</div>
        @endif
        <div id="playback-error" class="player-error" role="alert" hidden>
            <strong>เล่นวิดีโอไม่สำเร็จ</strong>
            <span>ตรวจสอบการเชื่อมต่อแล้วลองใหม่</span>
            <span id="issue-report-status" class="small" aria-live="polite"></span>
            <button type="button" id="retry-playback">ลองใหม่</button>
        </div>
    </div>
    <div class="player-tools">
        <div class="d-flex gap-2">
            @if($episodes->isNotEmpty())
                @php($currentIndex = $selectedEpisode ? $episodes->search(fn ($ep) => (string)($ep['id'] ?? '') === (string)($selectedEpisode['id'] ?? '')) : 0)
                @if($currentIndex > 0)
                    <a id="previous-episode" href="{{ route('watch', $movie->slug) }}?episode={{ urlencode((string)($episodes[$currentIndex - 1]['id'] ?? '')) }}">ตอนก่อนหน้า</a>
                @endif
                @if($currentIndex < $episodes->count() - 1)
                    <a id="next-episode" href="{{ route('watch', $movie->slug) }}?episode={{ urlencode((string)($episodes[$currentIndex + 1]['id'] ?? '')) }}">ตอนถัดไป</a>
                @endif
            @endif
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="favorite-button" data-url="{{ route('member.favorite', $movie->id) }}">{{ $isFavorite ? '♥ บันทึกแล้ว' : '♡ รายการโปรด' }}</button>
            <button type="button" id="share-button">แชร์</button>
            <a href="{{ route('member.continue') }}">ดูต่อจากเดิม</a>
        </div>
    </div>
    <p id="progress-save-status" class="small text-warning mt-2" role="status" aria-live="polite"></p>

    <section class="below">
        <div class="panel">
            <h2>เรื่องย่อ</h2>
            <div class="description">{{ $movie->overview ?: 'ยังไม่มีเรื่องย่อสำหรับรายการนี้' }}</div>
        </div>
        <aside class="panel">
            @if($posterUrl)<img class="poster" src="{{ $posterUrl }}" alt="โปสเตอร์ {{ $movie->title }}">@else<div class="no-poster">ไม่มีโปสเตอร์</div>@endif
            @if($episodes->isNotEmpty())
                <h2 style="margin-top:18px">เลือกตอน</h2>
                @if($episodes->count() > 20)
                    <div class="episode-pages" id="episode-pages"></div>
                @endif
                <div class="episode-list">
                    @foreach($episodes as $episodeIndex => $episode)
                        <a data-episode-index="{{ $episodeIndex }}" class="episode {{ $selectedEpisode && (string)($selectedEpisode['id'] ?? '') === (string)($episode['id'] ?? '') ? 'active' : '' }}" href="{{ route('watch', $movie->slug) }}?episode={{ urlencode((string)($episode['id'] ?? '')) }}">
                            ตอนที่ {{ $episode['number'] ?? '—' }} · {{ $episode['title'] ?? 'รับชมตอนนี้' }}
                        </a>
                    @endforeach
                </div>
            @endif
        </aside>
    </section>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
(() => {
    const video = document.getElementById('watch-video');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const playbackError = document.getElementById('playback-error');
    let hlsPlayer = null;
    let issueReported = false;
    const reportPlaybackIssue = async (errorCode) => {
        if (issueReported || !video?.dataset.movieId) return;
        issueReported = true;
        try {
            const response = await fetch(@json(route('member.playback-issues.store', $movie->id)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ episode_id: video.dataset.episodeId || null, error_code: errorCode }),
                credentials: 'same-origin',
                keepalive: true
            });
            if (!response.ok) throw new Error('Unable to report playback issue');
            document.getElementById('issue-report-status').textContent = 'ส่งรายงานให้ทีมงานแล้ว';
        } catch {
            document.getElementById('issue-report-status').textContent = 'ส่งรายงานไม่สำเร็จ กรุณาลองใหม่ภายหลัง';
        }
    };
    if (video) {
        const source = video.querySelector('source')?.src;
        if (video.dataset.hls === '1' && window.Hls?.isSupported()) {
            hlsPlayer = new Hls({ enableWorker: true, capLevelToPlayerSize: true });
            hlsPlayer.on(Hls.Events.ERROR, (_, data) => {
                if (data.fatal) {
                    playbackError.hidden = false;
                    reportPlaybackIssue(data.type === 'networkError' ? 'hls_network' : (data.type === 'mediaError' ? 'hls_media' : 'hls_other'));
                }
            });
            hlsPlayer.loadSource(source);
            hlsPlayer.attachMedia(video);
        } else if (video.dataset.hls === '1' && video.canPlayType('application/vnd.apple.mpegurl')) {
            video.src = source;
        }

        video.addEventListener('loadedmetadata', () => {
            const resumeAt = Number(video.dataset.progress || 0);
            if (resumeAt > 0 && resumeAt < video.duration - 5) video.currentTime = resumeAt;
        }, { once: true });
        video.addEventListener('error', () => {
            playbackError.hidden = false;
            const errorCode = video.error?.code;
            reportPlaybackIssue(errorCode === 2 ? 'network' : (errorCode === 3 ? 'decode' : 'source'));
        });

        let lastSaved = 0;
        video.addEventListener('timeupdate', () => {
            if (Math.floor(video.currentTime) % 10 !== 0 || Math.floor(video.currentTime) === lastSaved) return;
            lastSaved = Math.floor(video.currentTime);
            fetch(@json(route('member.progress', $movie->id)), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: JSON.stringify({
                    episode_id: video.dataset.episodeId || null,
                    progress_seconds: lastSaved,
                    duration_seconds: Number.isFinite(video.duration) ? Math.floor(video.duration) : 0
                }),
                credentials: 'same-origin',
                keepalive: true
            }).then((response) => {
                if (!response.ok) throw new Error('Unable to save playback progress');
                document.getElementById('progress-save-status').textContent = '';
            }).catch(() => {
                document.getElementById('progress-save-status').textContent = 'บันทึกประวัติการรับชมไม่สำเร็จ';
            });
        });

        video.addEventListener('ended', () => {
            const next = document.getElementById('next-episode');
            if (next) window.location.assign(next.href);
        });

        let touchY = 0;
        video.addEventListener('touchstart', (event) => {
            touchY = event.changedTouches[0]?.clientY ?? 0;
        }, { passive: true });
        video.addEventListener('touchend', (event) => {
            const delta = touchY - (event.changedTouches[0]?.clientY ?? touchY);
            if (Math.abs(delta) < 60) return;
            const destination = document.getElementById(delta > 0 ? 'next-episode' : 'previous-episode');
            if (destination) window.location.assign(destination.href);
        }, { passive: true });
    }

    document.getElementById('retry-playback')?.addEventListener('click', () => {
        playbackError.hidden = true;
        if (hlsPlayer) hlsPlayer.startLoad();
        else if (video) video.load();
    });

    document.getElementById('favorite-button')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        try {
            const response = await fetch(button.dataset.url, {
                method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Unable to update favorite');
            const result = await response.json();
            button.textContent = result.saved ? '♥ บันทึกแล้ว' : '♡ รายการโปรด';
        } catch (error) {
            alert('บันทึกรายการโปรดไม่สำเร็จ กรุณาลองใหม่');
        } finally {
            button.disabled = false;
        }
    });

    document.getElementById('share-button')?.addEventListener('click', async () => {
        try {
            if (navigator.share) await navigator.share({ title: document.title, url: window.location.href });
            else {
                await navigator.clipboard.writeText(window.location.href);
                alert('คัดลอกลิงก์แล้ว');
            }
        } catch (error) {
            if (error.name !== 'AbortError') alert('แชร์ลิงก์ไม่สำเร็จ');
        }
    });

    const episodes = [...document.querySelectorAll('[data-episode-index]')];
    const pageTabs = document.getElementById('episode-pages');
    if (pageTabs && episodes.length) {
        const pageSize = 20;
        const pageCount = Math.ceil(episodes.length / pageSize);
        for (let page = 0; page < pageCount; page++) {
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = `${page * pageSize + 1}–${Math.min((page + 1) * pageSize, episodes.length)}`;
            button.addEventListener('click', () => {
                episodes.forEach((episode, index) => {
                    episode.hidden = Math.floor(index / pageSize) !== page;
                });
                pageTabs.querySelectorAll('button').forEach((tab) => tab.classList.toggle('active', tab === button));
            });
            pageTabs.append(button);
            if (page === 0) button.click();
        }
    }
})();
});
</script>
</body>
</html>
