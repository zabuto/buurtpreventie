import { MARY, startAnswers } from '../../support/rounds.js';
import { expect, mockApi, tabTo, test } from '../../support/test.js';

const NOTHING = 'rgba(0, 0, 0, 0)';
const COLOURS = {
    light: { field: 'rgb(122, 129, 140)', primary: 'rgb(29, 78, 216)', onPrimary: 'rgb(255, 255, 255)' },
    dark: { field: 'rgb(147, 155, 166)', primary: 'rgb(147, 180, 252)', onPrimary: 'rgb(18, 20, 24)' },
};

const look = (element, part) => element.evaluate((node, pseudo) => {
    const { borderTopWidth, borderTopColor, backgroundColor, color, visibility } = getComputedStyle(node, pseudo);

    return { borderTopWidth, borderTopColor, backgroundColor, color, visibility };
}, part);

async function openScreen(page, screen, scheme, me = MARY) {
    await page.emulateMedia({ colorScheme: scheme });
    await mockApi(page, { ...startAnswers({ me: { ...me, recentlyAuthenticated: true } }), 'PATCH /me': [204] });
    await page.goto(`/app/#/account/${screen}`);
    await expect(page.locator('.option, .check-box').first()).toBeVisible();
}

for (const [scheme, { field, primary, onPrimary }] of Object.entries(COLOURS)) {
    test(`an empty box shows the card within its border in ${scheme} mode`, async ({ page }) => {
        await openScreen(page, 'notifications', scheme, { ...MARY, notifyOpenRounds: false });

        const box = page.locator('.check-box');

        expect(await look(box)).toMatchObject({ borderTopWidth: '2px', borderTopColor: field, backgroundColor: NOTHING });
        await expect(box.locator('svg')).toBeHidden();
    });

    test(`a ticked box is filled and has a tick that stands out in ${scheme} mode`, async ({ page }) => {
        await openScreen(page, 'notifications', scheme, { ...MARY, notifyOpenRounds: true });

        const box = page.locator('.check-box');

        expect(await look(box)).toMatchObject({ borderTopColor: primary, backgroundColor: primary, color: onPrimary });
        await expect(box.locator('svg')).toBeVisible();
    });

    for (const screen of ['display', 'language', 'integrations/new']) {
        test(`an empty choice on the page ${screen} shows the card within its border in ${scheme} mode`, async ({ page }) => {
            await openScreen(page, screen, scheme);

            const label = page.locator('.option input:not(:checked) + label').first();

            expect(await look(label, '::before')).toMatchObject({ borderTopWidth: '2px', borderTopColor: field, backgroundColor: NOTHING });
            expect(await look(label, '::after')).toMatchObject({ visibility: 'hidden' });
        });

        test(`the choice made on the page ${screen} has a dot of ten pixels in ${scheme} mode`, async ({ page }) => {
            await openScreen(page, screen, scheme);

            const label = page.locator('.option input:checked + label').first();

            expect(await look(label, '::before')).toMatchObject({ borderTopWidth: '2px', borderTopColor: primary, backgroundColor: NOTHING });
            const dot = await look(label, '::after');
            expect(dot).toMatchObject({ visibility: 'visible', borderTopColor: primary });
            expect(2 * parseFloat(dot.borderTopWidth)).toBeCloseTo(10, 0);
        });
    }
}

for (const [screen, first, second] of [
    ['display', /^Zoals mijn telefoon Nu/, 'Licht'],
    ['integrations/new', 'Alleen lezen', 'Lezen en wijzigen'],
]) {
    test(`Tab reaches the choice on the page ${screen}, and the arrows move it`, async ({ page }) => {
        await openScreen(page, screen, 'dark');
        const next = page.getByRole('radio', { name: second, exact: true });
        await tabTo(page, page.getByRole('radio', { name: first }));

        await page.keyboard.press('ArrowDown');

        await expect(next).toBeFocused();
        await expect(next).toBeChecked();
    });
}

/** Opens Display on a small phone with a large text, where the choices pass under the tab bar. */
async function openLargeDisplay(page) {
    await page.setViewportSize({ width: 320, height: 400 });
    await openScreen(page, 'display', 'light');
    await page.getByRole('group', { name: 'Tekstgrootte' }).getByRole('radio', { name: 'Extra groot', exact: true }).check();
}

test('a tap on a tab opens its page, also above a choice that is under the tab bar', async ({ page }) => {
    await openLargeDisplay(page);
    const tab = page.getByRole('link', { name: 'Kalender' });
    const light = page.getByRole('radio', { name: 'Licht', exact: true });
    const wanted = await tab.boundingBox();
    await light.evaluate((element, y) => {
        const box = element.getBoundingClientRect();
        window.scrollBy(0, box.top + box.height / 2 - y);
    }, wanted.y + wanted.height / 2);

    await page.mouse.click(wanted.x + wanted.width / 2, wanted.y + wanted.height / 2);

    await expect(page).toHaveURL(/#\/calendar$/);
});

test('the choice that the arrows reach is not under the tab bar', async ({ page }) => {
    await openLargeDisplay(page);
    const first = page.getByRole('radio', { name: /^Zoals mijn telefoon Nu/ });
    await first.focus();
    await first.evaluate((element) => window.scrollBy(0, element.getBoundingClientRect().bottom - document.querySelector('.tabs').getBoundingClientRect().top + 12));

    await page.keyboard.press('ArrowDown');

    const light = page.getByRole('radio', { name: 'Licht', exact: true });
    await expect(light).toBeFocused();
    const isClear = () => light.evaluate((element) => element.getBoundingClientRect().bottom <= document.querySelector('.tabs').getBoundingClientRect().top);
    await expect.poll(isClear).toBe(true);
});
