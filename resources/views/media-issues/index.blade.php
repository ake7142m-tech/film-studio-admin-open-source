@extends('layouts.admin')
@section('title', 'รายงานปัญหาวิดีโอ')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div><h1 class="h4 mb-1">รายงานปัญหาวิดีโอ</h1><p class="text-secondary mb-0">รวบรวมข้อผิดพลาดที่สมาชิกพบขณะรับชม</p></div>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>เวลา</th><th>เรื่อง / ตอน</th><th>สมาชิก</th><th>ข้อผิดพลาด</th><th>สถานะ</th><th></th></tr></thead>
            <tbody>
            @forelse($issues as $issue)
                <tr>
                    <td>{{ $issue->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $issue->movie?->title ?? 'ลบรายการแล้ว' }}<div class="small text-secondary">{{ $issue->episode_id ?: 'ไม่ระบุตอน' }}</div></td>
                    <td>{{ $issue->member?->name ?? 'ลบบัญชีแล้ว' }}<div class="small text-secondary">{{ $issue->member?->username }}</div></td>
                    <td><code>{{ $issue->error_code }}</code></td>
                    <td><span class="badge {{ $issue->status === 'open' ? 'text-bg-warning' : 'text-bg-success' }}">{{ $issue->status === 'open' ? 'รอตรวจสอบ' : 'แก้ไขแล้ว' }}</span>
                        @if($issue->resolved_at)<div class="small text-secondary">{{ $issue->resolved_at->format('d/m/Y H:i') }} · {{ $issue->resolver?->name }}</div>@endif
                    </td>
                    <td>
                        @if($issue->status === 'open')
                            <form method="post" action="{{ route('media-issues.resolve', $issue->id) }}">@csrf<button class="btn btn-sm btn-outline-success">ทำเครื่องหมายว่าแก้ไขแล้ว</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-5">ยังไม่มีรายงานปัญหาวิดีโอ</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $issues->links() }}</div>
@endsection
