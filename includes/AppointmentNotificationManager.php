<?php
/**
 * نظام إدارة تأكيدات و تذكيرات المواعيد
 */
class AppointmentNotificationManager {
    private $conn;
    
    public function __construct($connection) {
        $this->conn = $connection;
    }
    
    /**
     * إرسال تأكيد الموعد لولي الأمر
     */
    public function sendConfirmation($appointment_id) {
        $sql = "SELECT a.*, c.name as child_name, u.full_name as doctor_name, 
                u.email, u.phone, p.full_name as parent_name, p.email as parent_email, p.id as user_id
                FROM appointments a
                JOIN children c ON a.child_id = c.id
                JOIN users u ON a.doctor_id = u.id
                JOIN users p ON c.user_id = p.id
                WHERE a.id = ?";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $appt = $result->fetch_assoc();
        $stmt->close();
        
        if (!$appt) return false;
        
        // إعداد الرسالة
        $subject = "تأكيد موعد طبي";
        $message = $this->generateConfirmationMessage($appt);
        
        // حفظ الإشعار في قاعدة البيانات
        $notification_sql = "INSERT INTO appointment_notifications 
                             (appointment_id, user_id, notification_type, message_content, delivery_channel) 
                             VALUES (?, ?, 'confirmation', ?, 'in_app')";
        $notif_stmt = $this->conn->prepare($notification_sql);
        $notif_stmt->bind_param('iis', $appointment_id, $appt['user_id'], $message);
        $notif_stmt->execute();
        $notif_stmt->close();
        
        // محاولة الإرسال عبر البريد (optional)
        if (!empty($appt['parent_email'])) {
            $this->sendEmail($appt['parent_email'], $subject, $message);
        }
        
        // تحديث حقل التأكيد المرسل
        $update_sql = "UPDATE appointments SET confirmation_date = NOW() WHERE id = ? AND confirmation_status = 'pending'";
        $update_stmt = $this->conn->prepare($update_sql);
        $update_stmt->bind_param('i', $appointment_id);
        $success = $update_stmt->execute();
        $update_stmt->close();
        
        return $success;
    }
    
    /**
     * إرسال تذكير الموعد
     */
    public function sendReminder($appointment_id, $hours_before = 24) {
        $sql = "SELECT a.*, c.name as child_name, u.full_name as doctor_name, 
                p.full_name as parent_name, p.email as parent_email, p.id as user_id
                FROM appointments a
                JOIN children c ON a.child_id = c.id
                JOIN users u ON a.doctor_id = u.id
                JOIN users p ON c.user_id = p.id
                WHERE a.id = ? AND a.appointment_status != 'cancelled'";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $appointment_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $appt = $result->fetch_assoc();
        $stmt->close();
        
        if (!$appt) return false;
        
        $subject = "تذكير: موعد طبي قريب";
        $message = $this->generateReminderMessage($appt, $hours_before);
        
        // حفظ الإشعار في قاعدة البيانات
        $notification_sql = "INSERT INTO appointment_notifications 
                             (appointment_id, user_id, notification_type, message_content, delivery_channel) 
                             VALUES (?, ?, 'reminder', ?, 'in_app')";
        $notif_stmt = $this->conn->prepare($notification_sql);
        $notif_stmt->bind_param('iis', $appointment_id, $appt['user_id'], $message);
        $notif_stmt->execute();
        $notif_stmt->close();
        
        // إرسال البريد
        if (!empty($appt['parent_email'])) {
            $this->sendEmail($appt['parent_email'], $subject, $message);
        }
        
        // تحديث حقل التذكير المرسل
        // يمكن تتبع الاخطارات من خلال appointment_reminders الجدول
    }
    
