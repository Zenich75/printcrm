import { test, expect } from '@playwright/test';

test('custom services page loads', async ({ page }) => {
    await page.goto('/admin/custom-services');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('new custom service modal opens and closes', async ({ page }) => {
    await page.goto('/admin/custom-services');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new service|нова послуга/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
    await expect(page.getByRole('dialog')).not.toBeVisible();
});

test('create a per_size custom service', async ({ page }) => {
    await page.goto('/admin/custom-services');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new service|нова послуга/i }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[wire\\:model="name"]').fill('E2E Lamination');
    await dialog.getByRole('button', { name: /save|зберегти/i }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'E2E Lamination' })).toBeVisible();
});

test('pricing model selector is visible in create form', async ({ page }) => {
    await page.goto('/admin/custom-services');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new service|нова послуга/i }).click();
    await expect(page.getByRole('dialog').locator('[wire\\:model="pricingModel"]')).toBeVisible();
});

test('per_unit mode shows single price input', async ({ page }) => {
    await page.goto('/admin/custom-services');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new service|нова послуга/i }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[wire\\:model="pricingModel"]').selectOption('per_unit');
    // The per_unit input is shown via Alpine x-show; use wire:model selector
    await expect(dialog.locator('[wire\\:model="prices.per_unit"]')).toBeVisible();
});
