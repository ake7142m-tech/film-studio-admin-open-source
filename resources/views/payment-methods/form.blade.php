@extends('layouts.admin')
@section('title', 'วิธีชำระเงิน')
@section('content')
@php
    $editing = $method->exists;
    $selected = old('driver', $method->driver ?: array_key_first($drivers));
@endphp
<h1 class="h4 mb-3">{{ $editing ? 'แก้ไข' : 'เพิ่ม' }}วิธีชำระเงิน</h1>

<div class="card shadow-sm" style="max-width:720px">
    <div class="card-body">
        <form method="post" action="{{ $editing ? route('payment-methods.update', $method->id) : route('payment-methods.store') }}">
            @csrf
            @if($editing) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">ประเภท</label>
                <select name="driver" id="driver" class="form-select @error('driver') is-invalid @enderror">
                    @foreach($drivers as $key => $d)
                        <option value="{{ $key }}" @selected($selected === $key)>{{ $d->label() }}</option>
                    @endforeach
                </select>
                @error('driver')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">ชื่อที่แสดงหน้าบ้าน</label>
                <input type="text" name="name" value="{{ old('name', $method->name) }}" class="form-control @error('name') is-invalid @enderror">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label">คำอธิบาย (ไม่บังคับ)</label>
                <input type="text" name="description" value="{{ old('description', $method->description) }}" class="form-control @error('description') is-invalid @enderror">
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label">ลำดับการแสดง</label>
                    <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $method->sort_order ?? 0) }}" class="form-control @error('sort_order') is-invalid @enderror">
                    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6 mb-3 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input type="checkbox" class="form-check-input" role="switch" name="is_active" id="is_active" value="1"
                               @checked(old('is_active', $method->is_active ?? true))>
                        <label class="form-check-label" for="is_active">เปิดใช้งาน (แสดงหน้าบ้าน)</label>
                    </div>
                </div>
            </div>

            <hr>
            @foreach($drivers as $key => $d)
                <div class="driver-fields" data-driver="{{ $key }}" @if($selected !== $key) hidden @endif>
                    <h2 class="h6 mb-3">ตั้งค่า {{ $d->label() }}</h2>
                    @foreach($d->fields() as $name => $f)
                        @php
                            $fieldKey = "config.$key.$name";
                            $isSecret = !empty($f['secret']) || ($f['type'] ?? 'text') === 'password';
                            $stored = ($method->driver === $key) ? ($method->config[$name] ?? null) : null;
                            $value = $isSecret ? '' : old($fieldKey, $stored);
                        @endphp
                        <div class="mb-3">
                            <label class="form-label">{{ $f['label'] }}</label>
                            @if(($f['type'] ?? 'text') === 'textarea')
                                <textarea name="config[{{ $key }}][{{ $name }}]" rows="3" class="form-control @error($fieldKey) is-invalid @enderror">{{ $value }}</textarea>
                            @else
                                <input type="{{ $isSecret ? 'password' : 'text' }}" name="config[{{ $key }}][{{ $name }}]" value="{{ $value }}"
                                       @if($isSecret) autocomplete="new-password" placeholder="{{ $stored ? '•••••• (ตั้งค่าไว้แล้ว เว้นว่างเพื่อใช้ค่าเดิม)' : '' }}" @endif
                                       class="form-control @error($fieldKey) is-invalid @enderror">
                            @endif
                            @error($fieldKey)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            @if(!empty($f['help']))<div class="form-text">{{ $f['help'] }}</div>@endif
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="d-flex gap-2">
                <button class="btn btn-primary">บันทึก</button>
                <a href="{{ route('payment-methods.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>

<script>
    const sel = document.getElementById('driver');
    const sync = () => document.querySelectorAll('.driver-fields').forEach(el => el.hidden = el.dataset.driver !== sel.value);
    sel.addEventListener('change', sync);
</script>
@endsection
