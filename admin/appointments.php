<?php
/**
 * لوحة إدارة المواعيد - Admin Appointments Dashboard
 */

include '../includes/auth.php';
include '../includes/db.php';

// التحقق من صلاحية الإدارة
if ($_SESSION['user_type'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// إحصائيات عامة
$query = "SELECT 
            SUM(CASE WHEN appointment_status = 'scheduled' THEN 1 ELSE 0 END) as scheduled_count,
            SUM(CASE WHEN appointment_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_count,
            SUM(CASE WHEN appointment_status = 'completed' THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN appointment_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count,
            COUNT(*) as total_count
          FROM appointments";
$stats = $conn->query($query)->fetch_assoc();

// المواعيد القادمة
$query = "SELECT 
            a.id,
            a.appointment_date,
            a.appointment_type,
            a.appointment_status,
            a.confirmation_status,
            c.name as child_name,
            u.full_name as doctor_name,
            p.full_name as parent_name
          FROM appointments a
          JOIN children c ON a.child_id = c.id
          JOIN users u ON a.doctor_id = u.id
          JOIN users p ON a.parent_id = p.id
          WHERE a.appointment_date > NOW()
          ORDER BY a.appointment_date LIMIT 20";
$upcoming_appointments = $conn->query($query)->fetch_all(MYSQLI_ASSOC);

// التعارضات النشطة
$query = "SELECT 
            COUNT(*) as total_conflicts,
            SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) as critical_count,
            SUM(CASE WHEN severity = 'warning' THEN 1 ELSE 0 END) as warning_count
          FROM appointment_conflicts WHERE resolved = FALSE";
$conflicts = $conn->query($query)->fetch_assoc();

// الطلبات المعلقة
$query = "SELECT COUNT(*) as total FROM appointment_requests WHERE request_status = 'pending'";
$pending_requests = $conn->query($query)->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المواعيد</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="admin_shared.css">
    <style>
        .stat-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #6c757d;
            margin-top: 10px;
        }
        .appointment-row {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 12px;
            border-right: 4px solid #667eea;
        }
        .status-scheduled { background: #cfe2ff; color: #084298; }
        .status-confirmed { background: #d1e7dd; color: #0f5132; }
        .status-completed { background: #e7d4f5; color: #3d1a6d; }
        .status-cancelled { background: #f8d7da; color: #842029; }
        .conflict-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
            margin: 5px 5px 5px 0;
        }
        .conflict-critical { background: #f8d7da; color: #842029; }
        .conflict-warning { background: #fff3cd; color: #664d03; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-9 ms-sm-auto px-md-4 main-content">
                <div class="page-header">
                    <h1><i class="bi bi-calendar-check"></i> إدارة المواعيد</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php">الرئيسية</a></li>
                            <li class="breadcrumb-item active">المواعيد</li>
                        </ol>
                    </nav>
                </div>

                <!-- الإحصائيات -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-number text-primary"><?= $stats['total_count'] ?? 0 ?></div>
                            <div class="stat-label"><i class="bi bi-calendar"></i> إجمالي المواعيد</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-number" style="color: #0d6efd;"><?= $stats['scheduled_count'] ?? 0 ?></div>
                            <div class="stat-label"><i class="bi bi-clock"></i> مجدولة</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-number" style="color: #198754;"><?= $stats['confirmed_count'] ?? 0 ?></div>
                            <div class="stat-label"><i class="bi bi-check-circle"></i> مؤكدة</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <div class="stat-number" style="color: #dc3545;"><?= $stats['cancelled_count'] ?? 0 ?></div>
                            <div class="stat-label"><i class="bi bi-x-circle"></i> ملغاة</div>
                        </div>
                    </div>
                </div>

                <!-- تنبيهات مهمة -->
                <div class="alert alert-warning d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <div>
                        <strong>تنبيهات:</strong>
                        <br>
                        <small>
                            عدد التعارضات: 
                            <span class="badge bg-danger"><?= $conflicts['total_conflicts'] ?? 0 ?></span>
                            | طلبات معلقة: 
                            <span class="badge bg-warning"><?= $pending_requests['total'] ?? 0 ?></span>
                        </small>
                    </div>
                </div>

                <!-- التعارضات النشطة -->
                <?php if ($conflicts['total_conflicts'] > 0): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-danger text-white">
                            <i class="bi bi-exclamation-circle"></i> تعارضات نشطة (<?= $conflicts['total_conflicts'] ?>)
                        </div>
                        <div class="card-body">
                            <?php if ($conflicts['critical_count'] > 0): ?>
                                <span class="conflict-badge conflict-critical">
                                    <i class="bi bi-exclamation-circle"></i> 
                                    حرجة: <?= $conflicts['critical_count'] ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($conflicts['warning_count'] > 0): ?>
                                <span class="conflict-badge conflict-warning">
                                    <i class="bi bi-exclamation-triangle"></i> 
                                    تحذير: <?= $conflicts['warning_count'] ?>
                                </span>
                            <?php endif; ?>
                            <button class="btn btn-sm btn-outline-danger float-end">
                                عرض التعارضات
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- المواعيد القادمة -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-day"></i> المواعيد القادمة
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($upcoming_appointments)): ?>
                            <div class="alert alert-info m-3">
                                لا توجد مواعيد قادمة
                            </div>
                        <?php else: ?>
                            <?php foreach ($upcoming_appointments as $apt): ?>
                                <div class="appointment-row">
                                    <div class="row align-items-center">
                                        <div class="col-md-3">
                                            <strong><?= htmlspecialchars($apt['child_name']) ?></strong>
                                            <br>
                                            <small class="text-muted">الطفل</small>
                                        </div>
                                        <div class="col-md-2">
                                            <i class="bi bi-person"></i> 
                                            <?= htmlspecialchars($apt['doctor_name']) ?>
                                            <br>
                                            <small class="text-muted">الطبيب</small>
                                        </div>
                                        <div class="col-md-2">
                                            <i class="bi bi-calendar"></i> 
                                            <?= date('d/m/Y H:i', strtotime($apt['appointment_date'])) ?>
                                            <br>
                                            <small class="text-muted">الموعد</small>
                                        </div>
                                        <div class="col-md-2">
                                            <span class="badge bg-light text-dark">
                                                <?= $apt['appointment_type'] ?>
                                            </span>
                                        </div>
                                        <div class="col-md-3 text-end">
                                            <span class="badge bg-info">
                                                <?= $apt['confirmation_status'] ?>
                                            </span>
                                            <button class="btn btn-sm btn-outline-primary mt-1">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- إجراءات أخرى -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <button class="btn btn-primary btn-lg mb-2">
                                    <i class="bi bi-calendar-plus"></i> إضافة موعد يدوي
                                </button>
                                <p class="text-muted small">إضافة موعد جديد من قبل الإدارة</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body text-center">
                                <button class="btn btn-warning btn-lg mb-2">
                                    <i class="bi bi-arrow-repeat"></i> حل التعارضات
                                </button>
                                <p class="text-muted small">إدارة التعارضات المكتشفة</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
