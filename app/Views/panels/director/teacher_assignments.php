<?php

use App\Core\Csrf;
use App\Core\DateHelper;
use App\Core\Icon;
use App\Core\Translator;
use App\Core\Ui;
use App\Core\View;

$assignments = $assignments ?? [];
$teachers = $teachers ?? [];
$classes = $classes ?? [];
$subjects = $subjects ?? [];
$years = $years ?? [];
$stats = $stats ?? [];
$selectedTeacher = $selectedTeacher ?? 0;
$selectedClass = $selectedClass ?? 0;
$selectedSubject = $selectedSubject ?? 0;
?>

<?= Ui::breadcrumbs([
    ['label' => Translator::get('panel.director'), 'url' => '/director/dashboard'],
    ['label' => Translator::get('director.teacher_assignments')],
]) ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= View::e(Translator::get('director.teacher_assignments')) ?></h1>
        <p class="text-muted" style="margin-top:4px;font-size:13px;">
            تعیین دبیر مربوط به هر درس در هر کلاس آموزشی جهت تفکیک خودکار دفاتر حضور و غیاب کلاسی و دسترسی‌های آموزشی
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn-primary" onclick="window.openModal('newAssignmentModal')">
            <?= Icon::svg('plus', 16) ?>
            <span>تخصیص درس جدید</span>
        </button>
    </div>
</div>

