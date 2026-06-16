import { test, expect } from '@playwright/test';

test('papers page loads', async ({ page }) => {
    await page.goto('/admin/papers');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('new paper modal opens and closes', async ({ page }) => {
    await page.goto('/admin/papers');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new paper|новий тип/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
    await expect(page.getByRole('dialog')).not.toBeVisible();
});

test('papers table renders with seeded data', async ({ page }) => {
    await page.goto('/admin/papers');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('table, [data-flux-table]')).toBeVisible();
});