    /**
     * إنشاء رسالة التأكيد
     */
    private function generateConfirmationMessage($appt) {
        $date = date('d/m/Y', strtotime($appt['appointment_date']));
        $time = date('H:i', strtotime($appt['appointment_date']));
        
        return <<<HTML
<div style="direction: rtl; font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; border-radius: 10px;">
    <h2 style="color: #dc3545;">تأكيد الموعد الطبي</h2>
    <p>السلام عليكم ورحمة الله وبركاته</p>
    
    <div style="background: white; padding: 15px; border-right: 4px solid #dc3545; margin: 15px 0;">
        <p><strong>تم تأكيد موعدك الطبي:</strong></p>
        <table style="width: 100%; font-size: 14px; line-height: 1.8;">
            <tr>
                <td style="width: 40%;"><strong>الطفل:</strong></td>
                <td>{$appt['child_name']}</td>
            </tr>
            <tr>
                <td><strong>الطبيب:</strong></td>
                <td>{$appt['doctor_name']}</td>
            </tr>
            <tr>
                <td><strong>التاريخ:</strong></td>
                <td>{$date}</td>
            </tr>
            <tr>
                <td><strong>الوقت:</strong></td>
                <td>{$time}</td>
            </tr>
        </table>
    </div>
    
    <p style="color: #666; font-size: 13px;">
        يرجى الحضور قبل 5 دقائق من الموعد المحدد.
    </p>
</div>
HTML;
    }
    
    /**
     * إنشاء رسالة التذكير
     */
    private function generateReminderMessage($appt, $hours_before) {
        $date = date('d/m/Y', strtotime($appt['appointment_date']));
        $time = date('H:i', strtotime($appt['appointment_date']));
        
        return <<<HTML
<div style="direction: rtl; font-family: Arial, sans-serif; background: #fff3cd; padding: 20px; border-radius: 10px;">
    <h2 style="color: #856404;">تذكير: موعد طبي قريب</h2>
    <p>السلام عليكم ورحمة الله وبركاته</p>
    
    <div style="background: white; padding: 15px; border-right: 4px solid #ffc107; margin: 15px 0;">
        <p><strong>لديك موعد طبي غداً:</strong></p>
        <table style="width: 100%; font-size: 14px; line-height: 1.8;">
            <tr>
                <td style="width: 40%;"><strong>الطفل:</strong></td>
                <td>{$appt['child_name']}</td>
            </tr>
            <tr>
                <td><strong>الطبيب:</strong></td>
                <td>{$appt['doctor_name']}</td>
            </tr>
            <tr>
                <td><strong>التاريخ:</strong></td>
                <td>{$date}</td>
            </tr>
            <tr>
                <td><strong>الوقت:</strong></td>
                <td>{$time}</td>
            </tr>
        </table>
    </div>
    
    <p style="color: #856404;">
        تأكد من حضورك بوقتك.
    </p>
</div>
HTML;
    }
    
    /**
     * إرسال بريد إلكتروني
     */
    private function sendEmail($email, $subject, $message) {
        // يمكنك استخدام PHPMailer أو mail function
        // هنا مثال بسيط باستخدام mail function
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
        $headers .= "From: noreply@baby-health.com" . "\r\n";
        
        // في بيئة التطوير، قد لا يعمل، لكن في الإنتاج سيعمل
        return mail($email, $subject, $message, $headers);
    }
    
    /**
     * الحصول على جميع إشعارات المستخدم
     */
    public function getUserNotifications($user_id, $unread_only = true) {
        $sql = "SELECT an.*, a.appointment_date, a.appointment_time, c.name as child_name, u.full_name
                FROM appointment_notifications an
                JOIN appointments a ON an.appointment_id = a.id
                JOIN children c ON a.child_id = c.id
                JOIN users u ON a.doctor_id = u.id
                WHERE an.user_id = ?";
        
        if ($unread_only) {
            $sql .= " AND an.read_at IS NULL";
        }
        
        $sql .= " ORDER BY an.sent_at DESC LIMIT 50";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt->close();
        
        return $notifications;
    }
    
    /**
     * وضع علامة على الإشعار كمقروء
     */
    public function markAsRead($notification_id) {
        $sql = "UPDATE appointment_notifications SET read_at = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $notification_id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }
    
    /**
     * حساب عدد الإشعارات غير المقروءة
     */
    public function getUnreadCount($user_id) {
        $sql = "SELECT COUNT(*) as count FROM appointment_notifications 
                WHERE user_id = ? AND read_at IS NULL";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'] ?? 0;
        $stmt->close();
        return $count;
    }
}
?>
