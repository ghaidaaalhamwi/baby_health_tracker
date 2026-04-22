<?php
// تأكد من أن هذه المتغيرات (مثل $user_type, $main_dark, $vaccine_alerts) تم تعريفها في الصفحة الرئيسية قبل استدعاء هذا الملف.

// تحديد مسار الملف الحالي واسم الفلتر لتحديد الرابط النشط
$base_path = isset($base_path) ? $base_path : '';
if ($base_path === '' || $base_path === './' || $base_path === '/') {
    $scriptDir = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']));
    $segments = explode('/', trim($scriptDir, '/'));
    $rootIndex = array_search('baby_health', $segments);
    if ($rootIndex !== false) {
        $base_path = '/' . implode('/', array_slice($segments, 0, $rootIndex + 1)) . '/';
    } else {
        $base_path = '/';
    }
}
$current_page = basename($_SERVER['PHP_SELF']);
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$unread_messages = isset($unread_messages) ? $unread_messages : 0;
$user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : 'parent';
// تعريف الفئات النشطة بناءً على الصفحة الحالية ونوع المستخدم
$active_class_profile = ($current_page == 'profile.php') ? 'active' : '';
$active_class_children = ($current_page == 'children.php' || $current_page == 'child_details.php' || $current_page == 'edit_child.php' || $current_page == 'child_vaccination.php') ? 'active' : '';
$active_class_archived = ($current_page == 'archived_children.php') ? 'active' : '';
$active_class_daily_activity = ($current_page == 'add_daily_activity.php') ? 'active' : '';
$active_class_vaccine_schedule = ($current_page == 'vaccine_schedule.php') ? 'active' : '';
$active_class_overdue_vaccines = ($current_page == 'overdue_vaccines.php') ? 'active' : '';
$active_class_doctors = ($current_page == 'providers.php' && $filter_type == 'doctor') ? 'active' : '';
$active_class_nurses = ($current_page == 'providers.php' && $filter_type == 'nurse') ? 'active' : '';

// بما أن بعض الصفحات يتم تفعيلها من داخل صفحات أخرى (مثل children.php من child_details.php)
// يجب تعديل الـ active class في الصفحات التي لا تحتوي على الشريط الجانبي بالكامل
// (سنفترض أن children.php هو الأساس لصفحات تفاصيل الأطفال).
?>

<!-- Toast Container للإشعارات -->
<?php if ($user_type === 'parent'): ?>
<div id="appointmentToastsContainer" style="position: fixed; top: 20px; left: 20px; z-index: 9999; max-width: 400px;"></div>
<?php endif; ?>