<!-- KPI Stats Grid -->
<div class="stat-grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">کل تخصیص‌های فعال</span>
            <span class="stat-icon"><?= Icon::svg('book-open', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['total_assignments'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">درس-کلاس ثبت شده</div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">معلمان دارای برنامه</span>
            <span class="stat-icon"><?= Icon::svg('users', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['distinct_teachers'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">دبیر در حال تدریس</div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">کلاس‌های تحت پوشش</span>
            <span class="stat-icon"><?= Icon::svg('layout-grid', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['distinct_classes'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">کلاس آموزشی فعال</div>
    </div>
    <div class="stat-card">
        <div class="stat-header">
            <span class="stat-label">عناوین درسی تخصیص‌یافته</span>
            <span class="stat-icon"><?= Icon::svg('award', 18) ?></span>
        </div>
        <div class="stat-value"><?= View::e(DateHelper::number($stats['distinct_subjects'] ?? 0)) ?></div>
        <div class="stat-sub text-muted">ماده درسی مستقل</div>
    </div>
</div>

<!-- Filter Panel -->
<div class="card" style="margin-bottom:20px;padding:16px 20px;">
    <form method="GET" action="<?= View::e(View::url('/director/teacher-assignments')) ?>" class="form-row" style="align-items:flex-end;margin-bottom:0;">
        <div class="form-group" style="margin-bottom:0;flex:1;min-width:180px;">
            <label class="form-label">فیلتر بر اساس دبیر:</label>
            <select class="form-control" name="teacher_id">
                <option value="0">همه دبیران</option>
                <?php foreach ($teachers as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= $selectedTeacher === (int) $t['id'] ? 'selected' : '' ?>>
                        <?= View::e($t['full_name'] . ' (' . $t['username'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0;flex:1;min-width:180px;">
            <label class="form-label">فیلتر بر اساس کلاس:</label>
            <select class="form-control" name="class_id">
                <option value="0">همه کلاس‌ها</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $selectedClass === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= View::e($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group" style="margin-bottom:0;flex:1;min-width:180px;">
            <label class="form-label">فیلتر بر اساس درس:</label>
            <select class="form-control" name="subject_id">
                <option value="0">همه دروس</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= (int) $s['id'] ?>" <?= $selectedSubject === (int) $s['id'] ? 'selected' : '' ?>>
                        <?= View::e($s['name'] . ' [' . $s['code'] . ']') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-secondary">
                <?= Icon::svg('filter', 14) ?>
                <span>اعمال فیلتر</span>
            </button>
            <?php if ($selectedTeacher > 0 || $selectedClass > 0 || $selectedSubject > 0): ?>
                <a href="<?= View::e(View::url('/director/teacher-assignments')) ?>" class="btn btn-outline">
                    <?= Icon::svg('rotate-ccw', 14) ?>
                    <span>حذف فیلتر</span>
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Table Card -->
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3 class="card-title">فهرست تخصیص معلمان به دروس و کلاس‌ها</h3>
        <span class="badge badge-primary"><?= View::e(DateHelper::number(count($assignments))) ?> مورد یافت شد</span>
    </div>

    <?php if (empty($assignments)): ?>
        <?= Ui::emptyState('هنوز هیچ تخصیص درسی ثبت نشده است', 'با کلیک بر روی دکمه "تخصیص درس جدید"، معلم مربوطه را برای درس و کلاس مورد نظر مشخص نمایید.') ?>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width:40px;">#</th>
                        <th>نام دبیر</th>
                        <th>کلاس درس</th>
                        <th>عنوان و کد درس</th>
                        <th>سال تحصیلی</th>
                        <th>وضعیت حضور و غیاب</th>
                        <th style="text-align:center;width:100px;">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $idx => $a): ?>
                        <tr>
                            <td class="text-muted"><?= View::e(DateHelper::number($idx + 1)) ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="width:34px;height:34px;border-radius:8px;background:var(--primary-subtle);color:var(--primary);display:flex;align-items:center;justify-content:center;font-weight:700;">
                                        <?= mb_substr($a['teacher_name'], 0, 1, 'UTF-8') ?>
                                    </div>
                                    <div>
                                        <strong><?= View::e($a['teacher_name']) ?></strong>
                                        <div class="text-muted" style="font-size:12px;">نام کاربری: <?= View::e($a['teacher_username']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-secondary" style="font-size:13px;font-weight:600;">
                                    <?= Icon::svg('users', 13) ?>
                                    <?= View::e($a['class_name']) ?>
                                </span>
                            </td>
                            <td>
                                <div style="font-weight:600;"><?= View::e($a['subject_name']) ?></div>
                                <span class="badge badge-muted" style="font-size:11px;"><?= View::e($a['subject_code']) ?></span>
                            </td>
                            <td>
                                <span class="text-muted" style="font-size:13px;">
                                    <?= View::e($a['year_title'] ?? 'سال جاری') ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-success" style="font-size:12px;">
                                    <?= Icon::svg('check-circle', 13) ?>
                                    فعال در پنل معلم
                                </span>
                            </td>
                            <td style="text-align:center;">
                                <form method="POST" action="<?= View::e(View::url('/director/teacher-assignments/' . (int) $a['id'] . '/delete')) ?>" onsubmit="return confirm('آیا از حذف این تخصیص مطمئن هستید؟ با حذف این مورد، دسترسی حضور و غیاب این درس برای این معلم قطع خواهد شد.');" style="display:inline;">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm btn-icon" title="حذف تخصیص">
                                        <?= Icon::svg('trash-2', 14) ?>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: New Assignment -->
<div id="newAssignmentModal" class="modal-backdrop" style="display:none;">
    <div class="modal" style="max-width:550px;">
        <div class="modal-header">
            <h3 class="modal-title">
                <?= Icon::svg('plus-circle', 18) ?>
                <span>تخصیص درس و کلاس به دبیر</span>
            </h3>
            <button type="button" class="modal-close" onclick="window.closeModal('newAssignmentModal')">&times;</button>
        </div>
        <form method="POST" action="<?= View::e(View::url('/director/teacher-assignments/create')) ?>">
            <?= Csrf::field() ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">انتخاب دبیر: <span class="text-danger">*</span></label>
                    <select class="form-control" name="teacher_id" required>
                        <option value="">-- انتخاب دبیر مورد نظر --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= (int) $t['id'] ?>">
                                <?= View::e($t['full_name'] . ' (' . $t['username'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-hint">دبیری که تدریس این درس را در کلاس مشخص به عهده دارد انتخاب کنید.</div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex:1;">
                        <label class="form-label">انتخاب کلاس: <span class="text-danger">*</span></label>
                        <select class="form-control" name="class_id" required>
                            <option value="">-- انتخاب کلاس --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= View::e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="flex:1;">
                        <label class="form-label">انتخاب درس: <span class="text-danger">*</span></label>
                        <select class="form-control" name="subject_id" required>
                            <option value="">-- انتخاب درس --</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?= (int) $s['id'] ?>">
                                    <?= View::e($s['name'] . ' [' . $s['code'] . ']') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">سال تحصیلی:</label>
                    <select class="form-control" name="academic_year_id">
                        <?php foreach ($years as $y): ?>
                            <option value="<?= (int) $y['id'] ?>" <?= !empty($y['is_active']) ? 'selected' : '' ?>>
                                <?= View::e($y['name']) ?> <?= !empty($y['is_active']) ? '(سال جاری)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="alert alert-info" style="margin-top:14px;font-size:12px;line-height:1.7;">
                    <?= Icon::svg('info', 16) ?>
                    <div>
                        <strong>توجه:</strong> بلافاصله پس از ثبت، این درس در منوی حضور و غیاب، آزمون‌ها و تکالیف دبیر مربوطه فعال شده و دانش‌آموزان این کلاس در لیست حضور و غیاب این درس قرار می‌گیرند.
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="window.closeModal('newAssignmentModal')">انصراف</button>
                <button type="submit" class="btn btn-primary">
                    <?= Icon::svg('check', 16) ?>
                    <span>ثبت تخصیص و فعال‌سازی حضور و غیاب</span>
                </button>
            </div>
        </form>
    </div>
</div>
