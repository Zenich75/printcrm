import { test, expect } from '@playwright/test';

test('products page loads', async ({ page }) => {
    await page.goto('/admin/products');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('new product modal opens and closes', async ({ page }) => {
    await page.goto('/admin/products');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new product|новий продукт/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
    await expect(page.getByRole('dialog')).not.toBeVisible();
});

test('create product with name', async ({ page }) => {
    await page.goto('/admin/products');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new product|новий продукт/i }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[wire\\:model="name"]').fill('E2E Business Card');
    await dialog.getByRole('button', { name: /save|зберегти/i }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'E2E Business Card' })).toBeVisible();
});

test('products table has markup column header', async ({ page }) => {
    await page.goto('/admin/products');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('columnheader', { name: /markup|надбавка/i })).toBeVisible();
});
