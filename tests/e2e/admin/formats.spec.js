import { test, expect } from '@playwright/test';

test('formats page loads', async ({ page }) => {
    await page.goto('/admin/formats');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('new format modal opens and closes', async ({ page }) => {
    await page.goto('/admin/formats');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new format|новий формат/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
    await expect(page.getByRole('dialog')).not.toBeVisible();
});

test('create a format', async ({ page }) => {
    await page.goto('/admin/formats');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new format|новий формат/i }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[wire\\:model="name"]').fill('E2E A4');
    await dialog.locator('[wire\\:model="widthMm"]').fill('210');
    await dialog.locator('[wire\\:model="heightMm"]').fill('297');
    await dialog.locator('[wire\\:model="unitsPerSra3Sheet"]').fill('2');
    await dialog.getByRole('button', { name: /save|зберегти/i }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'E2E A4' })).toBeVisible();
});
