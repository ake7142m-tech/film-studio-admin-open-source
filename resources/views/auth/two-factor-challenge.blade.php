<!doctype html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>ยืนยันตัวตน · {{ config('app.name') }}</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-dark text-light min-vh-100 d-flex align-items-center">
<main class="container py-5" style="max-width:480px">
    <div class="card bg-black border-secondary"><div class="card-body p-4">
        <h1 class="h4">ยืนยันตัวตนสองขั้นตอน</h1>
        <p class="text-secondary">กรอกรหัส 6 หลักจากแอป Authenticator</p>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('admin.two-factor.challenge') }}">@csrf
            <label class="form-label" for="code">รหัสยืนยัน</label>
            <input class="form-control mb-3" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code">
            <button class="btn btn-danger w-100">ยืนยันและเข้าสู่ระบบ</button>
        </form>
    </div></div>
</main>
</body></html>
