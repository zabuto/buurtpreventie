import { CONFIG, expect, expectReflow, mockApi, tabTo, test } from '../../support/test.js';
import { MARY, startAnswers } from '../../support/rounds.js';

const STANDARD_NL = 'Is er gevaar, of zie je een misdrijf of iets verdachts? Bel 112.\n\nGeen spoed, wel de politie nodig? Bel 0900-8844.';
const STANDARD_EN = 'Is there danger, or do you see a crime or something suspicious? Call 112.\n\nNo emergency, but you need the police? Call 0900-8844.';

const heading = (page, name) => page.getByRole('heading', { level: 1, name });
const emergency = (page) => page.getByRole('region', { name: 'Spoed of gevaar' });
const contact = (page) => page.getByRole('region', { name: 'Contact en melden' });
const coordinator = (page) => page.getByRole('region', { name: 'Coördinator' });
const callsTo112 = (page) => page.locator('a[href="tel:112"]');
const dutch = (text) => [{ language: 'nl', text }];

/** The heading, paragraphs and buttons of a block, in the order of the screen. */
const partsOf = (block) => block.locator(':scope > *').allTextContents();

/** The links of a block as [text, address]. */
const linksOf = (block) => block.getByRole('link')
    .evaluateAll((links) => links.map((link) => [link.textContent.trim(), link.getAttribute('href')]));

async function openHelp(page, config = {}, me = MARY) {
    await mockApi(page, { ...startAnswers({ me }), 'GET /config': { ...CONFIG, contactLinks: [], version: 'v4.0.0', ...config } });
    await page.goto('/app/#/help');
    await expect(heading(page, /Spoed en contact|SOS and contact/)).toBeVisible();
}

test('the way back leads to the account, whose heading gets the focus', async ({ page }) => {
    await openHelp(page);

    await page.getByRole('banner').getByRole('link', { name: 'Mijn account', exact: true }).click();

    await expect(heading(page, 'Mijn account')).toBeFocused();
});

for (const [language, text, name, parts] of [
    ['nl', STANDARD_NL, 'Spoed of gevaar', [
        'Spoed of gevaar',
        'Is er gevaar, of zie je een misdrijf of iets verdachts? Bel 112.',
        'Bel 112',
        'Geen spoed, wel de politie nodig? Bel 0900-8844.',
        'Bel 0900-8844',
    ]],
    ['en', STANDARD_EN, 'Emergency or danger', [
        'Emergency or danger',
        'Is there danger, or do you see a crime or something suspicious? Call 112.',
        'Call 112',
        'No emergency, but you need the police? Call 0900-8844.',
        'Call 0900-8844',
    ]],
]) {
    test(`the standard text in "${language}" has a button below each number`, async ({ page }) => {
        await openHelp(page, { emergencyText: [{ language, text }] }, { ...MARY, language });

        const block = page.getByRole('region', { name });
        expect(await partsOf(block)).toEqual(parts);
        await expect(callsTo112(page)).toHaveCount(1);
        await expect(block.getByRole('link', { name: '0900-8844' })).toHaveAttribute('href', 'tel:09008844');
    });
}

for (const [state, text, parts] of [
    ['does not name 112', 'Bel de politie.\n\nBel daarna de coördinator.', ['Bel 112', 'Bel de politie.', 'Bel daarna de coördinator.']],
    ['names 112 twice', 'Blijf rustig.\n\nBel 112.\n\nZeg tegen 112 waar je bent.', ['Blijf rustig.', 'Bel 112.', 'Bel 112', 'Zeg tegen 112 waar je bent.']],
    ['has 112 only within another number', 'Dossier 11204, telefoon 06 112 345 67.', ['Bel 112', 'Dossier 11204, telefoon 06 112 345 67.']],
]) {
    test(`a text that ${state} comes with one button for 112`, async ({ page }) => {
        await openHelp(page, { emergencyText: dutch(text) });

        expect(await partsOf(emergency(page))).toEqual(['Spoed of gevaar', ...parts]);
        await expect(callsTo112(page)).toHaveCount(1);
    });
}

