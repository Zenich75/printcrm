import { test as setup } from '@playwright/test';

setup('authenticate as admin', async ({ page }) => {
    await page.goto('/login');
    await page.locator('[name="email"]').fill('e2e-admin@crm.local');
    await page.locator('[name="password"]').fill('e2e-password-admin');
    await page.locator('[type="submit"]').click();
    await page.waitForURL(/orders|dashboard/);
    await page.context().storageState({ path: 'tests/e2e/.auth/admin.json' });
});
