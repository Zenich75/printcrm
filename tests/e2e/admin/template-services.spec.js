import { test, expect } from '@playwright/test';

test('template services page loads', async ({ page }) => {
    await page.goto('/admin/template-services');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('new template service modal opens and closes', async ({ page }) => {
    await page.goto('/admin/template-services');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new service|нова послуга/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
    await expect(page.getByRole('dialog')).not.toBeVisible();
});

test('create a template service', async ({ page }) => {
    await page.goto('/admin/template-services');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new service|нова послуга/i }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[wire\\:model="name"]').fill('E2E Logo Design');
    await dialog.getByRole('button', { name: /save|зберегти/i }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'E2E Logo Design' })).toBeVisible();
});
