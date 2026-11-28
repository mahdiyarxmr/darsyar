<?php

use App\Core\Csrf;
use App\Core\DateHelper;
use App\Core\Icon;
use App\Core\Translator;
use App\Core\Ui;
use App\Core\View;

$roles = $roles ?? [];
$permissionsGrouped = $permissionsGrouped ?? [];
$stats = $stats ?? [];
?>

<?= Ui::breadcrumbs([
    ['label' => Translator::get('panel.super_admin'), 'url' => '/admin/dashboard'],
    ['label' => Translator::get('menu.roles_permissions')],
]) ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= View::e(Translator::get('menu.roles_permissions')) ?></h1>
        <p class="text-muted" style="margin-top:4px;font-size:13px;">
            تعریف نقش‌های سفارشی جدید، تخصیص دسترسی‌های ماژولار و مدیریت کامل بدون محدودیت‌های هاردکد (Hardcoded)
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" onclick="window.openModal('newRoleModal')">
            <?= Icon::svg('shield-plus', 16) ?>
            <span>تعریف نقش سفارشی جدید</span>
        </button>
    </div>
</div>

<!-- KPI Stats Grid -->
<div class="stat-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">تعداد کل نقش‌ها</span>
            <span class="stat-icon"><?= Icon::svg('shield', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['total_roles'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">نقش‌های فعال در سامانه</div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">نقش‌های سیستمی</span>
            <span class="stat-icon"><?= Icon::svg('lock', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['system_roles'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">نقش‌های هسته و محافظت‌شده</div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">نقش‌های سفارشی (دستی)</span>
            <span class="stat-icon"><?= Icon::svg('sliders', 18) ?></span>
        </div>
        <div class="stat-value" style="color:var(--primary);"><?= View::e(DateHelper::number($stats['custom_roles'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">ایجاد شده توسط مدیریت</div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">کل دسترسی‌های ماژولار</span>
            <span class="stat-icon"><?= Icon::svg('key', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['total_permissions'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">مجوز عملیاتی در دیتابیس</div>
    </div>
</div>

<!-- Roles Table Card -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 class="card-title">فهرست نقش‌های تعریف شده در سامانه</h3>
        <span class="badge badge-secondary"><?= View::e(DateHelper::number(count($roles))) ?> نقش</span>
    </div>

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>عنوان و شناسه نقش</th>
                    <th>نوع نقش</th>
                    <th>پنل / نقش پایه</th>
                    <th>صفحه پیش‌فرض (Home Route)</th>
                    <th>کاربران تخصیص‌یافته</th>
                    <th>دسترسی‌های فعال</th>
                    <th style="text-align:center;width:140px;">عملیات</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $idx => $r): ?>
                    <tr>
                        <td class="text-muted"><?= View::e(DateHelper::number($idx + 1)) ?></td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:36px;height:36px;border-radius:8px;background:var(--surface-secondary);border:2px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--primary);">
                                    <?= Icon::svg((int) $r['is_system'] === 1 ? 'shield-check' : 'shield', 18) ?>
                                </div>
                                <div>
                                    <div style="font-weight:700;font-size:14px;"><?= View::e($r['display_name'] ?: $r['slug']) ?></div>
                                    <span class="badge badge-muted" style="font-size:11px;"><?= View::e($r['slug']) ?></span>
                                    <?php if (!empty($r['description'])): ?>
                                        <div class="text-muted" style="font-size:11px;margin-top:2px;max-width:280px;"><?= View::e($r['description']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ((int) $r['is_system'] === 1): ?>
                                <span class="badge badge-primary" style="font-size:11px;">سیستمی</span>
                            <?php else: ?>
                                <span class="badge badge-success" style="font-size:11px;">سفارشی (دستی)</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-secondary" style="font-size:12px;">
                                <?= View::e($r['base_role'] ?? 'vice_principal') ?>
                            </span>
                        </td>
                        <td>
                            <code style="font-size:12px;background:var(--surface-secondary);padding:2px 6px;border-radius:4px;border:1px solid var(--border-subtle);"><?= View::e($r['home_route'] ?? '/dashboard') ?></code>
                        </td>
                        <td>
                            <span class="badge badge-muted" style="font-size:12px;font-weight:600;">
                                <?= Icon::svg('users', 12) ?>
                                <?= View::e(DateHelper::number($r['users_count'] ?? 0)) ?> کاربر
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span class="badge badge-primary" style="font-size:12px;font-weight:700;">
                                    <?= View::e(DateHelper::number($r['permissions_count'] ?? 0)) ?> دسترسی
                                </span>
                            </div>
                        </td>
                        <td style="text-align:center;">
                            <div style="display:inline-flex;gap:6px;">
                                <a href="<?= View::e(View::url('/admin/roles/' . (int) $r['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm" title="ویرایش و تنظیم دسترسی‌ها">
                                    <?= Icon::svg('edit', 14) ?>
                                    <span>تنظیم پرم‌ها</span>
                                </a>

                                <?php if ((int) $r['is_system'] === 0): ?>
                                    <form method="POST" action="<?= View::e(View::url('/admin/roles/' . (int) $r['id'] . '/delete')) ?>" onsubmit="return confirm('آیا از حذف این نقش سفارشی مطمئن هستید؟');" style="display:inline;">
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="حذف نقش">
                                            <?= Icon::svg('trash-2', 14) ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: New Custom Role -->
<div id="newRoleModal" class="modal-backdrop" style="display:none;">
    <div class="modal" style="max-width:680px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3 class="modal-title">
                <?= Icon::svg('shield-plus', 18) ?>
                <span>تعریف نقش سفارشی جدید (Dynamic Role)</span>
            </h3>
            <button type="button" class="modal-close" onclick="window.closeModal('newRoleModal')">&times;</button>
        </div>
        <form method="POST" action="<?= View::e(View::url('/admin/roles/create')) ?>">
            <?= Csrf::field() ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group" style="flex:1;">
                        <label class="form-label">عنوان فارسی نقش: <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="display_name" placeholder="مثلاً: معاون اجرایی و پرورشی" required>
                        <div class="form-hint">نامی که در داشبوردها و فرم‌ها نمایش داده می‌شود.</div>
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label class="form-label">شناسه انگلیسی نقش (Slug): <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="slug" placeholder="مثلاً: executive_deputy" dir="ltr" pattern="[a-zA-Z0-9_-]{3,50}" required>
                        <div class="form-hint">شناسه یکتا (حروف انگلیسی، عدد و خط تیره).</div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex:1;">
                        <label class="form-label">پنل / نقش پایه ارث‌بری: <span class="text-danger">*</span></label>
                        <select class="form-control" name="base_role" required>
                            <option value="vice_principal">معاون آموزشی / اجرایی (vice_principal)</option>
                            <option value="director">مدیر مدرسه (director)</option>
                            <option value="teacher">دبیر / آموزگار (teacher)</option>
                            <option value="counselor">مشاور تحصیلی (counselor)</option>
                            <option value="super_admin">مدیر ارشد سامانه (super_admin)</option>
                        </select>
                        <div class="form-hint">قالب داشبورد، سایدبار و تنظیمات پایه از این نقش ارث‌بری می‌شود.</div>
                    </div>

                    <div class="form-group" style="flex:1;">
                        <label class="form-label">مسیر صفحه فرود (Home Route):</label>
                        <select class="form-control" name="home_route">
                            <option value="/vice-principal/dashboard">داشبورد معاونت (/vice-principal/dashboard)</option>
                            <option value="/director/dashboard">داشبورد مدیر (/director/dashboard)</option>
                            <option value="/teacher/dashboard">داشبورد دبیران (/teacher/dashboard)</option>
                            <option value="/counselor/dashboard">داشبورد مشاور (/counselor/dashboard)</option>
                            <option value="/admin/dashboard">داشبورد مدیر ارشد (/admin/dashboard)</option>
                            <option value="/dashboard">هدایت خودکار بر اساس پرم‌ها (/dashboard)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">توضیحات و شرح وظایف نقش:</label>
                    <textarea class="form-control" name="description" rows="2" placeholder="توضیح اختیاری در خصوص مسئولیت‌ها و حدود اختیارات این نقش..."></textarea>
                </div>

                <hr style="border:none;border-top:1px solid var(--border);margin:16px 0;">

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <label class="form-label" style="font-weight:700;font-size:14px;margin-bottom:0;">
                        <?= Icon::svg('key', 16) ?>
                        <span>انتخاب پرمیشن‌ها و دسترسی‌های این نقش:</span>
                    </label>
                    <button type="button" class="btn btn-outline btn-sm" onclick="toggleAllPerms(true)">انتخاب همه</button>
                </div>

                <div style="background:var(--surface-secondary);border:1px solid var(--border);border-radius:8px;padding:12px;max-height:260px;overflow-y:auto;">
                    <?php foreach ($permissionsGrouped as $mod => $perms): ?>
                        <div style="margin-bottom:14px;">
                            <div style="font-weight:700;font-size:12px;color:var(--primary);margin-bottom:6px;padding-bottom:4px;border-bottom:1px dashed var(--border-subtle);display:flex;justify-content:space-between;">
                                <span>ماژول: <?= View::e($mod) ?></span>
                                <span style="font-size:11px;color:var(--text-muted);">(<?= count($perms) ?> دسترسی)</span>
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(240px, 1fr));gap:6px;">
                                <?php foreach ($perms as $p): ?>
                                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;background:var(--surface);padding:4px 8px;border-radius:6px;border:1px solid var(--border-subtle);">
                                        <input type="checkbox" name="permissions[]" value="<?= (int) $p['id'] ?>" class="perm-chk">
                                        <span title="<?= View::e($p['description'] ?? $p['slug']) ?>"><?= View::e($p['slug']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('newRoleModal')">انصراف</button>
                <button type="submit" class="btn btn-primary">
                    <?= Icon::svg('check', 16) ?>
                    <span>ایجاد نقش سفارشی و ثبت دسترسی‌ها</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleAllPerms(checked) {
    document.querySelectorAll('.perm-chk').forEach(c => c.checked = checked);
}
</script>
