@extends('layouts.admin')
@section('title', 'วิธีชำระเงิน')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">วิธีชำระเงิน</h1>
    <a href="{{ route('payment-methods.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> เพิ่มวิธีชำระเงิน</a>
</div>

<div class="alert alert-info small">
    หน้าบ้านดึงรายการที่ <strong>เปิดใช้งาน</strong> จาก <code>{{ url('/api/payment-methods') }}</code>
    และรายละเอียดการจ่ายจาก <code>{{ url('/api/payment-methods/{id}/instructions?amount=100') }}</code>
    เปิด/ปิด/แก้ไขที่นี่แล้วมีผลทันที
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>ลำดับ</th><th>ชื่อที่แสดง</th><th>ประเภท</th><th>สถานะ</th><th class="text-end">จัดการ</th></tr></thead>
            <tbody>
            @forelse($methods as $m)
                <tr>
                    <td>{{ $m->sort_order }}</td>
                    <td>{{ $m->name }}<div class="small text-secondary">{{ $m->description }}</div></td>
                    <td>{{ isset($drivers[$m->driver]) ? $drivers[$m->driver]->label() : $m->driver.' (ไม่พบ driver)' }}</td>
                    <td><span class="badge {{ $m->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $m->is_active ? 'เปิด' : 'ปิด' }}</span></td>
                    <td class="text-end text-nowrap">
                        <form method="post" action="{{ route('payment-methods.toggle', $m->id) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm {{ $m->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="เปิด/ปิด">
                                <i class="bi {{ $m->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}"></i>
                            </button>
                        </form>
                        <a href="{{ route('payment-methods.edit', $m->id) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="{{ route('payment-methods.destroy', $m->id) }}" class="d-inline" onsubmit="return confirm('ลบวิธีชำระเงินนี้?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">ยังไม่มีวิธีชำระเงิน</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
