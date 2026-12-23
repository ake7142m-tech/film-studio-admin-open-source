<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ตั้งรหัสผ่านใหม่</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-dark text-light min-vh-100 d-flex align-items-center">
<main class="container py-5" style="max-width:520px">
    <div class="card bg-black border-secondary"><div class="card-body p-4">
        <h1 class="h4">ตั้งรหัสผ่านใหม่</h1>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('member.password.update') }}">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="form-label" for="email">อีเมล</label>
            <input class="form-control mb-3" id="email" name="email" type="email" required value="{{ old('email', $email) }}">
            <label class="form-label" for="password">รหัสผ่านใหม่ (อย่างน้อย 8 ตัว)</label>
            <input class="form-control mb-3" id="password" name="password" type="password" required autocomplete="new-password">
            <label class="form-label" for="password_confirmation">ยืนยันรหัสผ่าน</label>
            <input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
            <button class="btn btn-danger w-100">บันทึกรหัสผ่านใหม่</button>
        </form>
    </div></div>
</main>
</body></html>
