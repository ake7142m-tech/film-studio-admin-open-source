@extends('layouts.admin')
@section('title', 'แดชบอร์ด')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="h4 mb-1">แดชบอร์ดหนัง</h1><p class="text-secondary mb-0">ภาพรวมคลังหนังและสถานะการเผยแพร่</p></div>
    <a href="{{ route_path('movies.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> เพิ่มหนัง</a>
</div>

<div class="row g-3 mb-4">
    @foreach($stats as $s)
        <div class="col-6 col-lg">
            <a href="{{ route_path($s['route'], $s['params'] ?? []) }}" class="card text-decoration-none shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small">{{ $s['label'] }}</div>
                    <div class="fs-2 fw-bold text-dark">{{ number_format($s['count']) }}</div>
                </div>
            </a>
        </div>
    @endforeach
</div>

@if($latestSyncRun)
    <div class="alert {{ $latestSyncRun->status === 'failed' ? 'alert-danger' : ($latestSyncRun->status === 'partial' ? 'alert-warning' : 'alert-info') }}">
        Sync ล่าสุด: {{ $latestSyncRun->status }} · สำเร็จ {{ $latestSyncRun->items_succeeded }}/{{ $latestSyncRun->items_total }}
        @if($latestSyncRun->finished_at) · {{ $latestSyncRun->finished_at->format('d/m/Y H:i') }} @endif
    </div>
@endif

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">หนังที่เพิ่มล่าสุด</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>โปสเตอร์</th><th>ชื่อหนัง</th><th>หมวดหมู่</th><th>สถานะ</th><th>วันฉาย</th></tr></thead>
            <tbody>
            @forelse($latestMovies as $movie)
                <tr>
                    <td>@if($posterUrl = \App\Support\MediaUrl::resolve($movie->poster_path))<img class="thumb" src="{{ $posterUrl }}" alt="">@else<span class="text-secondary">-</span>@endif</td>
                    <td><a href="{{ route_path('movies.edit', $movie->id) }}" class="text-decoration-none fw-semibold">{{ $movie->title }}</a><div class="small text-secondary">{{ $movie->slug }}</div></td>
                    <td>{{ $movie->category?->name ?? '-' }}</td>
                    <td><span class="badge {{ $movie->status === 'published' ? 'text-bg-success' : ($movie->status === 'archived' ? 'text-bg-secondary' : 'text-bg-warning') }}">{{ ['draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร'][$movie->status] ?? $movie->status }}</span></td>
                    <td>{{ $movie->release_date?->format('Y-m-d') ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">ยังไม่มีหนังในคลัง <a href="{{ route_path('movies.create') }}">เพิ่มหนังเรื่องแรก</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
