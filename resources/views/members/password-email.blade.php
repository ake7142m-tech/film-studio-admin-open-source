<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>รีเซ็ตรหัสผ่าน</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-dark text-light min-vh-100 d-flex align-items-center">
<main class="container py-5" style="max-width:520px">
    <div class="card bg-black border-secondary"><div class="card-body p-4">
        <h1 class="h4">รีเซ็ตรหัสผ่าน</h1>
        <p class="text-secondary">กรอกอีเมลที่ใช้สมัคร เราจะส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ให้</p>
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('member.password.email') }}">@csrf
            <label class="form-label" for="email">อีเมล</label>
            <input class="form-control mb-3" id="email" name="email" type="email" required value="{{ old('email') }}">
            <button class="btn btn-danger w-100">ส่งลิงก์รีเซ็ต</button>
        </form>
        <a class="d-inline-block mt-3" href="{{ route('member.login') }}">กลับหน้าเข้าสู่ระบบ</a>
    </div></div>
</main>
</body></html>
