<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $mode === 'register' ? 'สมัครสมาชิก' : 'เข้าสู่ระบบ' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-vh-100 d-flex align-items-center bg-dark text-light">
<main class="container py-5" style="max-width: 520px">
    <div class="card bg-black border-secondary shadow-lg">
        <div class="card-body p-4 p-md-5">
            <a href="{{ route('catalog.index') }}" class="text-decoration-none text-danger fw-bold">FILM STUDIO PLAY</a>
            <h1 class="h3 mt-4">{{ $mode === 'register' ? 'สร้างบัญชีผู้ชม' : 'เข้าสู่ระบบผู้ชม' }}</h1>
            @if($mode === 'register')
                <p class="text-secondary">สมัครแล้วรับชมฟรี 14 วัน จากนั้นต่ออายุ 39 บาทต่อเดือน</p>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <form method="post" action="{{ $mode === 'register' ? route('member.register') : url('/member/login') }}">
                @csrf
                @if($mode === 'register')
                    <div class="mb-3">
                        <label class="form-label" for="name">ชื่อที่แสดง</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="80">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">อีเมล (ไม่บังคับ)</label>
                        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}">
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="username">ชื่อผู้ใช้</label>
                    <input class="form-control" id="username" name="username" value="{{ old('username') }}" required autocomplete="username">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">รหัสผ่าน</label>
                    <input class="form-control" id="password" name="password" type="password" required autocomplete="{{ $mode === 'register' ? 'new-password' : 'current-password' }}">
                </div>
                @if($mode === 'register')
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">ยืนยันรหัสผ่าน</label>
                        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
                    </div>
                @else
                    <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" value="1"> <span class="form-check-label">จดจำฉัน</span></label>
                @endif
                <button class="btn btn-danger w-100">{{ $mode === 'register' ? 'สมัครและเริ่มทดลองใช้ฟรี' : 'เข้าสู่ระบบ' }}</button>
            </form>
            <p class="mt-4 mb-0 small text-secondary">
                @if($mode === 'register')
                    มีบัญชีแล้ว? <a href="{{ route('member.login') }}">เข้าสู่ระบบ</a>
                @else
                    <a class="d-block small mt-3" href="{{ route('member.password.request') }}">ลืมรหัสผ่าน?</a>
                    ยังไม่มีบัญชี? <a href="{{ route('member.register') }}">สมัครทดลองใช้ฟรี 14 วัน</a>
                @endif
            </p>
        </div>
    </div>
</main>
</body>
</html>