test('a text in two languages has one button for 112, and names the language of its paragraphs alone', async ({ page }) => {
    await openHelp(page, {
        emergencyText: [
            { language: 'nl', text: 'Bel 112.\n\nGeen spoed? Bel 0900-8844.' },
            { language: 'en', text: 'Call 112.\n\nNo emergency? Call 0900-8844.' },
        ],
    });

    const parts = await emergency(page).locator(':scope > *').evaluateAll((found) => found.map((part) => [part.lang, part.textContent]));

    expect(parts).toEqual([
        ['', 'Spoed of gevaar'],
        ['nl', 'Bel 112.'],
        ['', 'Bel 112'],
        ['nl', 'Geen spoed? Bel 0900-8844.'],
        ['', 'Bel 0900-8844'],
        ['en', 'Call 112.'],
        ['en', 'No emergency? Call 0900-8844.'],
        ['', 'Bel 0900-8844'],
    ]);
    await expect(callsTo112(page)).toHaveCount(1);
});

test('only 0900 numbers and 14 with an area code get a button, once per paragraph', async ({ page }) => {
    await openHelp(page, {
        emergencyText: dutch([
            'Politie: 0900-8844 24 uur per dag, ook als 09008844 of 0900 8844.',
            'Lang nummer: 0900 123 4567.',
            'Gemeente: 14 099, 14099, 14 0123 of 14\u00a0020.',
            'Bel 14 en het netnummer van je gemeente.',
            'Op 14-01-2027 om 14 00 uur, dossier 214 099 of 14 0999999.',
            'Bel 06-14 020 123, 06 12345678, +31 14 099, 0900-88 of 0900-12345.',
            'Woont op 14 020 1234567.',
        ].join('\n\n')),
    });

    expect(await linksOf(emergency(page))).toEqual([
        ['Bel 112', 'tel:112'],
        ['Bel 0900-8844', 'tel:09008844'],
        ['Bel 0900 123 4567', 'tel:09001234567'],
        ['Bel 14 099', 'tel:14099'],
        ['Bel 14 0123', 'tel:140123'],
        ['Bel 14\u00a0020', 'tel:14020'],
    ]);
});

test('an enter within a paragraph starts a new line', async ({ page }) => {
    await openHelp(page, { emergencyText: dutch('Bel 112.\nZeg waar je bent.') });

    const paragraph = emergency(page).getByText('Zeg waar je bent.');

    expect(await paragraph.evaluate((element) => element.innerText)).toBe('Bel 112.\nZeg waar je bent.');
});

test('markup in a text of the association shows as it is written', async ({ page }) => {
    const markup = '<img src=x onerror=alert(1)> <b>Bel 112</b>';
    await openHelp(page, {
        emergencyText: dutch(markup),
        contactLinks: [{ name: '<b>Groep</b>', link: 'https://example.org/groep', explanation: '<i>Deel</i> het hier.' }],
        contact: { name: '<u>Sanne</u>', email: 'sanne@example.org', phone: null },
    });

    for (const text of [markup, '<b>Groep</b>', '<i>Deel</i> het hier.', '<u>Sanne</u>']) {
        await expect(page.getByText(text, { exact: true })).toBeVisible();
    }
    await expect(page.getByRole('main').locator('img, b, i, u')).toHaveCount(0);
});

for (const [failure, answer, message] of [
    ['the app fails', [500, {}], 'Er ging iets mis. Probeer het opnieuw.'],
    ['there is no connection', 'no connection', 'Geen internet. Probeer het opnieuw als je weer internet hebt.'],
]) {
    for (const [who, me] of [['a member', MARY], ['somebody the app cannot recognise', answer]]) {
        test(`${who} can call 112 when ${failure}, and gets the rest with "Try again"`, async ({ page }) => {
            let hasFailed = true;
            await mockApi(page, {
                ...startAnswers(),
                'GET /config': () => (hasFailed ? answer : { ...CONFIG, contactLinks: [], emergencyText: dutch(STANDARD_NL) }),
                'GET /me': () => (hasFailed ? me : MARY),
            });

            await page.goto('/app/#/help');

            await expect(heading(page, 'Spoed en contact')).toBeVisible();
            await expect(callsTo112(page)).toHaveText(['Bel 112']);
            await expect(page.getByRole('alert')).toHaveText(message);
            hasFailed = false;
            await page.getByRole('button', { name: 'Opnieuw proberen' }).click();
            await expect(emergency(page)).toContainText('Geen spoed, wel de politie nodig?');
            await expect(page.getByRole('alert')).toHaveCount(0);
            await expect(heading(page, 'Spoed en contact')).toBeFocused();
            await expect(page).toHaveTitle('Spoed en contact - Neighbourhood Watch Example');
            await expect(callsTo112(page)).toHaveCount(1);
        });
    }
}

