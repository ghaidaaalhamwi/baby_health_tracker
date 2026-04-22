# Baby Health Project

## نظرة عامة
نظام متكامل لإدارة صحة الأطفال، تم بناء المشروع مع التركيز على تطبيق معايير الـ Software Testing والـ CI/CD لضمان جودة الكود واستقراره.

## الاختبارات والأتمتة (Testing & Automation)
- **CI/CD Pipeline**: نظام أتمتة كامل باستخدام GitHub Actions، يتضمن فحوصات أمنية (GitLeaks) للتأكد من عدم تسريب مفاتيح حساسة.
- **Unit & Integration Tests**: اختبارات باستخدام PHPUnit مع إعداد SQLite في الذاكرة (In-Memory) لضمان سرعة وموثوقية الاختبارات في بيئة الـ CI.
- **E2E Testing**: أتمتة سيناريو تسجيل الدخول باستخدام Playwright لمحاكاة تجربة المستخدم الحقيقية.
![Pipeline Status](docs/pipeline_screenshot.png)

## Performance Results
- تم إجراء اختبار أداء بسيط وكانت النتيجة: 0.022 ثانية.
- يمكنك مشاهدة تفاصيل النتائج هنا: ![Performance Result](docs/image.png)

## تعليمات التشغيل (Setup)
للتأكد من عمل كافة الاختبارات على جهازك:
1. تثبيت الحزم: `composer install`
2. تشغيل اختبارات الوحدة والدمج: `./vendor/bin/phpunit tests/`
3. تشغيل اختبارات الواجهة: `npx playwright test`

## الطالبة
- **Ghaidaa Al Hamwi**

## رابط المستودع
[https://github.com/ghaidaaalhamwi/baby_health](https://github.com/ghaidaaalhamwi/baby_health)