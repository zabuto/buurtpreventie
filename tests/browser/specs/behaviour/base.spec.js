import { execFileSync } from 'node:child_process';
import path from 'node:path';
import { actAsOldBrowser } from '../../support/old-browser.js';
import { MARY, startAnswers } from '../../support/rounds.js';
import { CONFIG, expect, mockApi, test } from '../../support/test.js';

const projectRoot = path.resolve(import.meta.dirname, '../../../..');

test('every file of the frontend carries the headers of frontend/.htaccess', async ({ request }) => {
    const code = 'require "vendor/autoload.php"; echo json_encode(App\\Tests\\Support\\FrontendHeaders::all());';
    const headers = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', ['-r', code], { cwd: projectRoot, encoding: 'utf8' }));

    for (const file of ['', 'app.css', 'js/main.js', 'i18n/nl.json']) {
        const answer = await request.get(`/app/${file}`);
        expect(answer.status(), file).toBe(200);
        for (const [name, value] of Object.entries(headers)) {
            expect(answer.headers()[name.toLowerCase()], `${name} on /app/${file}`).toBe(value);
        }
    }
});

test('an answer of the app does not name PHP and its version', async ({ request }) => {
    const answer = await request.get('/api/v1/health');

    expect(answer.status()).toBe(200);
    expect(answer.headers()).not.toHaveProperty('x-powered-by');
});

test('the app shows the name the association set', async ({ page }) => {
    const config = page.waitForResponse('**/api/v1/config');

    await page.goto('/app/');

    const { associationShortName } = await (await config).json();
    await expect(page.locator('.brand-name')).toHaveText(associationShortName);
});

for (const [colorScheme, color] of [['light', 'rgb(122, 31, 92)'], ['dark', 'rgb(240, 168, 216)']]) {
    test(`the app takes the colour of the association in ${colorScheme} mode`, async ({ page }) => {
        await page.emulateMedia({ colorScheme });
        await mockApi(page, {
            'GET /config': { ...CONFIG, primaryColor: '#7a1f5c', primaryDarkColor: '#f0a8d8' },
            'GET /me': { displayName: 'Mary V.', roles: [] },
        });

        await page.goto('/app/#/unknown');

        await expect(page.getByRole('link', { name: 'Naar Start' })).toHaveCSS('background-color', color);
    });
}

test('texts that never arrive show the notice that the app does not load after ten seconds', async ({ page }) => {
    await page.clock.install();
    await mockApi(page, {});
    const asked = page.waitForRequest('**/i18n/nl.json');
    await page.route('**/i18n/nl.json', () => {});
    await page.goto('/app/');
    await asked;

    await page.clock.runFor(10_000);

    await expect(page.getByRole('alert')).toBeInViewport();
    await expect(page.getByRole('alert')).toContainText('De app kan niet laden.');
});

test('texts of the member that never arrive leave a page to try again on', async ({ page }) => {
    await page.clock.install();
    await mockApi(page, startAnswers({ me: { ...MARY, language: 'en' } }));
    const asked = page.waitForRequest('**/i18n/en.json');
    await page.route('**/i18n/en.json', () => {});
    await page.goto('/app/');
    await asked;

    await page.clock.runFor(10_000);

    await expect(page.getByRole('button', { name: 'Opnieuw proberen' })).toBeVisible();
});

// Without an icon in the page itself, a browser asks for /favicon.ico, which the app does not have.
test('the page names an icon before the settings of the association arrive', async ({ request }) => {
    const page = await (await request.get('/app/')).text();

    expect(page).toContain('<link rel="icon" href="data:,">');
});

test('the icon of the association is the only one of the page', async ({ page }) => {
    const url = '/api/v1/media/brand/icon-32-0123456789abcdef.png';
    await mockApi(page, {
        'GET /config': { ...CONFIG, icons: [{ size: 32, url }] },
        'GET /me': { displayName: 'Mary V.', roles: [] },
    });
    // Firefox fetches the icon; Chromium and WebKit do not when a test runs them.
    await page.route(`**${url}`, (route) => route.fulfill({
        contentType: 'image/svg+xml',
        body: '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32"/>',
    }));

    await page.goto('/app/#/unknown');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();

    await expect(page.locator('link[rel="icon"]')).toHaveCount(1);
    await expect(page.locator('link[rel="icon"]')).toHaveAttribute('href', url);
});

for (const knowsModules of [true, false]) {
    test.describe(`in a browser too old for the app that knows ${knowsModules ? 'modules' : 'no modules'}`, () => {
        test.use({ allowedErrors: ['SyntaxError'] });

        test.beforeEach(({ page }) => actAsOldBrowser(page, { knowsModules }));

        test('the page says how to go on, with the address to copy', async ({ page }) => {
            await mockApi(page, {});

            await page.goto('/app/');

            await expect(page.getByRole('heading', { level: 1, name: 'Update nodig' })).toBeVisible();
            await expect(page.getByText('Example', { exact: true })).toBeVisible();
            await expect(page.getByText('De app kan niet laden.')).toBeHidden();
            const copy = page.getByRole('button', { name: /localhost:18443\/app\// });
            await copy.click();
            await expect(copy).toContainText('Gekopieerd');
            await expect(page.getByRole('contentinfo')).toContainText('Spoed of gevaar? Bel direct 112.');
        });

        test('the page says so without the settings of the association too', async ({ page }) => {
            await mockApi(page, { 'GET /config': [500, {}] });

            await page.goto('/app/');

            await expect(page.getByRole('heading', { level: 1, name: 'Update nodig' })).toBeVisible();
        });

        for (const locale of ['en-GB', 'fr-FR']) {
            test.describe(`on a phone in ${locale}`, () => {
                test.use({ locale });

                test('the page speaks English, whatever the language of the association', async ({ page }) => {
                    await mockApi(page, { 'GET /config': { ...CONFIG, language: 'nl' } });

                    await page.goto('/app/');

                    await expect(page.getByRole('heading', { level: 1, name: 'Update needed' })).toBeVisible();
                    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
                });
            });
        }
    });
}

test.describe('when a file of the app does not arrive', () => {
    test.use({ allowedErrors: ['Failed to load resource', 'NetworkError', 'Loading', 'Cross-Origin', 'uncaught'] });

    for (const file of ['vendor/lit-core.min.js', 'js/main.js', 'i18n/nl.json']) {
        test(`the page says that the app cannot load without ${file}`, async ({ page }) => {
            await mockApi(page, { 'GET /me': [401, {}] });
            await page.route(`**/app/${file}`, (route) => route.abort());

            await page.goto('/app/');

            await expect(page.getByText('De app kan niet laden.')).toBeInViewport();
            await expect(page.locator('h1')).toHaveCount(0);
        });
    }

    // The file is missing for want of a connection, which says nothing about the age of the browser.
    test('the page asks for no update when the check of the browser does not arrive', async ({ page }) => {
        await mockApi(page, { 'GET /me': [401, {}] });
        await page.route('**/app/syntax-check.js', (route) => route.abort());

        await page.goto('/app/');

        await expect(page.getByText('De app kan niet laden.')).toBeVisible();
        await expect(page.getByRole('heading', { level: 1, name: 'Inloggen' })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Update nodig' })).toHaveCount(0);
    });
});

test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('the page asks to switch it on', async ({ page }) => {
        await page.goto('/app/');

        // getByText() passes over a noscript element.
        await expect(page.locator('noscript p')).toContainText('Zet JavaScript aan');
        await expect(page.locator('noscript p')).toBeInViewport();
    });
});
