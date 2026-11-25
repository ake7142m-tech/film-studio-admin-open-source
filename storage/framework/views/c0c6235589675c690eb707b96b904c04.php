<?php $__env->startSection('title', $title); ?>
<?php $__env->startSection('content'); ?>
<?php $editing = $row->exists; ?>
<h1 class="h4 mb-3"><?php echo e($editing ? 'แก้ไข' : 'เพิ่ม'); ?><?php echo e($title); ?></h1>

<div class="card shadow-sm" style="max-width:720px">
    <div class="card-body">
        <form method="post" enctype="multipart/form-data"
              action="<?php echo e($editing ? route_path($prefix.'.update', $row->getKey()) : route_path($prefix.'.store')); ?>">
            <?php echo csrf_field(); ?>
            <?php if($editing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

            <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $type = $f['type'] ?? 'text';
                    $current = $row->{$name} ?? null;
                    if ($current instanceof \DateTimeInterface) { $current = $current->format('Y-m-d'); }
                    $value = $type === 'password' ? '' : old($name, $current ?? ($f['default'] ?? null));
                    $invalid = $errors->has($name) ? 'is-invalid' : '';
                ?>
                <div class="mb-3">
                    <label for="f_<?php echo e($name); ?>" class="form-label"><?php echo e($f['label']); ?></label>

                    <?php if($type === 'textarea'): ?>
                        <textarea id="f_<?php echo e($name); ?>" name="<?php echo e($name); ?>" rows="4" class="form-control <?php echo e($invalid); ?>"><?php echo e($value); ?></textarea>

                    <?php elseif($type === 'select'): ?>
                        <select id="f_<?php echo e($name); ?>" name="<?php echo e($name); ?>" class="form-select <?php echo e($invalid); ?>">
                            <option value="">-- เลือก --</option>
                            <?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optValue => $optLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($optValue); ?>" <?php if((string) $value === (string) $optValue): echo 'selected'; endif; ?>><?php echo e($optLabel); ?></option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>

                    <?php elseif($type === 'bank_select'): ?>
                        <div class="bank-picker" data-bank-picker>
                            <input id="f_<?php echo e($name); ?>" type="hidden" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>" data-bank-input>
                            <button type="button" class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-between text-start bank-picker-trigger <?php echo e($invalid); ?>"
                                    aria-label="เลือกธนาคาร" aria-expanded="false" aria-controls="bank-menu-<?php echo e($name); ?>" data-bank-trigger>
                                <span class="d-flex align-items-center gap-2">
                                    <span class="text-secondary" data-bank-empty>-- เลือกธนาคาร --</span>
                                    <span class="d-flex align-items-center gap-2" data-bank-selected hidden>
                                        <img data-bank-trigger-icon alt="" width="28" height="28" class="rounded">
                                        <span data-bank-trigger-label></span>
                                    </span>
                                </span>
                                <i class="bi bi-chevron-down small" aria-hidden="true"></i>
                            </button>
                            <div id="bank-menu-<?php echo e($name); ?>" class="bank-picker-menu" data-bank-menu hidden>
                                <div class="p-2 border-bottom">
                                    <input type="search" class="form-control form-control-sm" placeholder="ค้นหาธนาคาร..." aria-label="ค้นหาธนาคาร" data-bank-search>
                                </div>
                                <div class="bank-picker-options" role="listbox" aria-label="รายการธนาคาร">
                                    <?php $__currentLoopData = $f['options']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $optValue => $bank): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <button type="button" class="bank-option" role="option" aria-selected="<?php echo e((string) $value === (string) $optValue ? 'true' : 'false'); ?>"
                                                data-bank-option value="<?php echo e($optValue); ?>"
                                                data-bank-name="<?php echo e($bank['thai_name']); ?>"
                                                data-search="<?php echo e(\App\Support\ThaiBanks::shortName($optValue)); ?> <?php echo e($bank['thai_name']); ?> <?php echo e($bank['nice_name']); ?> <?php echo e(strtoupper($optValue)); ?>"
                                                data-icon-url="<?php echo e(\App\Support\ThaiBanks::iconUrl($optValue)); ?>">
                                            <img data-bank-option-icon alt="" width="28" height="28" class="rounded" loading="lazy">
                                            <span><?php echo e(\App\Support\ThaiBanks::shortName($optValue)); ?></span>
                                        </button>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    <div class="text-secondary small text-center p-3" data-bank-no-results hidden>ไม่พบธนาคารที่ค้นหา</div>
                                </div>
                                <div class="px-2 py-1 border-top text-secondary" style="font-size:.75rem">ไอคอนจาก Thai Banks Icon โดย AomDEV</div>
                            </div>
                            <div class="form-text">เลือกจากรายการที่แสดงไอคอนและชื่อธนาคาร</div>
                        </div>

                    <?php elseif($type === 'image'): ?>
                        <?php ($imageUrl = \App\Support\MediaUrl::resolve($current)); ?>
                        <?php if($imageUrl): ?>
                            <div class="mb-2"><img src="<?php echo e($imageUrl); ?>" alt="" style="max-height:120px" class="rounded border"></div>
                        <?php endif; ?>
                        <input id="f_<?php echo e($name); ?>" type="file" name="<?php echo e($name); ?>" accept="image/jpeg,image/png,image/webp" class="form-control <?php echo e($invalid); ?>">

                    <?php else: ?>
                        <input id="f_<?php echo e($name); ?>" type="<?php echo e($type); ?>" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>"
                               <?php if(isset($f['step'])): ?> step="<?php echo e($f['step']); ?>" <?php endif; ?>
                               <?php if($type === 'password'): ?> autocomplete="new-password" <?php endif; ?>
                               class="form-control <?php echo e($invalid); ?>">
                    <?php endif; ?>

                    <?php $__errorArgs = [$name];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="invalid-feedback d-block"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    <?php if(!empty($f['help'])): ?><div class="form-text"><?php echo e($f['help']); ?></div><?php endif; ?>
                </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<style>