test('without the settings the page has no number but 112, and nothing of the association', async ({ page }) => {
    await mockApi(page, { ...startAnswers(), 'GET /config': [500, {}] });

    await page.goto('/app/#/help');

    await expect(page.getByRole('alert')).toHaveText('Er ging iets mis. Probeer het opnieuw.');
    expect(await partsOf(emergency(page))).toEqual(['Spoed of gevaar', 'Bel 112']);
    await expect(page.locator('a[href^="tel:"], a[href^="mailto:"]')).toHaveCount(1);
    await expect(contact(page)).toHaveCount(0);
    await expect(coordinator(page)).toHaveCount(0);
});

test('a phone whose requests get no answer shows the button for 112 after ten seconds for each', async ({ page }) => {
    const silence = () => new Promise(() => {});
    await page.clock.install();
    const calls = await mockApi(page, { 'GET /config': silence, 'GET /me': silence });
    const isAsked = (key) => expect.poll(() => calls.some((call) => call.key === key)).toBe(true);
    await page.goto('/app/#/help');
    await isAsked('GET /config');

    await page.clock.runFor(10_000);
    await isAsked('GET /me');
    await page.clock.runFor(10_000);

    await expect(callsTo112(page)).toHaveText(['Bel 112']);
    await expect(page.getByRole('alert')).toHaveText('Geen internet. Probeer het opnieuw als je weer internet hebt.');
});

test('somebody the app cannot recognise without a connection reaches the button for 112 from the page that says so', async ({ page }) => {
    await mockApi(page, { 'GET /config': 'no connection', 'GET /me': 'no connection' });
    await page.goto('/app/');
    await expect(heading(page, 'Er ging iets mis')).toBeVisible();

    await page.getByRole('link', { name: 'Spoed en contact' }).click();

    await expect(heading(page, 'Spoed en contact')).toBeFocused();
    await expect(callsTo112(page)).toHaveText(['Bel 112']);
});

test('a visitor who is not logged in gets no button for 112 when the settings fail', async ({ page }) => {
    await mockApi(page, { 'GET /config': [500, {}], 'GET /me': [401, { type: 'urn:buurtpreventie:problem:unauthorized' }] });

    await page.goto('/app/#/help');

    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    await expect(page.locator('a[href^="tel:"]')).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Spoed en contact' })).toHaveCount(0);
    await expect(page.getByRole('contentinfo')).toContainText('Bel direct 112.');
});

/** SOS and contact of a member whose login worked, while every request for the settings after it fails. */
async function logInWithoutSettings(page) {
    let me = [401, { type: 'urn:buurtpreventie:problem:unauthorized' }];
    const calls = await mockApi(page, {
        'GET /config': () => (me === MARY ? [500, {}] : CONFIG),
        'GET /me': () => me,
        'POST /auth/login': () => { me = MARY; return [204]; },
    });
    await page.goto('/app/#/help');
    await page.getByLabel('E-mailadres').fill('mary@example.org');
    await page.getByLabel('Wachtwoord', { exact: true }).fill('lantern bicycle harbour');
    await page.getByRole('button', { name: 'Inloggen' }).click();
    await expect(heading(page, 'Spoed en contact')).toBeVisible();

    return calls;
}

test('a member can call 112 when the settings fail right after the login', async ({ page }) => {
    await logInWithoutSettings(page);

    await expect(callsTo112(page)).toHaveCount(1);
});

test('a member can call 112 when the settings fail once more after "Try again"', async ({ page }) => {
    const calls = await logInWithoutSettings(page);
    const settingsAsked = () => calls.filter(({ key }) => key === 'GET /config').length;
    const askedBefore = settingsAsked();

    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'Het lukt nog niet.' })).toBeVisible();
    expect(settingsAsked()).toBeGreaterThan(askedBefore);
    await expect(heading(page, 'Spoed en contact')).toBeVisible();
    await expect(callsTo112(page)).toHaveCount(1);
});

test('without the settings a member reaches 112 from any page, and no page breaks', async ({ page }) => {
    await mockApi(page, { ...startAnswers(), 'GET /config': [500, {}] });
    await page.goto('/app/');

    await page.getByRole('link', { name: /Mijn account/ }).click();
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    await page.getByRole('link', { name: 'Spoed en contact' }).click();

    await expect(heading(page, 'Spoed en contact')).toBeFocused();
    await expect(callsTo112(page)).toHaveCount(1);
});

