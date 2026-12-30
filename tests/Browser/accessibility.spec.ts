import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, test } from '@playwright/test';
import { adminState } from '../../playwright.config';

const publicPages = ['/', '/admin/login', '/admin/password/forgot'];

const adminPages = [
    '/admin/dashboard',
    '/admin/config/general',
    '/admin/email-templates',
    '/admin/media',
    '/admin/roles',
    '/admin/roles/create',
    '/admin/system/cache',
    '/admin/system/modules',
    '/admin/translations',
    '/admin/url-rewrites',
    '/admin/url-rewrites/create',
    '/admin/users',
    '/admin/users/create',
];

async function expectAccessible(page: Page, path: string, status = 200): Promise<void> {
    const response = await page.goto(path);
    expect(response?.status()).toBe(status);
    expect(new URL(page.url()).pathname).toBe(path);

    const { violations } = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
        .analyze();
    const summary = violations.flatMap(({ id, help, nodes }) =>
        nodes.map(
            (node) => `${id}: ${help} → ${node.target.join(' ')} | ${node.failureSummary?.split('\n')[1]?.trim()}`,
        ),
    );

    expect(summary).toEqual([]);
}

for (const path of publicPages) {
    test(`${path} meets WCAG 2.2 AA`, ({ page }) => expectAccessible(page, path));
}

for (const path of ['/no-such-page', '/admin/no-such-page']) {
    test(`error page of ${path} meets WCAG 2.2 AA`, ({ page }) => expectAccessible(page, path, 404));
}

test.describe('admin', () => {
    test.use({ storageState: adminState });

    for (const path of adminPages) {
        test(`${path} meets WCAG 2.2 AA`, ({ page }) => expectAccessible(page, path));
    }
});
