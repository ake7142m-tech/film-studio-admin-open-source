@extends('layouts.admin')
@section('title', 'ประวัติเข้าสู่ระบบ')
@section('content')
<h1 class="h4 mb-3">ประวัติเข้าสู่ระบบ</h1>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>เวลา</th><th>ประเภท</th><th>สถานะ</th><th>IP</th><th>เบราว์เซอร์</th><th>ตัวระบุ (hash)</th></tr></thead>
            <tbody>
            @forelse($events as $event)
                <tr>
                    <td class="text-nowrap">{{ $event->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $event->user_type === 'admin' ? 'แอดมิน' : 'สมาชิก' }}</td>
                    <td><span class="badge {{ $event->successful ? 'text-bg-success' : 'text-bg-danger' }}">{{ $event->successful ? 'สำเร็จ' : 'ไม่สำเร็จ' }}</span></td>
                    <td>{{ $event->ip_address ?: '-' }}</td>
                    <td class="small text-break">{{ $event->user_agent ?: '-' }}</td>
                    <td><code>{{ substr($event->username_hash, 0, 16) }}…</code></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">ยังไม่มีประวัติ</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $events->links('pagination::bootstrap-5') }}</div>
@endsection
