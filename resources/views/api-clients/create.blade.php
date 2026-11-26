@extends('layouts.admin')
@section('title', 'เพิ่มเว็บไซต์ลูกค้า')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">เพิ่มเว็บไซต์ลูกค้า</h1><a href="{{ route_path('api-clients.index') }}" class="btn btn-outline-secondary btn-sm">ย้อนกลับ</a></div>
<div class="card shadow-sm"><div class="card-body">
<form method="post" action="{{ route_path('api-clients.store') }}">
    @csrf
    <div class="mb-3"><label class="form-label">ชื่อเว็บไซต์ลูกค้า</label><input name="name" value="{{ old('name') }}" required maxlength="120" class="form-control @error('name') is-invalid @enderror">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label">เว็บไซต์ (ถ้ามี)</label><input type="url" name="website_url" value="{{ old('website_url') }}" maxlength="2048" placeholder="https://client.example" class="form-control @error('website_url') is-invalid @enderror">@error('website_url')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label">โควตา requests ต่อนาที</label><input type="number" name="rate_limit_per_minute" value="{{ old('rate_limit_per_minute', 60) }}" min="1" max="100000" required class="form-control @error('rate_limit_per_minute') is-invalid @enderror"><div class="form-text">ใช้กับทุก API key ของเว็บไซต์นี้รวมกัน</div>@error('rate_limit_per_minute')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="alert alert-info small">ระบบจะสร้าง API key ให้หลังบันทึก และจะแสดง plaintext เพียงครั้งเดียวในหน้าถัดไป ห้ามส่ง SeriesJeen API key ในช่องนี้</div>
    <button class="btn btn-primary">สร้างเว็บไซต์และ API key</button>
</form>
</div></div>
@endsection
