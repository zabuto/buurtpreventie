import { defineConfig } from '@playwright/test';
import { ORIGIN } from './support/address.js';

const ENGINES = ['chromium', 'webkit', 'firefox'];

// The width of the oldest supported iPhone and of WCAG reflow, the common Android width, and the width of the design.
const SCREENS = [
    { width: 320, height: 568 },
    { width: 360, height: 740 },
    { width: 390, height: 844 },
];

/** Behaviour runs once per engine; how a screen looks runs on every size, light and dark. */
const behaviour = ENGINES.map((browserName) => ({
    name: `${browserName} behaviour`,
    testMatch: 'behaviour/*.spec.js',
    use: { browserName, viewport: SCREENS[2] },
}));

const appearance = ENGINES.flatMap((browserName) =>
    SCREENS.flatMap((viewport) =>
        ['light', 'dark'].map((colorScheme) => ({
            name: `${browserName} ${viewport.width} ${colorScheme}`,
            testMatch: 'appearance/*.spec.js',
            use: { browserName, viewport, colorScheme },
        })),
    ),
);

export default defineConfig({
    testDir: 'specs',
    outputDir: 'test-results',
    fullyParallel: true,
    forbidOnly: Boolean(process.env.CI),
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
