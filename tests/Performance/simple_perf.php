<?php
$start = microtime(true);
// هنا نطلب الصفحة الرئيسية للموقع
file_get_contents('http://localhost/baby_health/baby_health_tracker'); 
$end = microtime(true);
echo "Response Time: " . ($end - $start) . " seconds";