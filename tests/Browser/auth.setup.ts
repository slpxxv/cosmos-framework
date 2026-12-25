import { expect, test } from '@playwright/test';
import { admin, adminState } from '../../playwright.config';

test('sign in', async ({ page }) => {
    await page.goto('/admin/dashboard');
    await page.getByLabel('Email').fill(admin.email);
    await page.getByLabel('Password').fill(admin.password);
    await page.getByRole('button', { name: 'Sign in' }).click();

    await expect(page.getByRole('heading', { name: 'Dashboard', level: 1 })).toBeVisible();
    await page.context().storageState({ path: adminState });
});
