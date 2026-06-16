import { test, expect } from '@playwright/test';

test.use({ storageState: { cookies: [], origins: [] } }); // unauthenticated

test('login page loads', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('[name="email"]')).toBeVisible();
    await expect(page.locator('[name="password"]')).toBeVisible();
    await expect(page.locator('[type="submit"]')).toBeVisible();
});

test('login with valid credentials redirects to orders', async ({ page }) => {
    await page.goto('/login');
    await page.locator('[name="email"]').fill('e2e-admin@crm.local');
    await page.locator('[name="password"]').fill('e2e-password-admin');
    await page.locator('[type="submit"]').click();
    await page.waitForURL(/orders|dashboard/);
    await expect(page).toHaveURL(/orders|dashboard/);
});

test('login with wrong password shows error', async ({ page }) => {
    await page.goto('/login');
    await page.locator('[name="email"]').fill('e2e-admin@crm.local');
    await page.locator('[name="password"]').fill('wrong-password');
    await page.locator('[type="submit"]').click();
    await expect(page.getByText(/credentials|password|email/i)).toBeVisible();
});

test('unauthenticated user is redirected to login', async ({ page }) => {
    await page.goto('/orders');
    await expect(page).toHaveURL(/login/);
});
