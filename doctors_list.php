<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'includes/db_config.php';
$db = new DatabaseHelper();
$conn = $db->getConnection();

// جلب جميع الأطباء مع بياناتهم
$query_doctors = "SELECT id, full_name, email, phone, created_at FROM users WHERE user_type = 'doctor' ORDER BY full_name ASC";
$result_doctors = $conn->query($query_doctors);

// جلب إحصائيات لكل طبيب
$doctors_stats = [];
while ($doctor = $result_doctors->fetch_assoc()) {
    $doctor_id = $doctor['id'];

    // عدد المرضى
    $query_patients = "SELECT COUNT(DISTINCT child_id) as patient_count FROM medical_visits WHERE doctor_id = ?";
    $stmt_patients = $conn->prepare($query_patients);
    $stmt_patients->bind_param("i", $doctor_id);
    $stmt_patients->execute();
    $patient_count = $stmt_patients->get_result()->fetch_assoc()['patient_count'];

    // عدد الزيارات الطبية
    $query_visits = "SELECT COUNT(*) as visit_count FROM medical_visits WHERE doctor_id = ?";
    $stmt_visits = $conn->prepare($query_visits);
    $stmt_visits->bind_param("i", $doctor_id);
    $stmt_visits->execute();
    $visit_count = $stmt_visits->get_result()->fetch_assoc()['visit_count'];

    // عدد الوصفات
    $query_prescriptions = "SELECT COUNT(*) as prescription_count FROM prescriptions WHERE doctor_id = ?";
    $stmt_prescriptions = $conn->prepare($query_prescriptions);
    $stmt_prescriptions->bind_param("i", $doctor_id);
    $stmt_prescriptions->execute();
    $prescription_count = $stmt_prescriptions->get_result()->fetch_assoc()['prescription_count'];

    // عدد المواعيد
    $query_appointments = "SELECT COUNT(*) as appointment_count FROM appointments WHERE doctor_id = ?";
    $stmt_appointments = $conn->prepare($query_appointments);
    $stmt_appointments->bind_param("i", $doctor_id);
    $stmt_appointments->execute();
    $appointment_count = $stmt_appointments->get_result()->fetch_assoc()['appointment_count'];

    $doctors_stats[] = array_merge($doctor, [
        'patient_count' => $patient_count,
        'visit_count' => $visit_count,
        'prescription_count' => $prescription_count,
        'appointment_count' => $appointment_count
    ]);
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قائمة الأطباء وصلاحياتهم - نظام متابعة الطفل</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; font-family: 'Cairo', sans-serif; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 0; margin-bottom: 30px; }
        .doctor-card { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 20px; overflow: hidden; }
        .doctor-header { background: #007bff; color: white; padding: 20px; }
        .doctor-body { padding: 25px; }
        .stat-box { background: #f8f9fa; border-radius: 10px; padding: 15px; margin: 10px 0; text-align: center; }
        .stat-number { font-size: 2rem; font-weight: bold; color: #007bff; }
        .stat-label { color: #6c757d; font-size: 0.9rem; }
        .permissions-list { list-style: none; padding: 0; }
        .permissions-list li { padding: 8px 0; border-bottom: 1px solid #eee; }
        .permissions-list li:before { content: "✓"; color: #28a745; margin-left: 10px; }
    </style>
</head>
<body>

<div class="header">
    <div class="container">
        <div class="row">
            <div class="col-12 text-center">
                <h1><i class="fas fa-user-md me-3"></i>قائمة الأطباء في النظام</h1>
                <p class="lead">عرض شامل لجميع الأطباء المسجلين وإحصائياتهم وصلاحياتهم</p>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row">
        <div class="col-12 mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <h2>الأطباء المسجلون (<?php echo count($doctors_stats); ?>)</h2>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print me-2"></i>طباعة التقرير
                </button>
            </div>
        </div>
    </div>

    <?php foreach ($doctors_stats as $doctor): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="doctor-card">
                <div class="doctor-header">
                    <div class="row">
                        <div class="col-md-8">
                            <h3><i class="fas fa-user-md me-2"></i><?php echo htmlspecialchars($doctor['full_name']); ?></h3>
                            <p class="mb-0"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($doctor['email']); ?></p>
                            <p class="mb-0"><i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($doctor['phone']); ?></p>
                        </div>
                        <div class="col-md-4 text-end">
                            <small>تاريخ التسجيل: <?php echo date('Y-m-d', strtotime($doctor['created_at'])); ?></small>
                        </div>
                    </div>
                </div>

                <div class="doctor-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $doctor['patient_count']; ?></div>
                                <div class="stat-label">المرضى</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $doctor['visit_count']; ?></div>
                                <div class="stat-label">الزيارات الطبية</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $doctor['prescription_count']; ?></div>
                                <div class="stat-label">الوصفات الطبية</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-box">
                                <div class="stat-number"><?php echo $doctor['appointment_count']; ?></div>
                                <div class="stat-label">المواعيد</div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-12">
                            <h5>الصلاحيات والمهام المسموحة:</h5>
                            <ul class="permissions-list">
                                <li>عرض وإدارة ملفات الأطفال والمرضى</li>
                                <li>إضافة وتعديل الزيارات الطبية والتشخيصات</li>
                                <li>إدارة اللقاحات والتطعيمات للأطفال</li>
                                <li>كتابة وتجديد الوصفات الطبية</li>
                                <li>إدارة المواعيد والحجوزات الطبية</li>
                                <li>تلقي وإرسال الرسائل والإشعارات</li>
                                <li>عرض التقارير الطبية والإحصائيات</li>
                                <li>إدارة الملف الشخصي والبيانات</li>
                                <li>التواصل مع الممرضين والزملاء</li>
                                <li>متابعة حالة التطعيمات واللقاحات</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <div class="row mt-5">
        <div class="col-12">
            <div class="alert alert-info">
                <h5><i class="fas fa-info-circle me-2"></i>ملاحظات مهمة:</h5>
                <ul class="mb-0">
                    <li>جميع الأطباء لديهم نفس الصلاحيات الأساسية في النظام</li>
                    <li>الصلاحيات محدودة بمرضاهم المسجلين في النظام</li>
                    <li>يتم تسجيل جميع العمليات في سجلات النظام للأمان</li>
                    <li>الوصول للبيانات يخضع لسياسات الخصوصية والأمان</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>