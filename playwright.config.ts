import { defineConfig, devices } from '@playwright/test';

const port = 8123;
const baseURL = `http://127.0.0.1:${port}`;
const laravel = 'vendor/orchestra/testbench-core/laravel';
const database = `${import.meta.dirname}/.playwright/database.sqlite`;

export const admin = { email: 'root@example.com', password: 'password123' };
export const adminState = '.playwright/admin.json';

export default defineConfig({
    testDir: 'tests/Browser',
    outputDir: '.playwright/results',
    fullyParallel: true,
    timeout: 15_000,
    globalTimeout: 120_000,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: [['list'], ['html', { open: 'never', outputFolder: '.playwright/report' }]],
    use: { baseURL, trace: 'retain-on-failure' },
    projects: [
        { name: 'setup', testMatch: 'auth.setup.ts' },
        { name: 'chromium', use: devices['Desktop Chrome'], dependencies: ['setup'] },
    ],
    webServer: {
        command: [
            'mkdir -p .playwright',
            // Testbench uses an in-memory database when the file is missing
            `: > ${JSON.stringify(database)}`,
            `php vendor/bin/testbench cosmos:install --no-interaction --admin-email=${admin.email} --admin-password=${admin.password} --admin-name=Root`,
            // Not "testbench serve": it leaves the PHP server running when Playwright stops it
            `exec php -d variables_order=EGPCS -S 127.0.0.1:${port} -t ${laravel}/public ${laravel}/server.php`,
        ].join(' && '),
        url: `${baseURL}/admin/login`,
        reuseExistingServer: false,
        timeout: 30_000,
        stderr: 'ignore',
        env: {
            APP_ENV: 'local',
            APP_KEY: 'base64:a2tra2tra2tra2tra2tra2tra2tra2tra2tra2tra2s=',
            APP_URL: baseURL,
            BCRYPT_ROUNDS: '4',
            CACHE_STORE: 'array',
            COSMOS_FRONTEND: 'blade',
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: database,
            LOG_CHANNEL: 'stderr',
            MAIL_MAILER: 'array',
            PHP_CLI_SERVER_WORKERS: '4',
            QUEUE_CONNECTION: 'sync',
            SESSION_DRIVER: 'cookie',
            TESTBENCH_WORKING_PATH: import.meta.dirname,
        },
    },
});
