<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> · <?php echo e(config('app.name')); ?></title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <style>
        .sidebar { min-height: 100vh; width: 230px; }
        .sidebar .nav-link { color: #cfd4da; border-radius: .5rem; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,.08); color: #fff; }
        .sidebar .nav-link.active { background: #0d6efd; color: #fff; }
        .thumb { width: 44px; height: 44px; object-fit: cover; border-radius: .4rem; }
    </style>
</head>
<body class="bg-light">
<?php
    $menu = [
        ['dashboard', 'bi-speedometer2', 'แดชบอร์ด', 'dashboard'],
        ['movies.index', 'bi-film', 'คลังหนัง', 'movies.*'],
        ['genres.index', 'bi-collection-play', 'หมวดหมู่ / แนวหนัง', 'genres.*'],
        ['members.index', 'bi-people', 'สมาชิก', 'members.*'],
        ['payment-methods.index', 'bi-credit-card', 'วิธีชำระเงิน', 'payment-methods.*'],
        ['admins.index', 'bi-shield-lock', 'ผู้ดูแลระบบ', 'admins.*'],
        ['integration', 'bi-cloud-arrow-down', 'นำเข้าซีรีส์จาก API', 'integration'],
    ];
?>
<div class="d-flex">
    <nav class="sidebar bg-dark text-white p-3 d-none d-md-block">
        <div class="fs-5 fw-bold mb-4"><i class="bi bi-grid-1x2-fill me-2"></i><?php echo e(config('app.name')); ?></div>
        <ul class="nav nav-pills flex-column gap-1">
            <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $icon, $label, $pattern]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo e(request()->routeIs($pattern) ? 'active' : ''); ?>" href="<?php echo e(route_path($route)); ?>">
                        <i class="bi <?php echo e($icon); ?> me-2"></i><?php echo e($label); ?>

                    </a>
                </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </nav>

    <div class="flex-grow-1">
        <header class="bg-white border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
            <div class="dropdown d-md-none">
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="dropdown"><i class="bi bi-list"></i></button>
                <ul class="dropdown-menu">
                    <?php $__currentLoopData = $menu; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $icon, $label, $pattern]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><a class="dropdown-item" href="<?php echo e(route_path($route)); ?>"><i class="bi <?php echo e($icon); ?> me-2"></i><?php echo e($label); ?></a></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-secondary small"><i class="bi bi-person-circle me-1"></i><?php echo e(auth('admin')->user()->name); ?></span>
                <form method="post" action="<?php echo e(route_path('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="btn btn-outline-danger btn-sm">ออกจากระบบ</button>
                </form>
            </div>
        </header>

        <main class="p-3 p-md-4">
            <?php if(session('success')): ?>
                <div class="alert alert-success alert-dismissible fade show"><?php echo e(session('success')); ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php if(session('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show"><?php echo e(session('error')); ?>

                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>
            <?php echo $__env->yieldContent('content'); ?>
        </main>
    </div>
</div>
</body>
</html>
<?php /**PATH /tmp/filmadmin/FilmStudioAdmin/resources/views/layouts/admin.blade.php ENDPATH**/ ?>