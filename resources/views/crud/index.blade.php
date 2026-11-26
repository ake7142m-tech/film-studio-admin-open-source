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

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                @foreach($columns as $c)<th>{{ $c['label'] }}</th>@endforeach
                <th class="text-end">จัดการ</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($columns as $c)
                        @php $v = data_get($row, $c['key']); $type = $c['type'] ?? 'text'; @endphp
                        <td>
                            @if($type === 'image')
                                @php($imageUrl = \App\Support\MediaUrl::resolve($v))
                                @if($imageUrl)
                                    <img class="thumb" src="{{ $imageUrl }}" alt="">
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            @elseif($type === 'money')
                                {{ number_format((float) $v, 2) }}
                            @elseif($type === 'coins')
                                <span class="fw-semibold text-warning-emphasis">{{ number_format((int) $v) }}</span>
                            @elseif($type === 'date')
                                {{ $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '-' }}
                            @elseif($type === 'movie_status')
                                @php $statusLabels = ['draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร']; @endphp
                                <span class="badge {{ $v === 'published' ? 'text-bg-success' : ($v === 'archived' ? 'text-bg-secondary' : 'text-bg-warning') }}">{{ $statusLabels[$v] ?? $v }}</span>
                            @elseif($type === 'featured')
                                @if($v)
                                    <span class="badge text-bg-primary">แนะนำ</span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            @elseif($type === 'active')
                                <span class="badge {{ $v ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $v ? 'เปิด' : 'ปิด' }}</span>
                            @elseif($type === 'bank')
                                @php $bank = \App\Support\ThaiBanks::get((string) $v); @endphp
                                @if($bank)
                                    <span class="d-inline-flex align-items-center gap-2 text-nowrap">
                                        <img src="{{ \App\Support\ThaiBanks::iconUrl((string) $v) }}" alt="" width="28" height="28" class="rounded shadow-sm">
                                        <span>{{ $bank['thai_name'] }}</span>
                                    </span>
                                @else
                                    <span class="text-secondary">-</span>
                                @endif
                            @elseif($type === 'banned')
                                <span class="badge {{ $v ? 'text-bg-danger' : 'text-bg-success' }}">{{ $v ? 'ระงับ' : 'ปกติ' }}</span>
                            @else
                                {{ $v ?? '-' }}
                            @endif
                        </td>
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
                <tr><td colspan="{{ count($columns) + 1 }}" class="text-center text-secondary py-5">ไม่พบข้อมูล</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
@endsection
