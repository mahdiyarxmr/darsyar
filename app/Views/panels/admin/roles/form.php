<?php

use App\Core\Csrf;
use App\Core\DateHelper;
use App\Core\Icon;
use App\Core\Translator;
use App\Core\Ui;
use App\Core\View;

$role = $role ?? [];
$permissionsGrouped = $permissionsGrouped ?? [];
$assignedPermIds = $assignedPermIds ?? [];
$isSystem = (int) ($role['is_system'] ?? 0) === 1;
?>

<?= Ui::breadcrumbs([
    ['label' => Translator::get('panel.super_admin'), 'url' => '/admin/dashboard'],
    ['label' => Translator::get('menu.roles_permissions'), 'url' => '/admin/roles'],
    ['label' => 'ویرایش نقش: ' . ($role['display_name'] ?: $role['slug'])],
]) ?>

<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:10px;">
            <h1 class="page-title">ویرایش نقش و دسترسی‌ها: <?= View::e($role['display_name'] ?: $role['slug']) ?></h1>
            <?php if ($isSystem): ?>
                <span class="badge badge-primary">نقش سیستمی</span>
            <?php else: ?>
                <span class="badge badge-success">نقش سفارشی (دستی)</span>
            <?php endif; ?>
        </div>
        <p class="text-muted" style="margin-top:4px;font-size:13px;">
            شناسه یکتای نقش: <code style="font-weight:700;"><?= View::e($role['slug']) ?></code>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= View::e(View::url('/admin/roles')) ?>" class="btn btn-secondary">
            <?= Icon::svg('arrow-right', 16) ?>
            <span>بازگشت به فهرست نقش‌ها</span>
        </a>
    </div>
</div>

<form method="POST" action="<?= View::e(View::url('/admin/roles/' . (int) $role['id'] . '/update')) ?>">
    <?= Csrf::field() ?>

    <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
            <h3 class="card-title">مشخصات اصلی نقش</h3>
        </div>

        <div class="form-row">
            <div class="form-group" style="flex:1;">
                <label class="form-label">عنوان فارسی نقش: <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="display_name" value="<?= View::e($role['display_name'] ?? '') ?>" required>
            </div>

            <div class="form-group" style="flex:1;">
                <label class="form-label">شناسه انگلیسی نقش (Slug):</label>
                <input type="text" class="form-control" value="<?= View::e($role['slug']) ?>" disabled dir="ltr">
                <div class="form-hint">شناسه یکتای سیستمی جهت حفظ یکپارچگی روت‌ها قابل تغییر نیست.</div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group" style="flex:1;">
                <label class="form-label">پنل / نقش پایه ارث‌بری: <span class="text-danger">*</span></label>
                <select class="form-control" name="base_role" required>
                    <?php
                    $baseRoles = [
                        'vice_principal' => 'معاون آموزشی / اجرایی (vice_principal)',
                        'director' => 'مدیر مدرسه (director)',
                        'teacher' => 'دبیر / آموزگار (teacher)',
                        'counselor' => 'مشاور تحصیلی (counselor)',
                        'super_admin' => 'مدیر ارشد سامانه (super_admin)',
                        'student' => 'دانش‌آموز (student)',
                        'parent' => 'ولی دانش‌آموز (parent)',
                    ];
                    $curBase = $role['base_role'] ?? 'vice_principal';
                    ?>
                    <?php foreach ($baseRoles as $bKey => $bLabel): ?>
                        <option value="<?= View::e($bKey) ?>" <?= $curBase === $bKey ? 'selected' : '' ?>><?= View::e($bLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-hint">پایه‌ای که ظاهر سایدبار و تنظیمات اصلی پنل از آن الگوبرداری می‌شود.</div>
            </div>

            <div class="form-group" style="flex:1;">
                <label class="form-label">صفحه فرود پیش‌فرض (Home Route):</label>
                <input type="text" class="form-control" name="home_route" value="<?= View::e($role['home_route'] ?? '/dashboard') ?>" dir="ltr">
                <div class="form-hint">مسیر ریدایرکت کاربر پس از ورود به سامانه (مثلاً: /vice-principal/dashboard)</div>
            </div>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">توضیحات و شرح مسئولیت‌ها:</label>
            <textarea class="form-control" name="description" rows="2"><?= View::e($role['description'] ?? '') ?></textarea>
        </div>
    </div>

    <!-- Permission Matrix Card -->
    <div class="card" style="margin-bottom:24px;">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <div>
                <h3 class="card-title">ماتریس دسترسی‌ها و پرمیشن‌های ماژولار</h3>
                <p class="text-muted" style="margin:2px 0 0;font-size:12px;">تیک هر دسترسی را جهت اعطای مجوز به این نقش فعال یا غیرفعال کنید</p>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="setAllPerms(true)">انتخاب همه</button>
                <button type="button" class="btn btn-outline btn-sm" onclick="setAllPerms(false)">لغو همه</button>
            </div>
        </div>

        <?php foreach ($permissionsGrouped as $mod => $perms): ?>
            <div style="margin-bottom:20px;background:var(--surface-secondary);border:1px solid var(--border);border-radius:8px;padding:14px 18px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid var(--border);">
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-weight:700;font-size:14px;color:var(--primary);"><?= Icon::svg('folder', 15) ?> ماژول: <?= View::e($mod) ?></span>
                        <span class="badge badge-muted" style="font-size:11px;"><?= View::e(DateHelper::number(count($perms))) ?> مجوز</span>
                    </div>
                    <button type="button" class="btn btn-secondary btn-sm" style="font-size:11px;padding:2px 8px;" onclick="toggleModPerms('mod_<?= View::e($mod) ?>')">معکوس‌سازی این بخش</button>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(260px, 1fr));gap:8px;" class="mod_<?= View::e($mod) ?>">
                    <?php foreach ($perms as $p): ?>
                        <?php $checked = in_array((int) $p['id'], $assignedPermIds, true); ?>
                        <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;background:var(--surface);padding:6px 10px;border-radius:6px;border:1px solid var(--border-subtle);transition:all 0.15s ease;" class="perm-label">
                            <input type="checkbox" name="permissions[]" value="<?= (int) $p['id'] ?>" class="perm-chk mod_<?= View::e($mod) ?>_chk" <?= $checked ? 'checked' : '' ?>>
                            <div>
                                <div style="font-weight:600;font-family:monospace;font-size:12px;"><?= View::e($p['slug']) ?></div>
                                <?php if (!empty($p['description']) && $p['description'] !== $p['slug']): ?>
                                    <div class="text-muted" style="font-size:11px;"><?= View::e($p['description']) ?></div>
                                <?php endif; ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:12px;margin-bottom:40px;">
        <a href="<?= View::e(View::url('/admin/roles')) ?>" class="btn btn-secondary">انصراف و بازگشت</a>
        <button type="submit" class="btn btn-primary" style="padding:10px 24px;font-size:14px;font-weight:700;">
            <?= Icon::svg('save', 16) ?>
            <span>ذخیره تغییرات نقش و دسترسی‌ها</span>
        </button>
    </div>
</form>

<script>
function setAllPerms(checked) {
    document.querySelectorAll('.perm-chk').forEach(c => c.checked = checked);
}
function toggleModPerms(className) {
    document.querySelectorAll('.' + className + '_chk').forEach(c => c.checked = !c.checked);
}
</script>
