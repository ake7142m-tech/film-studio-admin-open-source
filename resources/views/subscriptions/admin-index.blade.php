@extends('layouts.admin')
@section('title', 'ตรวจสอบค่าสมาชิก')
@section('content')
<h1 class="h4 mb-3">ตรวจสอบค่าสมาชิก</h1>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>สมาชิก</th><th>อ้างอิง</th><th>ช่องทาง</th><th>ยอด</th><th>หลักฐาน</th><th>สถานะ</th><th>ตรวจสอบ</th></tr></thead>
            <tbody>
            @forelse($payments as $payment)
                <tr>
                    <td>{{ $payment->member?->name }}<div class="small text-secondary">{{ $payment->member?->username }}</div></td>
                    <td class="small">{{ $payment->reference }}<div class="text-secondary">{{ $payment->created_at->format('d/m/Y H:i') }}</div></td>
                    <td>{{ $payment->paymentMethod?->name ?? '-' }}</td>
                    <td>{{ number_format((float) $payment->amount, 2) }}</td>
                    <td><a href="{{ route('subscription-payments.proof', $payment->id) }}" target="_blank" rel="noopener">เปิดสลิป</a></td>
                    <td>{{ ['pending' => 'รอตรวจสอบ', 'approved' => 'อนุมัติแล้ว', 'rejected' => 'ปฏิเสธ', 'refunded' => 'บันทึกคืนเงิน'][$payment->status] ?? $payment->status }}</td>
                    <td>
                        @if($payment->status === 'pending')
                            <form method="post" action="{{ route('subscription-payments.review', $payment->id) }}" class="d-flex flex-wrap gap-1">
                                @csrf
                                <input name="note" class="form-control form-control-sm" maxlength="255" placeholder="หมายเหตุ">
                                <button name="decision" value="approve" class="btn btn-success btn-sm">อนุมัติ 1 เดือน</button>
                                <button name="decision" value="reject" class="btn btn-outline-danger btn-sm">ปฏิเสธ</button>
                            </form>
                        @elseif($payment->status === 'approved')
                            <span class="small text-secondary">{{ $payment->reviewer?->name }} · {{ $payment->reviewed_at?->format('d/m/Y H:i') }}</span>
                            <form method="post" action="{{ route('subscription-payments.review', $payment->id) }}" class="mt-1 d-flex gap-1" onsubmit="return confirm('บันทึกคืนเงินและยกเลิกสิทธิ์สมาชิก?')">
                                @csrf
                                <input name="note" class="form-control form-control-sm" maxlength="255" placeholder="หมายเหตุคืนเงิน">
                                <button name="decision" value="refund" class="btn btn-outline-danger btn-sm">บันทึกคืนเงิน</button>
                            </form>
                        @else
                            <span class="small text-secondary">{{ $payment->reviewer?->name }} · {{ $payment->reviewed_at?->format('d/m/Y H:i') }}</span>
                            @if($payment->review_note)<div class="small">{{ $payment->review_note }}</div>@endif
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">ยังไม่มีคำขอชำระเงิน</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $payments->links('pagination::bootstrap-5') }}</div>
@endsection
