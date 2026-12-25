import { expect, test } from '@playwright/test';

test('the home page loads with its theme and without errors', async ({ page }) => {
    const problems: string[] = [];
    page.on('pageerror', (error) => problems.push(error.message));
    page.on('response', (response) => {
        if (response.status() >= 400) problems.push(`${response.status()} ${response.url()}`);
    });

    await page.goto('/');

    await expect(page.locator('.footer__orbit')).toBeVisible();
    expect(problems).toEqual([]);
});