test('"Try again" that fails too says so, and leaves the page as it is', async ({ page }) => {
    const calls = await mockApi(page, { ...startAnswers(), 'GET /config': [500, {}] });
    await page.goto('/app/#/account');

    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();

    await expect(page.getByRole('status').filter({ hasText: 'Het lukt nog niet.' })).toBeVisible();
    expect(calls.filter(({ key }) => key === 'GET /me')).toHaveLength(2);
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Spoed en contact' })).toBeVisible();
});

test('a member whose settings fail in their own language can use the app in that of the phone', async ({ page }) => {
    await mockApi(page, {
        ...startAnswers({ me: { ...MARY, language: 'en' } }),
        'GET /config': (request) => (request.headers()['accept-language'] === 'en'
            ? [500, {}]
            : { ...CONFIG, contactLinks: [], emergencyText: dutch(STANDARD_NL) }),
    });
    await page.goto('/app/');
    await expect(heading(page, 'Hier liep iets mis')).toBeVisible();

    await page.getByRole('link', { name: 'Spoed en contact' }).click();

    await expect(emergency(page)).toContainText('Geen spoed, wel de politie nodig?');
    await expect(page.getByRole('alert')).toHaveCount(0);
});

const ROWS = [
    { name: 'WhatsApp-groep van de buurt', link: 'https://example.org/groep?a=1&b=2', explanation: 'Deel hier wat je in de buurt ziet.' },
    { name: 'Gemeente bellen', link: '14 0123', explanation: 'Lukt online melden niet? Bel 14 0123.' },
    { name: 'Wijkagent', link: '+31 99-123 45 67', explanation: null },
];

test('the rows under "Contact and reporting" stand in the order of the association', async ({ page }) => {
    await openHelp(page, { contactLinks: ROWS });

    const rows = await contact(page).getByRole('link').evaluateAll((links) => links.map((link) => ({
        texts: [...link.querySelectorAll('[lang]')].map((text) => text.textContent),
        href: link.getAttribute('href'),
        target: link.getAttribute('target'),
        rel: link.getAttribute('rel'),
    })));

    expect(rows).toEqual([
        { texts: ['WhatsApp-groep van de buurt', 'Deel hier wat je in de buurt ziet.'], href: 'https://example.org/groep?a=1&b=2', target: '_blank', rel: 'noopener' },
        { texts: ['Gemeente bellen', 'Lukt online melden niet? Bel 14 0123.'], href: 'tel:140123', target: null, rel: null },
        { texts: ['Wijkagent'], href: 'tel:+31991234567', target: null, rel: null },
    ]);
    await expect(contact(page).getByRole('link', { name: 'WhatsApp-groep van de buurt Deel hier wat je in de buurt ziet. (opent in een nieuw tabblad)' })).toBeVisible();
    await expect(contact(page).getByRole('link', { name: 'Wijkagent', exact: true })).toBeVisible();
});

test('without rows there is no block "Contact and reporting"', async ({ page }) => {
    await openHelp(page, { contactLinks: [] });

    await expect(emergency(page)).toBeVisible();
    await expect(contact(page)).toHaveCount(0);
});

test('a link that is no web address leads to nothing but a phone number', async ({ page }) => {
    await openHelp(page, { contactLinks: [{ name: 'Groep', link: 'javascript:alert(12345)', explanation: null }] });

    await expect(contact(page).getByRole('link')).toHaveAttribute('href', 'tel:12345');
});

test('the texts of the association keep its language for a member who reads another', async ({ page }) => {
    await openHelp(page, {
        contactLinks: [ROWS[0]],
        contact: { name: 'Sanne Visser', email: 'sanne@example.org', phone: null },
    }, { ...MARY, language: 'en' });

    for (const text of ['WhatsApp-groep van de buurt', 'Deel hier wat je in de buurt ziet.', 'Sanne Visser']) {
        await expect(page.getByText(text, { exact: true })).toHaveAttribute('lang', 'nl');
    }
    expect(await page.getByText('(opens in a new tab)').evaluate((hint) => hint.closest('[lang]').lang)).toBe('en');
});

test('five rows of the greatest length fit a screen of 320 pixels', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 568 });
    await openHelp(page, {
        contactLinks: Array.from({ length: 5 }, () => ({ name: 'N'.repeat(40), link: 'https://example.org/', explanation: 'e'.repeat(100) })),
    });

    await expect(contact(page).getByRole('link')).toHaveCount(5);
    await expectReflow(page);
});

