@extends('layouts.admin')
@section('title', 'ความปลอดภัยบัญชี')
@section('content')
<h1 class="h4 mb-3">การยืนยันตัวตนสองขั้นตอน</h1>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card shadow-sm" style="max-width:680px"><div class="card-body">
    @if($admin->two_factor_confirmed_at)
        <p class="text-success"><i class="bi bi-shield-check me-1"></i>เปิดใช้งานแล้ว</p>
        <p class="text-secondary">ระบบจะขอรหัสจากแอป Authenticator หลังจากตรวจสอบรหัสผ่านทุกครั้ง</p>
        <form method="post" action="{{ route('admin.two-factor.disable') }}" onsubmit="return confirm('ปิดการยืนยันสองขั้นตอน?')">
            @csrf @method('DELETE')
            <label class="form-label" for="disable-code">กรอกรหัสปัจจุบันเพื่อปิด</label>
            <div class="input-group"><input class="form-control" id="disable-code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required><button class="btn btn-outline-danger">ปิดใช้งาน</button></div>
        </form>
    @else
        <p>เพิ่มบัญชีนี้ในแอป Authenticator โดยกรอกรหัสลับนี้ หรือสแกนด้วยแอปที่รองรับ</p>
        <div class="alert alert-warning text-break"><strong>รหัสลับ:</strong> <code>{{ $secret }}</code></div>
        <p class="small text-secondary">บัญชี: {{ $admin->username }} · Film Studio Admin</p>
        <form method="post" action="{{ route('admin.two-factor.enable') }}">
            @csrf
            <label class="form-label" for="enable-code">กรอกรหัส 6 หลักจากแอปเพื่อยืนยันการตั้งค่า</label>
            <div class="input-group"><input class="form-control" id="enable-code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required><button class="btn btn-primary">เปิดใช้งาน</button></div>
        </form>
    @endif
</div></div>
@endsection
