import { expect, test } from '@playwright/test';
import { adminState } from '../../playwright.config';

test.use({ storageState: adminState });

test('the palette opens with the keyboard and leads to a page', async ({ page }) => {
    await page.goto('/admin/dashboard');
    await page.keyboard.press('Control+k');

    const palette = page.getByRole('dialog', { name: 'Jump to' });
    await palette.getByRole('textbox').fill('cache');
    await page.keyboard.press('Enter');

    await expect(page).toHaveURL(/\/admin\/system\/cache$/);
});

test('a changed form shows the bar with unsaved changes', async ({ page }) => {
    await page.goto('/admin/roles/create');
    const bar = page.locator('[data-unsaved-bar]');
    await expect(bar).toBeHidden();

    await page.getByLabel('Name').fill('Editors');
    await expect(bar).toBeVisible();

    await bar.locator('[data-unsaved-discard]').click();
    await expect(bar).toBeHidden();
    await expect(page.getByLabel('Name')).toHaveValue('');
});

test('a setting unlocks when it stops using the default', async ({ page }) => {
    await page.goto('/admin/config/general');
    const setting = page.locator('.setting', { hasText: 'general/site/name' });
    const input = setting.getByRole('textbox');
    await expect(input).toBeDisabled();

    await setting.locator('.chip').click();
    await expect(input).toBeEnabled();
});
