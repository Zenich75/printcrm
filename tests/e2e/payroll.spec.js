import { test, expect } from '@playwright/test';

test('payroll page loads', async ({ page }) => {
    await page.goto('/admin/payroll');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('payroll page has export link', async ({ page }) => {
    await page.goto('/admin/payroll');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('link', { name: /export|експорт/i })).toBeVisible();
});

test('payroll page has apply button for filters', async ({ page }) => {
    await page.goto('/admin/payroll');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('button', { name: /apply|застосувати/i })).toBeVisible();
});
