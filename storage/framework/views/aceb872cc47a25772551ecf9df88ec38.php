<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b0b0d">
    <title>เข้าสู่ระบบ · <?php echo e(config('app.name', 'Film Studio Admin')); ?></title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <style>
        :root { color-scheme: dark; --accent: #e50914; --accent-bright: #ff2631; --ink: #f7f7f8; --muted: #9a9ba3; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100svh; display: grid; place-items: center; padding: 28px 18px; color: var(--ink); font-family: Inter, 'Noto Sans Thai', Tahoma, sans-serif; background: radial-gradient(ellipse at 50% 0%, rgba(229,9,20,.17), transparent 42%), #0b0b0d; }
        body::before { content: ""; position: fixed; inset: 0; pointer-events: none; opacity: .16; background-image: linear-gradient(rgba(255,255,255,.05) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.05) 1px, transparent 1px); background-size: 40px 40px; mask-image: linear-gradient(to bottom, #000, transparent 85%); }
        .shell { position: relative; width: min(100%, 440px); }
        .brand { text-align: center; margin: 0 0 25px; }
        .brand-mark { width: 58px; height: 58px; display: inline-grid; place-items: center; border: 1px solid rgba(255,255,255,.15); border-radius: 17px; color: white; background: linear-gradient(145deg, #f51a25, #a9030b); box-shadow: 0 12px 38px rgba(229,9,20,.28); }
        .brand-mark svg { width: 30px; height: 30px; }
        .wordmark { margin: 13px 0 0; font: 700 23px/1.15 "Chakra Petch", "Noto Sans Thai", Tahoma, sans-serif; letter-spacing: .12em; }
        .wordmark span { color: var(--accent-bright); }
        .tagline { margin: 8px 0 0; color: #a8a9b1; font-size: 12px; letter-spacing: .035em; }
        .card { border: 1px solid rgba(255,255,255,.12); border-radius: 22px; padding: 30px; background: linear-gradient(150deg, rgba(30,30,34,.96), rgba(17,17,20,.96)); box-shadow: 0 28px 90px rgba(0,0,0,.42), inset 0 1px rgba(255,255,255,.04); backdrop-filter: blur(16px); }
        .eyebrow { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; color: #ff747b; font-size: 11px; font-weight: 700; letter-spacing: .16em; text-transform: uppercase; }
        .eyebrow::before { content: ""; width: 18px; height: 1px; background: var(--accent); }
        h1 { margin: 0; font: 600 28px/1.25 "Chakra Petch", "Noto Sans Thai", Tahoma, sans-serif; letter-spacing: .01em; }
        .intro { margin: 7px 0 23px; color: var(--muted); font-size: 13px; }
        .alert { margin: 0 0 18px; padding: 11px 13px; border: 1px solid rgba(255,74,84,.38); border-radius: 11px; color: #ffc0c3; background: rgba(124,8,15,.22); font-size: 13px; }
        .field { margin: 0 0 17px; }
        .label-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
        label { color: #e5e5e8; font-size: 12px; font-weight: 600; }
        .field-wrap { position: relative; }
        .field-icon { position: absolute; left: 14px; top: 50%; width: 18px; height: 18px; transform: translateY(-50%); color: #868791; pointer-events: none; }
        .input { width: 100%; height: 48px; padding: 0 46px 0 43px; border: 1px solid #3a3a41; border-radius: 11px; outline: none; color: #fff; background: #111114; font: 14px Inter, 'Noto Sans Thai', Tahoma, sans-serif; transition: border-color .16s, box-shadow .16s, background .16s; }
        .input::placeholder { color: #686972; }
        .input:focus { border-color: var(--accent-bright); background: #141416; box-shadow: 0 0 0 3px rgba(229,9,20,.15); }
        .toggle { position: absolute; right: 9px; top: 50%; display: grid; width: 32px; height: 32px; place-items: center; transform: translateY(-50%); border: 0; border-radius: 8px; color: #9899a1; background: transparent; cursor: pointer; }
        .toggle:hover { color: white; background: rgba(255,255,255,.07); }
        .remember { display: flex; align-items: center; gap: 9px; margin: 3px 0 21px; color: #b9bac0; font-size: 12px; }
        .remember input { width: 15px; height: 15px; margin: 0; accent-color: var(--accent); }
        .submit { display: flex; justify-content: center; align-items: center; gap: 10px; width: 100%; min-height: 49px; border: 0; border-radius: 11px; color: white; background: linear-gradient(100deg, #d90712, #f21a24); box-shadow: 0 9px 24px rgba(229,9,20,.23); font: 700 14px "Chakra Petch", "Noto Sans Thai", Tahoma, sans-serif; letter-spacing: .045em; cursor: pointer; transition: transform .16s, filter .16s, box-shadow .16s; }
        .submit:hover { filter: brightness(1.1); transform: translateY(-1px); box-shadow: 0 12px 30px rgba(229,9,20,.3); }
        .submit:focus-visible, .toggle:focus-visible { outline: 2px solid white; outline-offset: 3px; }
        .submit:disabled { opacity: .75; cursor: wait; transform: none; }
        .security { display: flex; justify-content: center; align-items: center; gap: 7px; margin: 17px 0 0; color: #85868f; font-size: 11px; }
        .security svg { color: #72c995; }
        footer { margin-top: 22px; color: #676871; text-align: center; font-size: 10px; letter-spacing: .04em; }
        @media (max-width: 420px) { .card { padding: 24px 20px; border-radius: 18px; } .wordmark { font-size: 20px; } h1 { font-size: 25px; } }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; } }
    </style>
</head>
<body>
<main class="shell">
    <header class="brand">
        <div class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 32 32" fill="none"><path d="M5 10.5h22v15H5z" stroke="currentColor" stroke-width="2"/><path d="m13 14 7 4-7 4v-8Z" fill="currentColor"/><path d="M5 10.5 8 5h19l-3 5.5M12 5l-3 5.5M20 5l-3 5.5" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
        </div>
        <p class="wordmark">FILM STUDIO <span>ADMIN PANEL</span></p>
        <p class="tagline">ระบบจัดการข้อมูลหลังบ้าน · Back-Office System</p>
    </header>

    <section class="card" aria-labelledby="login-title">
        <div class="eyebrow">Secure Access</div>
        <h1 id="login-title">เข้าสู่ระบบ</h1>
        <p class="intro">กรอกบัญชีผู้ดูแลเพื่อจัดการคลังหนังและสมาชิก</p>

        <?php if($errors->any()): ?>
            <div class="alert" role="alert" aria-live="polite">
                <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><?php echo e($message); ?><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><?php echo e($message); ?><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php if(!$errors->has('username') && !$errors->has('password')): ?> กรุณาตรวจสอบข้อมูลที่กรอก <?php endif; ?>
            </div>
        <?php endif; ?>

        <form id="login-form" method="post" action="/login">
            <?php echo csrf_field(); ?>
            <div class="field">
                <div class="label-row"><label for="username">Username</label></div>
                <div class="field-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/><path d="M4.5 20c.6-3.7 3.2-5.5 7.5-5.5s6.9 1.8 7.5 5.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <input class="input" id="username" name="username" type="text" value="<?php echo e(old('username')); ?>" placeholder="ระบุชื่อผู้ใช้" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus aria-describedby="username-error">
                </div>
                <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div id="username-error" class="alert" style="margin:7px 0 0;padding:7px 10px"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <div class="field">
                <div class="label-row"><label for="password">รหัสผ่าน</label></div>
                <div class="field-wrap">
                    <svg class="field-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M8 10V7a4 4 0 0 1 8 0v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><path d="M12 14v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <input class="input" id="password" name="password" type="password" placeholder="กรอกรหัสผ่าน" autocomplete="current-password" required aria-describedby="password-error">
                    <button class="toggle" id="toggle-password" type="button" aria-label="แสดงรหัสผ่าน" aria-pressed="false">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" aria-hidden="true"><path d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.6"/></svg>
                    </button>
                </div>
                <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div id="password-error" class="alert" style="margin:7px 0 0;padding:7px 10px"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>

            <label class="remember"><input type="checkbox" name="remember" value="1" <?php if(old('remember')): echo 'checked'; endif; ?>> จดจำการเข้าสู่ระบบ</label>
            <button class="submit" id="submit-button" type="submit">
                <span>เข้าสู่ระบบ</span>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" aria-hidden="true"><path d="M5 12h13m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </form>
        <div class="security"><svg viewBox="0 0 20 20" width="14" height="14" fill="none" aria-hidden="true"><path d="M10 2.5 16 5v4.8c0 3.5-2.4 6.2-6 7.7-3.6-1.5-6-4.2-6-7.7V5l6-2.5Z" stroke="currentColor" stroke-width="1.5"/><path d="m7.3 9.8 1.8 1.8 3.8-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg> การเชื่อมต่อที่ปลอดภัย · เฉพาะผู้ดูแลระบบ</div>
    </section>
    <footer>© <?php echo e(date('Y')); ?> FILM STUDIO ADMIN · ระบบหลังบ้าน</footer>
</main>
<script>
(() => {
    const input = document.getElementById('password');
    const toggle = document.getElementById('toggle-password');
    const form = document.getElementById('login-form');
    const submit = document.getElementById('submit-button');
    toggle.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
    });
    form.addEventListener('submit', () => {
        if (!form.reportValidity()) return;
        submit.disabled = true;
        submit.querySelector('span').textContent = 'กำลังตรวจสอบ...';
    });
})();
</script>
</body>
</html>
<?php /**PATH /tmp/filmadmin/FilmStudioAdmin/resources/views/auth/login.blade.php ENDPATH**/ ?>