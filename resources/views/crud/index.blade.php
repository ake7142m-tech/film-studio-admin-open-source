@extends('layouts.admin')
@section('title', $title)
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">{{ $title }} <span class="text-secondary fs-6">({{ number_format($rows->total()) }})</span></h1>
    <div class="d-flex flex-wrap gap-2">
        @if($searchable || $filters)
            <form method="get" class="d-flex gap-2">
                @if($searchable)
                    <input type="search" name="q" value="{{ $q }}" placeholder="ค้นหา..." class="form-control form-control-sm">
                @endif
                @foreach($filters as $name => $f)
                    <select name="{{ $name }}" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ $f['label'] }}</option>
                        @foreach($f['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endforeach
                <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
            </form>
        @endif
        <a href="{{ route_path($prefix.'.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> เพิ่ม</a>
    </div>
</div>

@if($prefix === 'movies')
<form id="bulk-publish-form" method="post" action="{{ route_path('movies.bulk-publish') }}" class="card card-body shadow-sm mb-3 py-2">
    @csrf
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="small text-secondary"><i class="bi bi-check2-square me-1"></i>เลือกหนังจากตารางแล้วเผยแพร่พร้อมกัน</span>
        <button id="bulk-publish-submit" class="btn btn-success btn-sm" type="submit" disabled><i class="bi bi-send-check me-1"></i>เผยแพร่รายการที่เลือก</button>
    </div>
</form>
@endif

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                @if($prefix === 'movies')<th class="text-center"><input id="select-all-movies" type="checkbox" class="form-check-input" aria-label="เลือกทั้งหมด"></th>@endif
                @foreach($columns as $c)<th>{{ $c['label'] }}</th>@endforeach
                <th class="text-end">จัดการ</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    @if($prefix === 'movies')<td class="text-center"><input type="checkbox" class="form-check-input bulk-movie" value="{{ $row->id }}" aria-label="เลือก {{ $row->title }}"></td>@endif
                    @foreach($columns as $c)
                        <?php
                        $v = data_get($row, $c['key']);
                        $type = $c['type'] ?? 'text';
                        $cell = e($v ?? '-');
                        if ($type === 'image') {
                            $imageUrl = \App\Support\MediaUrl::resolve($v);
                            $cell = $imageUrl
                                ? '<img class="thumb" src="'.e($imageUrl).'" alt="">'
                                : '<span class="text-secondary">-</span>';
                        } elseif ($type === 'money') {
                            $cell = number_format((float) $v, 2);
                        } elseif ($type === 'coins') {
                            $cell = '<span class="fw-semibold text-warning-emphasis">'.number_format((int) $v).'</span>';
                        } elseif ($type === 'date') {
                            $cell = $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '-';
                        } elseif ($type === 'movie_status') {
                            $labels = ['draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร'];
                            $class = $v === 'published' ? 'text-bg-success' : ($v === 'archived' ? 'text-bg-secondary' : 'text-bg-warning');
                            $cell = '<span class="badge '.$class.'">'.e($labels[$v] ?? $v).'</span>';
                        } elseif ($type === 'featured') {
                            $cell = $v ? '<span class="badge text-bg-primary">แนะนำ</span>' : '<span class="text-secondary">-</span>';
                        } elseif ($type === 'active') {
                            $cell = '<span class="badge '.($v ? 'text-bg-success' : 'text-bg-secondary').'">'.($v ? 'เปิด' : 'ปิด').'</span>';
                        } elseif ($type === 'bank') {
                            $bank = \App\Support\ThaiBanks::get((string) $v);
                            $cell = $bank
                                ? '<span class="d-inline-flex align-items-center gap-2 text-nowrap"><img src="'.e(\App\Support\ThaiBanks::iconUrl((string) $v)).'" alt="" width="28" height="28" class="rounded shadow-sm"><span>'.e($bank['thai_name']).'</span></span>'
                                : '<span class="text-secondary">-</span>';
                        } elseif ($type === 'banned') {
                            $cell = '<span class="badge '.($v ? 'text-bg-danger' : 'text-bg-success').'">'.($v ? 'ระงับ' : 'ปกติ').'</span>';
                        } elseif ($type === 'admin_role') {
                            $roles = ['owner' => 'เจ้าของระบบ', 'content_manager' => 'ผู้จัดการเนื้อหา', 'billing_manager' => 'ผู้จัดการการชำระเงิน'];
                            $cell = e($roles[$v] ?? $v ?? '-');
                        }
                        ?>
                        <td>{!! $cell !!}</td>
                    @endforeach
                    <td class="text-end text-nowrap">
                        @foreach($actions as $a)
                            @if(!isset($a['when']) || $a['when']($row))
                                @if(($a['method'] ?? 'get') === 'post')
                                    <form method="post" action="{{ route_path($a['route'], $row->id) }}" class="d-inline"
                                          @if(!empty($a['confirm'])) onsubmit="return confirm('{{ $a['confirm'] }}')" @endif>
                                        @csrf
                                        <button class="btn btn-sm {{ $a['class'] ?? 'btn-outline-secondary' }}" title="{{ $a['label'] }}"><i class="bi {{ $a['icon'] }}"></i></button>
                                    </form>
                                @else
                                    <a href="{{ route_path($a['route'], $row->id) }}" class="btn btn-sm {{ $a['class'] ?? 'btn-outline-secondary' }}" title="{{ $a['label'] }}"><i class="bi {{ $a['icon'] }}"></i></a>
                                @endif
                            @endif
                        @endforeach
                        <a href="{{ route_path($prefix.'.edit', $row->id) }}" class="btn btn-warning btn-sm" title="แก้ไข"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="{{ route_path($prefix.'.destroy', $row->id) }}" class="d-inline"
                              onsubmit="return confirm('ยืนยันการลบข้อมูลนี้?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" title="ลบ"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + ($prefix === 'movies' ? 2 : 1) }}" class="text-center text-secondary py-5">ไม่พบข้อมูล</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
@if($prefix === 'movies')
<script>
(() => {
    const form = document.getElementById('bulk-publish-form');
    const submit = document.getElementById('bulk-publish-submit');
    const selectAll = document.getElementById('select-all-movies');
    const boxes = () => Array.from(document.querySelectorAll('.bulk-movie'));
    const sync = () => { submit.disabled = boxes().every((box) => !box.checked); };
    selectAll?.addEventListener('change', () => { boxes().forEach((box) => { box.checked = selectAll.checked; }); sync(); });
    boxes().forEach((box) => box.addEventListener('change', sync));
    form?.addEventListener('submit', (event) => {
        const selected = boxes().filter((box) => box.checked);
        if (!selected.length || !confirm('ยืนยันเปลี่ยนรายการที่เลือกเป็นเผยแพร่?')) { event.preventDefault(); return; }
        selected.forEach((box) => { const input = document.createElement('input'); input.type = 'hidden'; input.name = 'movie_ids[]'; input.value = box.value; form.appendChild(input); });
    });
})();
</script>
@endif
@endsection
