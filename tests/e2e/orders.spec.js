import { test, expect } from '@playwright/test';

test('orders list page loads', async ({ page }) => {
    await page.goto('/orders');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('main h1, [data-flux-heading]').first()).toBeVisible();
});

test('new order button is visible', async ({ page }) => {
    await page.goto('/orders');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('link', { name: /new order|нове замовлення/i })).toBeVisible();
});

test('order create page loads', async ({ page }) => {
    await page.goto('/orders/create');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('button', { name: /create order|створити замовлення/i })).toBeVisible();
});

test('orders list has filter controls', async ({ page }) => {
    await page.goto('/orders');
    await page.waitForLoadState('networkidle');
    await expect(page.getByPlaceholder(/search|пошук/i)).toBeVisible();
});

test('orders sidebar has clients link', async ({ page }) => {
    await page.goto('/orders');
    await page.waitForLoadState('networkidle');
    await expect(page.getByRole('navigation').getByRole('link', { name: /clients|клієнти/i })).toBeVisible();
});