.bank-picker { position: relative; }
.bank-picker-trigger { min-height: 44px; }
.bank-picker-menu { position: absolute; z-index: 1050; inset: calc(100% + .25rem) 0 auto; background: #fff; border: 1px solid #ced4da; border-radius: .5rem; box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); }
.bank-picker-menu[hidden] { display: none; }
.bank-picker-options { max-height: 280px; overflow-y: auto; overscroll-behavior: contain; }
.bank-option { display: flex; align-items: center; gap: .65rem; width: 100%; min-height: 44px; padding: .45rem .75rem; border: 0; background: #fff; color: #212529; text-align: left; }
.bank-option:hover, .bank-option:focus-visible { background: #f1f5f9; outline: none; }
.bank-option[aria-selected="true"] { background: #e8f1ff; font-weight: 600; }
.bank-picker-trigger img, .bank-option img { object-fit: contain; flex: 0 0 auto; }
</style>
<script>
document.querySelectorAll('[data-bank-picker]').forEach((picker) => {
    const input = picker.querySelector('[data-bank-input]');
    const trigger = picker.querySelector('[data-bank-trigger]');
    const selectedWrap = picker.querySelector('[data-bank-selected]');
    const selectedIcon = picker.querySelector('[data-bank-trigger-icon]');
    const selectedLabel = picker.querySelector('[data-bank-trigger-label]');
    const emptyLabel = picker.querySelector('[data-bank-empty]');
    const menu = picker.querySelector('[data-bank-menu]');
    const search = picker.querySelector('[data-bank-search]');
    const options = [...picker.querySelectorAll('[data-bank-option]')];
    const noResults = picker.querySelector('[data-bank-no-results]');

    const loadIcons = () => options.forEach((option) => {
        const image = option.querySelector('[data-bank-option-icon]');
        if (!image.src) image.src = option.dataset.iconUrl;
    });

    const closeMenu = () => {
        menu.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
    };

    const updateSelected = () => {
        const option = options.find((item) => item.value === input.value);
        options.forEach((item) => item.setAttribute('aria-selected', item === option ? 'true' : 'false'));
        if (!option) {
            selectedWrap.hidden = true;
            emptyLabel.hidden = false;
            return;
        }
        loadIcons();
        const optionIcon = option.querySelector('[data-bank-option-icon]');
        selectedIcon.src = optionIcon.src || option.dataset.iconUrl;
        selectedIcon.alt = '';
        selectedLabel.textContent = option.dataset.bankName || option.textContent.trim();
        selectedWrap.hidden = false;
        emptyLabel.hidden = true;
    };

    trigger.addEventListener('click', () => {
        menu.hidden = !menu.hidden;
        trigger.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
        if (!menu.hidden) loadIcons();
    });

    options.forEach((option) => option.addEventListener('click', () => {
        input.value = option.value;
        updateSelected();
        closeMenu();
        trigger.focus();
    }));

    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        options.forEach((option) => {
            const matches = option.dataset.search.toLocaleLowerCase().includes(query);
            option.hidden = !matches;
            visible += matches ? 1 : 0;
        });
        noResults.hidden = visible !== 0;
    });

    trigger.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });

    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) closeMenu();
    });

    updateSelected();
});
</script>

            <div class="d-flex gap-2">
                <button class="btn btn-primary">บันทึก</button>
                <a href="<?php echo e(route_path($prefix.'.index')); ?>" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /tmp/filmadmin/FilmStudioAdmin/resources/views/crud/form.blade.php ENDPATH**/ ?>