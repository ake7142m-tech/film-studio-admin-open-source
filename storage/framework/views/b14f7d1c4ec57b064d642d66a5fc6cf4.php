<?php $__env->startSection('title', 'แดชบอร์ด'); ?>
<?php $__env->startSection('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <div><h1 class="h4 mb-1">แดชบอร์ดหนัง</h1><p class="text-secondary mb-0">ภาพรวมคลังหนังและสถานะการเผยแพร่</p></div>
    <a href="<?php echo e(route_path('movies.create')); ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> เพิ่มหนัง</a>
</div>

<div class="row g-3 mb-4">
    <?php $__currentLoopData = $stats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-lg">
            <a href="<?php echo e(route_path($s['route'])); ?>" class="card text-decoration-none shadow-sm h-100">
                <div class="card-body">
                    <div class="text-secondary small"><?php echo e($s['label']); ?></div>
                    <div class="fs-2 fw-bold text-dark"><?php echo e(number_format($s['count'])); ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">หนังที่เพิ่มล่าสุด</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>โปสเตอร์</th><th>ชื่อหนัง</th><th>หมวดหมู่</th><th>สถานะ</th><th>วันฉาย</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $latestMovies; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movie): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php if($posterUrl = \App\Support\MediaUrl::resolve($movie->poster_path)): ?><img class="thumb" src="<?php echo e($posterUrl); ?>" alt=""><?php else: ?><span class="text-secondary">-</span><?php endif; ?></td>
                    <td><a href="<?php echo e(route_path('movies.edit', $movie->id)); ?>" class="text-decoration-none fw-semibold"><?php echo e($movie->title); ?></a><div class="small text-secondary"><?php echo e($movie->slug); ?></div></td>
                    <td><?php echo e($movie->category?->name ?? '-'); ?></td>
                    <td><span class="badge <?php echo e($movie->status === 'published' ? 'text-bg-success' : ($movie->status === 'archived' ? 'text-bg-secondary' : 'text-bg-warning')); ?>"><?php echo e(['draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร'][$movie->status] ?? $movie->status); ?></span></td>
                    <td><?php echo e($movie->release_date?->format('Y-m-d') ?? '-'); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="5" class="text-center text-secondary py-5">ยังไม่มีหนังในคลัง <a href="<?php echo e(route_path('movies.create')); ?>">เพิ่มหนังเรื่องแรก</a></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /tmp/filmadmin/FilmStudioAdmin/resources/views/dashboard.blade.php ENDPATH**/ ?>