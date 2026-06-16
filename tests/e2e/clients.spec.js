import { test, expect } from '@playwright/test';

test('clients list page loads', async ({ page }) => {
    await page.goto('/clients');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toContainText(/clients|клієнти/i);
});

test('new client button is visible', async ({ page }) => {
    await page.goto('/clients');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('button', { name: /new client|новий клієнт/i })).toBeVisible();
});

test('client list has search input', async ({ page }) => {
    await page.goto('/clients');
    await page.waitForLoadState('networkidle');
    await expect(page.getByPlaceholder(/search|пошук/i)).toBeVisible();
});

test('create client modal opens and closes', async ({ page }) => {
    await page.goto('/clients');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new client|новий клієнт/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
    await expect(page.getByRole('dialog')).not.toBeVisible();
});

test('create client with valid data', async ({ page }) => {
    await page.goto('/clients');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new client|новий клієнт/i }).click();
    const dialog = page.getByRole('dialog');
    await dialog.locator('[wire\\:model="name"]').fill('Playwright Test Client');
    await dialog.locator('[wire\\:model="phone"]').fill('+380991234567');
    await dialog.getByRole('button', { name: /save|зберегти/i }).click();
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'Playwright Test Client' })).toBeVisible();
});
