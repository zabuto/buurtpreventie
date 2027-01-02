import { defineConfig } from '@playwright/test';
import { HTTPS_PORT, ORIGIN } from './support/address.js';

const ENGINES = ['chromium', 'webkit', 'firefox'];

// The width of the oldest supported iPhone and of WCAG reflow, the common Android width, and the width of the design.
const SCREENS = [
    { width: 320, height: 568 },
    { width: 360, height: 740 },
    { width: 390, height: 844 },
];

// The oldest supported iPhone on its side, where a screen has the least height (WCAG 1.3.4). Colours do not depend on the
// way a phone is held, so light alone will do.
const SIDEWAYS = { width: 568, height: 320 };

/**
 * The browser of an engine. In CI, WebKit runs in a container and reaches the app through the connection of the tests,
 * because localhost is the container itself there.
 */
function browser(browserName) {
    const wsEndpoint = browserName === 'webkit' && process.env.WEBKIT_SERVER;

    return wsEndpoint ? { browserName, connectOptions: { wsEndpoint, exposeNetwork: `localhost:${HTTPS_PORT}` } } : { browserName };
}

/** Behaviour runs once per engine; how a screen looks runs on every size. */
const behaviour = ENGINES.map((browserName) => ({
    name: `${browserName} behaviour`,
    testMatch: 'behaviour/*.spec.js',
    // The app tells a phone from a zoomed window of a computer by its touch screen.
    use: { ...browser(browserName), viewport: SCREENS[2], hasTouch: true },
}));

const looks = [
    ...SCREENS.flatMap((viewport) => ['light', 'dark'].map((colorScheme) => ({ viewport, colorScheme }))),
    { viewport: SIDEWAYS, colorScheme: 'light' },
];

const appearance = ENGINES.flatMap((browserName) =>
    looks.map((look) => ({
        name: `${browserName} ${look.viewport.width} ${look.colorScheme}`,
        testMatch: 'appearance/*.spec.js',
        use: { ...browser(browserName), ...look },
    })),
);

// A runner in CI can stall for several seconds, which says nothing about the app. A test that passes takes no longer.
const LIMITS = process.env.CI ? { test: 60_000, result: 15_000 } : { test: 30_000, result: 5_000 };

export default defineConfig({
    testDir: 'specs',
    timeout: LIMITS.test,
    expect: { timeout: LIMITS.result },
    outputDir: 'test-results',
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
    // A second try would hide a fault that shows only now and then.
    retries: 0,
    workers: process.env.CI ? 4 : undefined,
    reporter: 'list',
    use: {
        baseURL: ORIGIN,
        ignoreHTTPSErrors: true,
        locale: 'nl-NL',
        timezoneId: 'Europe/Amsterdam',
        trace: 'retain-on-failure',
    },
    projects: [...behaviour, ...appearance],
    webServer: {
        command: 'node serve.js',
        url: `${ORIGIN}/api/v1/health`,
        ignoreHTTPSErrors: true,
        reuseExistingServer: false,
        timeout: 120_000,
        stderr: 'pipe',
        gracefulShutdown: { signal: 'SIGTERM', timeout: 5_000 },
    },
});