<div class="sidebar">
    <a href="<?php 
        // تحديد الرابط الصحيح للـ logo
        if (strpos($dashboard_link, 'http') === 0) {
            echo $dashboard_link; // رابط كامل
        } else {
            echo $base_path . $dashboard_link; // إضافة base_path
        }
    ?>" class="logo">
        <i class="<?= $title_icon ?>"></i>
        <span>لوحة التحكم (<?= $user_type === 'parent' ? 'أهل' : ($user_type === 'doctor' ? 'طبيب' : 'ممرض') ?>)</span>
    </a>
    
    <ul class="nav flex-column">
        <li class="nav-item"><a href="<?= $base_path ?>profile.php" class="nav-link <?= $active_class_profile ?>"><i class="fas fa-user"></i><span>الملف الشخصي</span></a></li>
        <li class="nav-item"><a href="<?= $base_path ?>children.php" class="nav-link <?= $active_class_children ?>"><i class="fas fa-child"></i><span>إدارة الأطفال</span></a></li>
        
        <?php if ($user_type === 'parent'): ?>
            <li class="nav-item"><a href="<?= $base_path ?>archived_children.php" class="nav-link <?= $active_class_archived ?>"><i class="bi bi-archive-fill"></i><span>الأطفال المؤرشفون</span></a></li>
            <li class="nav-item"><a href="<?= $base_path ?>add_daily_activity.php" class="nav-link <?= $active_class_daily_activity ?>"><i class="bi bi-journal-plus"></i><span>تسجيل الأنشطة</span></a></li>
            <li class="nav-item"><a href="<?= $base_path ?>my_appointments.php" class="nav-link <?= ($current_page == 'my_appointments.php' || $current_page == 'appointment_details.php' ? 'active' : '') ?>"><i class="bi bi-calendar-check"></i><span>المواعيد الطبية</span></a></li>
            <li class="nav-item"><a href="<?= $base_path ?>messages.php" class="nav-link <?= ($current_page == 'messages.php' ? 'active' : '') ?>"><i class="fas fa-comments"></i><span>الرسائل</span>
                <?php if (!empty($unread_messages) && $unread_messages > 0): ?>
                    <span class="badge bg-danger" style="margin-inline-start:8px; font-size:0.8em;"><?= $unread_messages ?></span>
                <?php endif; ?>
            </a></li>
            <li class="nav-item"><a href="<?= $base_path ?>appointment_notifications.php" class="nav-link <?= ($current_page == 'appointment_notifications.php' ? 'active' : '') ?>"><i class="bi bi-bell-fill"></i><span>الاشعارات</span></a></li>
        <?php endif; ?>
        
        <?php if (in_array($user_type, ['nurse','admin'])): ?>
            <li class="nav-item"><a href="<?= $base_path ?>vaccine_schedule.php" class="nav-link <?= $active_class_vaccine_schedule ?>"><i class="bi bi-shield-plus"></i><span>إدارة اللقاحات المعيارية</span></a></li>
            <li class="nav-item"><a href="<?= $base_path ?>overdue_vaccines.php" class="nav-link <?= $active_class_overdue_vaccines ?>"><i class="bi bi-calendar-x"></i><span>الأطفال المتأخرون</span></a></li>
        <?php endif; ?>
        
        <li class="nav-item"><a href="<?= $base_path ?>providers.php?filter_type=doctor" class="nav-link <?= $active_class_doctors ?>"><i class="fas fa-stethoscope"></i><span>الأطباء</span></a></li>
        <li class="nav-item"><a href="<?= $base_path ?>providers.php?filter_type=nurse" class="nav-link <?= $active_class_nurses ?>"><i class="fas fa-user-nurse"></i><span>الممرضون</span></a></li>
        
        <?php if ($user_type === 'doctor'): ?>
            <li class="nav-item"><a href="<?= $base_path ?>my_appointments.php" class="nav-link <?= ($current_page == 'my_appointments.php' ? 'active' : '') ?>"><i class="bi bi-calendar-check"></i><span>الحجوزات</span></a></li>
            <li class="nav-item"><a href="<?= $base_path ?>appointment_analytics.php" class="nav-link <?= ($current_page == 'appointment_analytics.php' ? 'active' : '') ?>"><i class="bi bi-graph-up"></i><span>التحليلات</span></a></li>
        <?php endif; ?>
    
    </ul>
    
    <hr class="my-4" style="border-color: rgba(255,255,255,0.2);">
    
    <?php if ($user_type === 'parent'): ?>
    <?php if (!empty($vaccine_alerts['missed'])): ?>
        <a href="<?= $base_path ?>children.php" style="text-decoration: none;">
            <div class="alert alert-missed p-2 mb-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> **<?= count($vaccine_alerts['missed']) ?>** تطعيمات فائتة!
            </div>
        </a>
    <?php endif; ?>
    <?php if (!empty($vaccine_alerts['upcoming'])): ?>
        <a href="<?= $base_path ?>children.php" style="text-decoration: none;">
            <div class="alert alert-upcoming p-2 mb-2" role="alert">
                <i class="bi bi-clock-fill me-2"></i> **<?= count($vaccine_alerts['upcoming']) ?>** تطعيمات قادمة!
            </div>
        </a>
    <?php endif; ?>
    <?php endif; ?>

    <form method="post" action="<?= $base_path ?>logout.php">
        <button type="submit" class="logout-btn mt-4">
            <i class="fas fa-sign-out-alt"></i>
            <span>تسجيل الخروج</span>
        </button>
    </form>
</div>

<!-- JavaScript لنظام الإشعارات العائمة -->
<?php if ($user_type === 'parent' && !empty($_SESSION['user_id'])): ?>
<script src="<?php
    $script_path = (strpos($base_path, '..') !== false || strpos($base_path, '/') !== false) 
        ? $base_path . 'parent/notifications-toast.js' 
        : 'parent/notifications-toast.js';
    echo $script_path;
?>"></script>
<?php endif; ?>