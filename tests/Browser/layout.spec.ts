import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, test } from '@playwright/test';
import { adminState } from '../../playwright.config';

test.use({ storageState: adminState });

async function violations(page: Page): Promise<string[]> {
    const result = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
        .analyze();

    return result.violations.flatMap(({ id, nodes }) => nodes.map((node) => `${id} → ${node.target.join(' ')}`));
}

test('a section of the rail opens its pages in the second column', async ({ page }) => {
    await page.goto('/admin/dashboard');
    const menu = page.getByRole('navigation', { name: 'Main' });
    await expect(menu.getByRole('link', { name: 'Modules' })).toBeHidden();

    await menu.getByRole('link', { name: 'System' }).click();

    await expect(page).toHaveURL(/\/admin\/system\/cache$/);
    await menu.getByRole('link', { name: 'Modules' }).click();
    await expect(menu.getByRole('link', { name: 'Modules' })).toHaveAttribute('aria-current', 'page');
});

test('the bar of the settings appears after a change and saves it', async ({ page }) => {
    await page.goto('/admin/config/design');
    const bar = page.locator('[data-unsaved-bar]');
    await expect(bar).toBeHidden();

    const setting = page.locator('.setting', { hasText: 'design/head/title_prefix' });
    await setting.locator('.chip').click();
    await expect(bar).toBeVisible();
    await bar.locator('[data-unsaved-discard]').click();
    await expect(bar).toBeHidden();
    await expect(setting.getByRole('textbox')).toBeDisabled();

    // Values too long are refused, and the form keeps them as unsaved
    await page.locator('.setting', { hasText: 'design/head/default_title' }).locator('.chip').click();
    await page.getByLabel('Default page title').fill('x'.repeat(121));
    await bar.locator('[data-unsaved-save]').click();
    await expect(page.locator('.setting__control .field__error')).toBeVisible();
    await expect(bar).toBeVisible();
    expect(await violations(page)).toEqual([]);

    await bar.locator('[data-unsaved-discard]').click();
    await expect(page.locator('.field__error')).toHaveCount(0);
    await expect(bar).toBeHidden();
});

test('Ctrl+S saves the form of the page', async ({ page }) => {
    await page.goto('/admin/users/create');
    await page.locator('#name').press('ControlOrMeta+s');

    await expect(page.locator('.field__error').first()).toBeVisible();
    await expect(page).toHaveURL(/\/admin\/users\/create$/);
});

test('the account button shows who is signed in', async ({ page }) => {
    await page.goto('/admin/dashboard');

    await page.getByRole('button', { name: 'Account: Root' }).click();

    await expect(page.getByRole('button', { name: 'Sign out' })).toBeVisible();
    await expect(page.getByText('root@example.com').first()).toBeVisible();
    expect(await violations(page)).toEqual([]);
});

test.describe('phone', () => {
    test.use({ viewport: { width: 390, height: 844 } });

    test('one drawer holds both levels of the menu', async ({ page }) => {
        await page.goto('/admin/dashboard');
        const menu = page.getByRole('navigation', { name: 'Main' });
        const button = page.getByRole('button', { name: 'Menu' });
        await expect(menu).toBeHidden();

        await button.click();
        await expect(button).toHaveAttribute('aria-expanded', 'true');
        await expect(page.locator('.shell__page')).toHaveAttribute('inert', '');
        await menu.getByRole('button', { name: 'Settings' }).click();
        const general = await menu.getByRole('link', { name: 'General' }).boundingBox();
        const translations = await menu.getByRole('link', { name: 'Translations' }).boundingBox();
        // The groups of a section stack, also when it is not the section of the page
        expect(translations?.x).toBe(general?.x);
        expect(await violations(page)).toEqual([]);

        await page.keyboard.press('Escape');
        await expect(menu).toBeHidden();
        await expect(button).toBeFocused();

        await button.click();
        await menu.getByRole('link', { name: 'E-mail templates' }).click();
        await expect(page).toHaveURL(/\/admin\/email-templates$/);
        await expect(menu).toBeHidden();
    });

    for (const path of [
        '/admin/dashboard',
        '/admin/users',
        '/admin/users/create',
        '/admin/config/general',
        '/admin/system/modules',
    ]) {
        test(`${path} fits the screen and meets WCAG 2.2 AA`, async ({ page }) => {
            await page.goto(path);

            expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
            expect(await violations(page)).toEqual([]);
        });
    }
});
