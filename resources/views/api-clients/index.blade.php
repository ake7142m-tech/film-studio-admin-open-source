@extends('layouts.admin')
@section('title', 'เว็บไซต์ลูกค้าและ API keys')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h4 mb-1">เว็บไซต์ลูกค้า</h1><p class="text-secondary mb-0">ออก API key แยกต่อเว็บไซต์และควบคุมโควตาการใช้งาน</p></div>
    <a href="{{ route_path('api-clients.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> เพิ่มเว็บไซต์ลูกค้า</a>
</div>

@if($issuedKey)
    <div class="alert alert-warning border-warning">
        <div class="fw-semibold mb-1"><i class="bi bi-key me-1"></i> API key ใหม่ของ {{ $issuedClientName }}</div>
        <p class="small mb-2">คัดลอกเก็บไว้ทันที ระบบจะแสดง plaintext นี้เพียงครั้งเดียวและจะไม่สามารถเรียกดูซ้ำได้</p>
        <div class="input-group">
            <input id="issued-api-key" type="text" class="form-control font-monospace" value="{{ $issuedKey }}" readonly>
            <button class="btn btn-outline-dark" type="button" onclick="navigator.clipboard.writeText(document.getElementById('issued-api-key').value)"><i class="bi bi-clipboard me-1"></i> คัดลอก</button>
        </div>
    </div>
@endif

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>เว็บไซต์ลูกค้า</th><th>โควตา</th><th>Keys</th><th>การใช้งาน</th><th>สถานะ</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
            @forelse($clients as $client)
                <tr>
                    <td><div class="fw-semibold">{{ $client->name }}</div><div class="small text-secondary">{{ $client->website_url ?: 'ไม่ระบุ URL' }}</div></td>
                    <td>{{ number_format($client->rate_limit_per_minute) }} req/min</td>
                    <td>
                        @foreach($client->apiKeys as $key)
                            <div class="small font-monospace">{{ $key->key_prefix }}…
                                @if($key->revoked_at)<span class="badge text-bg-secondary">ยกเลิก</span>@elseif($key->expires_at && $key->expires_at->isPast())<span class="badge text-bg-warning">หมดอายุ</span>@else<span class="badge text-bg-success">ใช้งาน</span>@endif
                            </div>
                        @endforeach
                    </td>
                    <td>{{ number_format($client->usage_logs_count) }} requests</td>
                    <td><span class="badge {{ $client->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $client->is_active ? 'เปิด' : 'ปิด' }}</span></td>
                    <td class="text-end text-nowrap">
                        <form method="post" action="{{ route_path('api-clients.rotate', $client->id) }}" class="d-inline" onsubmit="return confirm('ยืนยันหมุน API key? key เดิมจะใช้ไม่ได้ทันที')">@csrf<button class="btn btn-sm btn-outline-primary" title="หมุน key"><i class="bi bi-arrow-repeat"></i></button></form>
                        <form method="post" action="{{ route_path('api-clients.toggle', $client->id) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" title="เปิด/ปิด client"><i class="bi bi-power"></i></button></form>
                    </td>
                </tr>
                @foreach($client->apiKeys as $key)
                    @if(!$key->revoked_at)
                    <tr class="table-light"><td colspan="5" class="text-end small text-secondary">{{ $key->name }} · ใช้ล่าสุด {{ $key->last_used_at?->format('Y-m-d H:i') ?? 'ยังไม่เคยใช้' }}</td><td class="text-end"><form method="post" action="{{ route_path('api-clients.keys.revoke', $key->id) }}" class="d-inline" onsubmit="return confirm('ยืนยันยกเลิก key นี้?')">@csrf<button class="btn btn-sm btn-outline-danger">ยกเลิก key</button></form></td></tr>
                    @endif
                @endforeach
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-5">ยังไม่มีเว็บไซต์ลูกค้า <a href="{{ route_path('api-clients.create') }}">เพิ่มเว็บไซต์แรก</a></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
