<?php $__env->startSection('title', $title); ?>
<?php $__env->startSection('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0"><?php echo e($title); ?> <span class="text-secondary fs-6">(<?php echo e(number_format($rows->total())); ?>)</span></h1>
    <div class="d-flex flex-wrap gap-2">
        <?php if($searchable || $filters): ?>
            <form method="get" class="d-flex gap-2">
                <?php if($searchable): ?>
                    <input type="search" name="q" value="<?php echo e($q); ?>" placeholder="ค้นหา..." class="form-control form-control-sm">
                <?php endif; ?>
                <?php $__currentLoopData = $filters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <select name="<?php echo e($name); ?>" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value=""><?php echo e($f['label']); ?></option>
                        <?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>" <?php if((string) request($name) === (string) $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-search"></i></button>
            </form>
        <?php endif; ?>
        <a href="<?php echo e(route_path($prefix.'.create')); ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> เพิ่ม</a>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
            <tr>
                <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th><?php echo e($c['label']); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <th class="text-end">จัดการ</th>
            </tr>
            </thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <?php $__currentLoopData = $columns; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php $v = data_get($row, $c['key']); $type = $c['type'] ?? 'text'; ?>
                        <td>
                            <?php if($type === 'image'): ?>
                                <?php($imageUrl = \App\Support\MediaUrl::resolve($v))
                                @if($imageUrl)<img class="thumb" src="{{ $imageUrl }}" alt="">@else<span class="text-secondary">-</span>@endif
                            @elseif($type === 'money')
                                {{ number_format((float) $v, 2) }}
                            @elseif($type === 'coins')
                                <span class="fw-semibold text-warning-emphasis">{{ number_format((int) $v) }}</span>
                            @elseif($type === 'date')
                                {{ $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '-' }}
                            @elseif($type === 'movie_status')
                                @php $statusLabels = ['draft' => 'ฉบับร่าง', 'published' => 'เผยแพร่', 'archived' => 'เก็บถาวร']; ?>
                                <span class="badge <?php echo e($v === 'published' ? 'text-bg-success' : ($v === 'archived' ? 'text-bg-secondary' : 'text-bg-warning')); ?>"><?php echo e($statusLabels[$v] ?? $v); ?></span>
                            <?php elseif($type === 'featured'): ?>
                                <?php if($v): ?><span class="badge text-bg-primary">แนะนำ</span><?php else: ?><span class="text-secondary">-</span><?php endif; ?>
                            <?php elseif($type === 'active'): ?>
                                <span class="badge <?php echo e($v ? 'text-bg-success' : 'text-bg-secondary'); ?>"><?php echo e($v ? 'เปิด' : 'ปิด'); ?></span>
                            <?php elseif($type === 'bank'): ?>
                                <?php $bank = \App\Support\ThaiBanks::get((string) $v); ?>
                                <?php if($bank): ?>
                                    <span class="d-inline-flex align-items-center gap-2 text-nowrap">
                                        <img src="<?php echo e(\App\Support\ThaiBanks::iconUrl((string) $v)); ?>" alt="" width="28" height="28" class="rounded shadow-sm">
                                        <span><?php echo e($bank['thai_name']); ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary">-</span>
                                <?php endif; ?>
                            <?php elseif($type === 'banned'): ?>
                                <span class="badge <?php echo e($v ? 'text-bg-danger' : 'text-bg-success'); ?>"><?php echo e($v ? 'ระงับ' : 'ปกติ'); ?></span>
                            <?php else: ?>
                                <?php echo e($v ?? '-'); ?>

                            <?php endif; ?>
                        </td>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <td class="text-end text-nowrap">
                        <?php $__currentLoopData = $actions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php if(!isset($a['when']) || $a['when']($row)): ?>
                                <?php if(($a['method'] ?? 'get') === 'post'): ?>
                                    <form method="post" action="<?php echo e(route_path($a['route'], $row->id)); ?>" class="d-inline"
                                          <?php if(!empty($a['confirm'])): ?> onsubmit="return confirm('<?php echo e($a['confirm']); ?>')" <?php endif; ?>>
                                        <?php echo csrf_field(); ?>
                                        <button class="btn btn-sm <?php echo e($a['class'] ?? 'btn-outline-secondary'); ?>" title="<?php echo e($a['label']); ?>"><i class="bi <?php echo e($a['icon']); ?>"></i></button>
                                    </form>
                                <?php else: ?>
                                    <a href="<?php echo e(route_path($a['route'], $row->id)); ?>" class="btn btn-sm <?php echo e($a['class'] ?? 'btn-outline-secondary'); ?>" title="<?php echo e($a['label']); ?>"><i class="bi <?php echo e($a['icon']); ?>"></i></a>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route_path($prefix.'.edit', $row->id)); ?>" class="btn btn-warning btn-sm" title="แก้ไข"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="<?php echo e(route_path($prefix.'.destroy', $row->id)); ?>" class="d-inline"
                              onsubmit="return confirm('ยืนยันการลบข้อมูลนี้?')">
                            <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                            <button class="btn btn-danger btn-sm" title="ลบ"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="<?php echo e(count($columns) + 1); ?>" class="text-center text-secondary py-5">ไม่พบข้อมูล</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3"><?php echo e($rows->links('pagination::bootstrap-5')); ?></div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /tmp/filmadmin/FilmStudioAdmin/resources/views/crud/index.blade.php ENDPATH**/ ?>