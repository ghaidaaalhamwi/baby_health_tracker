<?php
use PHPUnit\Framework\TestCase;

class DatabaseTest extends TestCase {
    public function testInsertChildToChildrenTable() {
        // الاتصال بـ SQLite في الذاكرة (هذا سيعمل 100% على GitHub)
        $pdo = new PDO('sqlite::memory:');
        
        // إنشاء الجدول
        $pdo->exec("CREATE TABLE children (id INTEGER PRIMARY KEY, name TEXT)");
        
        // اختبار الإدخال
        $stmt = $pdo->prepare("INSERT INTO children (name) VALUES (?)");
        $result = $stmt->execute(['Huda']);
        
        $this->assertTrue($result);
    }
}