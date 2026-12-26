import { expect, expectAccessible, expectReflow } from './test.js';

/** Every tap area is at least 44 by 44 pixels, except a link within a sentence. */
async function expectTapAreas(page) {
    const small = await page.locator('a, button, input').evaluateAll((elements) => elements
        .filter((element) => element.offsetParent !== null || element.getClientRects().length > 0)
        .map((element) => ({ name: element.getAttribute('aria-label') || element.textContent.trim() || element.id, box: element.getBoundingClientRect() }))
        .filter(({ box }) => box.height < 43.5 || box.width < 43.5)
        .map(({ name, box }) => `${name}: ${Math.round(box.width)} by ${Math.round(box.height)}`));

    expect(small, 'tap areas under 44 pixels').toEqual([]);
}

/** WCAG 2.4.11: what has the focus is never behind the tab bar or outside the screen. */
async function expectFocusInView(page) {
    const count = await page.locator('main a, main button, main input').count();
    for (let index = 0; index < count; index++) {
        const element = page.locator('main a, main button, main input').nth(index);
        if (!(await element.isEnabled())) {
            continue;
        }
        await element.focus();
        const isVisible = await element.evaluate((focused) => {
            const box = focused.getBoundingClientRect();
            const found = document.elementFromPoint(box.left + box.width / 2, Math.min(box.bottom - 4, box.top + box.height / 2));

            return found !== null && (focused.contains(found) || found.contains(focused));
        });
        expect(isVisible, `focus on ${await element.textContent()}`).toBe(true);
    }
}

async function expectNoMotion(page) {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const moving = await page.locator('body *').evaluateAll((elements) => elements
        .filter((element) => {
            const style = getComputedStyle(element);

            return /[1-9]/.test(style.transitionDuration) || /[1-9]/.test(style.animationDuration);
        })
        .map((element) => `${element.tagName} ${element.className}`));
    await page.emulateMedia({ reducedMotion: 'no-preference' });

    expect(moving, 'motion with prefers-reduced-motion').toEqual([]);
}

/** Everything that holds for every state of every screen. */
export async function expectGoodAppearance(page) {
    await page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
    await expectAccessible(page);
    await expectTapAreas(page);
    await expectNoMotion(page);
    await expectFocusInView(page);
    await expectReflow(page);
}
