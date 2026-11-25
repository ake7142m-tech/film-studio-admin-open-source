@extends('layouts.admin')
@section('title', 'เครดิตสมาชิก')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">เครดิต: {{ $member->name }} {{ $member->lastname }}
        @if($member->is_banned)<span class="badge text-bg-danger ms-2">ระงับ</span>@endif
    </h1>
    <a href="{{ route_path('members.index') }}" class="btn btn-outline-secondary btn-sm">กลับ</a>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="text-secondary small">ยอดเครดิตปัจจุบัน</div>
                <div class="display-6 fw-bold text-warning-emphasis">{{ number_format($member->coins) }}</div>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">ปรับยอดเครดิต</div>
            <div class="card-body">
                <form method="post" action="{{ route_path('members.adjust', $member->id) }}">
                    @csrf
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="mode" id="m_add" value="add" @checked(old('mode', 'add') === 'add')>
                        <label class="btn btn-outline-success" for="m_add">➕ เพิ่ม</label>
                        <input type="radio" class="btn-check" name="mode" id="m_sub" value="sub" @checked(old('mode') === 'sub')>
                        <label class="btn btn-outline-danger" for="m_sub">➖ หัก</label>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">จำนวนเครดิต</label>
                        <input type="number" name="amount" min="1" value="{{ old('amount') }}" required
                               class="form-control @error('amount') is-invalid @enderror">
                        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">หมายเหตุ</label>
                        <input type="text" name="note" value="{{ old('note') }}" maxlength="255" placeholder="เช่น เติมให้ฟรี / หักค่าปรับ" class="form-control">
                    </div>
                    <button class="btn btn-warning w-100">ยืนยัน</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold">ประวัติเครดิต</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>วันที่</th><th>รายการ</th><th>โดย</th><th class="text-end">จำนวน</th><th class="text-end">คงเหลือ</th></tr></thead>
                    <tbody>
                    @forelse($transactions as $t)
                        <tr>
                            <td class="text-nowrap small">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $t->description ?? '-' }} <span class="badge text-bg-light">{{ $t->type }}</span></td>
                            <td class="small text-secondary">{{ $t->admin?->name ?? 'ระบบ' }}</td>
                            <td class="text-end fw-semibold {{ $t->amount > 0 ? 'text-success' : 'text-danger' }}">{{ $t->amount > 0 ? '+' : '' }}{{ number_format($t->amount) }}</td>
                            <td class="text-end">{{ number_format($t->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">ยังไม่มีรายการ</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-3">{{ $transactions->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
