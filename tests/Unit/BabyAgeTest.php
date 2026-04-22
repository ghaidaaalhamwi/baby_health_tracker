<?php
use PHPUnit\Framework\TestCase;
require_once __DIR__ . '/../../includes/ChildHelper.php'; // استدعاء ملف الدالة الجديدة

class BabyAgeTest extends TestCase {
    public function testCalculateAgeInMonths() {
        // حالة عادية: فرق سنة واحدة بالضبط
        $this->assertEquals(12, ChildHelper::calculateChildAgeInMonths(date('Y-m-d', strtotime('-1 year'))));

        // حالة عادية: فرق شهر واحد بالضبط
        $this->assertEquals(1, ChildHelper::calculateChildAgeInMonths(date('Y-m-d', strtotime('-1 month'))));

        // حالة خطأ (تاريخ مستقبلي)
        $this->expectException(Exception::class);
        ChildHelper::calculateChildAgeInMonths(date('Y-m-d', strtotime('+1 day')));
    }
}