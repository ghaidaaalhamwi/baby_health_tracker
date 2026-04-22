<?php
// دالة لحساب عمر الطفل بالأشهر
class ChildHelper {
    /**
     * احسب عمر الطفل بالأشهر من تاريخ الميلاد (yyyy-mm-dd)
     * سترمي Exception إذا كان التاريخ مستقبلي
     */
    public static function calculateChildAgeInMonths($birth_date) {
        $birth_date_obj = new DateTime($birth_date);
        $now = new DateTime();
        if ($birth_date_obj > $now) {
            throw new Exception("Birth date is in the future");
        }
        $interval = $birth_date_obj->diff($now);
        return $interval->y * 12 + $interval->m;
    }
}
