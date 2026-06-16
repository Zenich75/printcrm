import { test, expect } from '@playwright/test';

test('send preparation page loads', async ({ page }) => {
    await page.goto('/send-preparation');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('send preparation shows empty state when no orders', async ({ page }) => {
    await page.goto('/send-preparation');
    await page.waitForLoadState('networkidle');
    await expect(page.getByText(/no orders|замовлень.*немає/i).first()).toBeVisible();
});
