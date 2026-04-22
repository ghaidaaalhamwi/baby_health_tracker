const { test, expect } = require('@playwright/test');

test('Test User Login', async ({ page }) => {
    const baseURL = process.env.BASE_URL || 'http://localhost/baby_health/baby_health_tracker';
await page.goto(`${baseURL}/login.php`);
//   await page.goto('http://localhost/baby_health/baby_health/login.php');
  await page.fill('input[name="email"]', 'huda@clinic.com');
  await page.fill('input[name="password"]', '100200300@ABc');
  await page.click('button[type="submit"]');
  
  // التحقق من الانتقال للوحة التحكم
  await expect(page).toHaveURL(/nurse_dashboard.php/);
});