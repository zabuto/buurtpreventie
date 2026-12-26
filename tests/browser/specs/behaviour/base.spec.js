import { execFileSync } from 'node:child_process';
import path from 'node:path';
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

test('the app shows the name the association set', async ({ page }) => {
    const config = page.waitForResponse('**/api/v1/config');

    await page.goto('/app/');

    const { associationShortName } = await (await config).json();
    await expect(page.locator('.brand-name')).toHaveText(associationShortName);
});

for (const [language, heading] of [['nl', 'Pagina niet gevonden'], ['en', 'Page not found']]) {
    test(`the app speaks the language of the association: ${language}`, async ({ page }) => {
        await mockApi(page, { 'GET /config': { ...CONFIG, language }, 'GET /me': { displayName: 'Mary V.', roles: [] } });

        await page.goto('/app/#/unknown');

        await expect(page.getByRole('heading', { level: 1, name: heading })).toBeVisible();
        await expect(page.locator('html')).toHaveAttribute('lang', language);
    });
}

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

test.describe('in a browser that knows no modules', () => {
    test.beforeEach(async ({ page }) => {
        // The page as such a browser reads it: the module is unknown to it, and the notice has no reason to be skipped.
        await page.route('**/app/', async (route) => {
            const answer = await route.fetch();
            const html = (await answer.text()).replace(/<script type="module".*?<\/script>/s, '').replace(' nomodule', '');
            await route.fulfill({ response: answer, body: html });
        });
    });

    test('the page says how to go on, with the address to copy', async ({ page }) => {
        await mockApi(page, {});

        await page.goto('/app/');

        await expect(page.getByRole('heading', { level: 1, name: 'Update nodig' })).toBeVisible();
        await expect(page.getByText('Example', { exact: true })).toBeVisible();
        const copy = page.getByRole('button', { name: /localhost:18443\/app\// });
        await copy.click();
        await expect(copy).toContainText('Gekopieerd');
        await expect(page.getByRole('contentinfo')).toContainText('Spoed of gevaar? Bel direct 112.');
    });

    test('the page speaks Dutch when the settings do not arrive', async ({ page }) => {
        await mockApi(page, { 'GET /config': [500, {}] });

        await page.goto('/app/');

        await expect(page.getByRole('heading', { level: 1, name: 'Update nodig' })).toBeVisible();
    });
});

test.describe('when a file of the app does not arrive', () => {
    test.use({ allowedErrors: ['Failed to load resource', 'NetworkError', 'Loading', 'Cross-Origin', 'uncaught'] });

    for (const file of ['vendor/lit-core.min.js', 'js/main.js', 'i18n/nl.json']) {
        test(`the page says that the app cannot load without ${file}`, async ({ page }) => {
            await mockApi(page, { 'GET /me': [401, {}] });
            await page.route(`**/app/${file}`, (route) => route.abort());

            await page.goto('/app/');

            await expect(page.getByText('De app kan niet laden.')).toBeVisible();
            await expect(page.locator('h1')).toHaveCount(0);
        });
    }
});

test.describe('without JavaScript', () => {
    test.use({ javaScriptEnabled: false });

    test('the page asks to switch it on', async ({ page }) => {
        await page.goto('/app/');

        // getByText() passes over a noscript element.
        await expect(page.locator('noscript p')).toContainText('Zet JavaScript aan');
        await expect(page.locator('noscript p')).toBeVisible();
    });
});
