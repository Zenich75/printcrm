import { test, expect } from '@playwright/test';

test('users page loads', async ({ page }) => {
    await page.goto('/admin/users');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main [data-flux-heading]').first()).toBeVisible();
});

test('new user modal opens and closes', async ({ page }) => {
    await page.goto('/admin/users');
    await page.waitForLoadState('networkidle');
    await page.getByRole('button', { name: /new user|новий користувач/i }).click();
    await expect(page.getByRole('dialog')).toBeVisible();
    await page.getByRole('button', { name: /cancel|скасувати/i }).click();
});

test('users table shows seeded admin user', async ({ page }) => {
    await page.goto('/admin/users');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'e2e-admin@crm.local' })).toBeVisible();
});

test('user search filters results', async ({ page }) => {
    await page.goto('/admin/users');
    await page.waitForLoadState('networkidle');
    await page.getByPlaceholder(/search|пошук/i).fill('e2e-admin');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('cell', { name: 'e2e-admin@crm.local' })).toBeVisible();
});