for (const [has, details, question, links] of [
    ['a phone number and an address', { phone: '06 1234 5678', email: 'sanne@example.org' }, 'Vraag over een ronde? Bel of mail de coördinator van Example.', [
        ['Bellen', 'tel:0612345678'],
        ['Mailen', 'mailto:sanne@example.org'],
    ]],
    ['only an address', { phone: null, email: 'sanne@example.org' }, 'Vraag over een ronde? Mail de coördinator van Example.', [
        ['Mailen', 'mailto:sanne@example.org'],
    ]],
    ['only a phone number', { phone: '+31 6 1234 5678', email: null }, 'Vraag over een ronde? Bel de coördinator van Example.', [
        ['Bellen', 'tel:+31612345678'],
    ]],
    ['a phone number with "(0)" after the country code', { phone: '+31 (0)6 1234 5678', email: null }, 'Vraag over een ronde? Bel de coördinator van Example.', [
        ['Bellen', 'tel:+31612345678'],
    ]],
    ['a phone number with its area code in brackets', { phone: '(099) 123 45 67', email: null }, 'Vraag over een ronde? Bel de coördinator van Example.', [
        ['Bellen', 'tel:0991234567'],
    ]],
]) {
    test(`a coordinator with ${has} can be reached that way`, async ({ page }) => {
        await openHelp(page, { contact: { name: 'Sanne Visser', ...details } });

        for (const text of [question, 'Niet voor spoed. Bij spoed bel je 112.', 'Sanne Visser']) {
            await expect(coordinator(page).getByText(text, { exact: true })).toBeVisible();
        }
        expect(await linksOf(coordinator(page))).toEqual(links);
        await expect(callsTo112(page)).toHaveCount(1);
    });
}

test('a coordinator without a phone number and an address is not on the page', async ({ page }) => {
    await openHelp(page, { contact: { name: 'Sanne Visser', email: null, phone: null } });

    await expect(emergency(page)).toBeVisible();
    await expect(coordinator(page)).toHaveCount(0);
    await expect(page.getByText('Sanne Visser')).toHaveCount(0);
});

test('a member reaches every number and address with the keyboard alone', async ({ page }) => {
    await openHelp(page, {
        emergencyText: dutch(STANDARD_NL),
        contactLinks: [ROWS[1]],
        contact: { name: 'Sanne Visser', email: 'sanne@example.org', phone: '06 1234 5678' },
    });

    for (const target of [
        emergency(page).getByRole('link', { name: 'Bel 112' }),
        emergency(page).getByRole('link', { name: 'Bel 0900-8844' }),
        contact(page).getByRole('link', { name: /Gemeente bellen/ }),
        coordinator(page).getByRole('link', { name: 'Bellen' }),
        coordinator(page).getByRole('link', { name: 'Mailen' }),
    ]) {
        await tabTo(page, target);
        await expect(target).toHaveCSS('outline-style', 'solid');
    }
});

test('a member gets the rest of the page with the keyboard alone', async ({ page }) => {
    let config = 'no connection';
    await mockApi(page, { ...startAnswers(), 'GET /config': () => config });
    await page.goto('/app/#/help');
    await expect(callsTo112(page)).toBeVisible();
    config = { ...CONFIG, contactLinks: [], emergencyText: dutch(STANDARD_NL) };

    await tabTo(page, page.getByRole('button', { name: 'Opnieuw proberen' }));
    await page.keyboard.press('Enter');

    await expect(emergency(page)).toContainText('Geen spoed, wel de politie nodig?');
    await expect(heading(page, 'Spoed en contact')).toBeFocused();
});

test('the button for 112 stays while the answer to "Try again" is slow', async ({ page }) => {
    let config = [500, {}];
    const calls = await mockApi(page, { ...startAnswers(), 'GET /config': () => config });
    await page.goto('/app/#/help');
    await expect(callsTo112(page)).toHaveCount(1);
    let answer;
    config = new Promise((resolve) => { answer = resolve; });

    await page.getByRole('button', { name: 'Opnieuw proberen' }).click();

    await expect.poll(() => calls.filter(({ key }) => key === 'GET /config').length).toBe(2);
    await expect(callsTo112(page)).toBeVisible();
    answer({ ...CONFIG, contactLinks: [], emergencyText: dutch(STANDARD_NL) });
    await expect(emergency(page)).toContainText('Geen spoed, wel de politie nodig?');
});
