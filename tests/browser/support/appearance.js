import { expect, expectAccessible, expectReflow, tabKey } from './test.js';

/** What the focus is on, when it is in the screen itself, and whether its first and last line can be seen. */
function focusInScreen() {
    const element = document.activeElement;
    if (!element.closest('main')) {
        return { isVisible: true };
    }
    const box = element.getBoundingClientRect();
    const middle = box.left + box.width / 2;
    const barTop = document.querySelector('.bottom')?.getBoundingClientRect().top ?? window.innerHeight;
    const insideTheLine = 6;
    // An element higher than the room between the bars shows its start.
    const lines = box.height < Math.min(barTop, window.innerHeight) / 2 ? [box.top + insideTheLine, box.bottom - insideTheLine] : [box.top + insideTheLine];
    const isVisible = lines.every((line) => {
        const found = document.elementFromPoint(middle, line);

        return found !== null && (element.contains(found) || found.contains(element));
    });

    return { isVisible, name: element.textContent.trim().replace(/\s+/g, ' ') || element.id };
}

/** WCAG 2.4.11: who walks through the page with Tab, forward and back, always sees where the focus is. */
async function expectFocusInView(page) {
    const count = await page.locator('a, button, input').count();
    for (const key of ['Tab', 'Shift+Tab']) {
        for (let presses = 0; presses < count; presses++) {
            await page.keyboard.press(tabKey(page, key));
            await expect.poll(() => page.evaluate(focusInScreen), `the focus after ${key}`).toMatchObject({ isVisible: true });
        }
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

function waitForMotion(page) {
    return page.evaluate(() => Promise.all(document.getAnimations().map((animation) => animation.finished)));
}

/** Everything that holds for every state of every screen. */
export async function expectGoodAppearance(page) {
    await waitForMotion(page);
    await expectAccessible(page);
    await expectNoMotion(page);
    // Allowing motion starts every animation from its beginning, and a bar that slides in moves what has the focus.
    await waitForMotion(page);
    await expectFocusInView(page);
    await expectReflow(page);
}
