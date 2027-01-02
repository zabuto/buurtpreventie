const COLOR = /^#[0-9a-f]{6}$/i;

/** The top bar in each mode and the strength of the tint on it, as in app.css. */
const SURFACE = { light: '#ffffff', dark: '#1c2026' };
const TINT = { light: 0.1, dark: 0.2 };

/** The surfaces that lie closest to an accent, as in app.css: a faint block and the bar with a problem. */
const HARDEST_SURFACES = { light: ['#eef0f3', '#fdecea'], dark: ['#262b32', '#3a1614'] };

/** What WCAG asks of text, and of a focus ring. */
const READABLE = 4.5;
const VISIBLE = 3;

function channels(color) {
    return [1, 3, 5].map((start) => parseInt(color.slice(start, start + 2), 16));
}

/** The relative luminance of WCAG. */
function luminance(rgb) {
    const [red, green, blue] = rgb.map((channel) => {
        const value = channel / 255;

        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

function contrast(one, other) {
    return (Math.max(one, other) + 0.05) / (Math.min(one, other) + 0.05);
}

/** Whether text in the accent can be read on the tint of the primary colour. */
function isReadable(mode, accent, primary) {
    const strength = TINT[mode];
    const below = channels(SURFACE[mode]);
    const tint = luminance(channels(primary).map((channel, index) => channel * strength + below[index] * (1 - strength)));

    return contrast(luminance(channels(accent)), tint) >= READABLE;
}

/** The API asks 3:1 of an accent on the page and on a card, which is less than a focus ring needs on other surfaces. */
function applyRing(mode, accent) {
    const isVisibleOn = (surface) => contrast(luminance(channels(accent)), luminance(channels(surface))) >= VISIBLE;
    if (COLOR.test(accent) && !HARDEST_SURFACES[mode].every(isVisibleOn)) {
        document.documentElement.style.setProperty(`--ring-in-${mode}`, 'var(--text)');
    }
}

/** The API asks 3:1 of an accent, which is too little for the initials in the top bar. */
function applyInitials(mode, accent, primary) {
    if (COLOR.test(accent) && COLOR.test(primary) && !isReadable(mode, accent, primary)) {
        document.documentElement.style.setProperty(`--initials-in-${mode}`, 'var(--text)');
    }
}

/** Hands the colours of the association to app.css, which picks the light or the dark ones by itself. */
export function applyTheme(config) {
    const colors = {
        '--primary-in-light': config.primaryColor,
        '--primary-in-dark': config.primaryDarkColor,
        '--accent-in-light': config.accentColor,
        '--accent-in-dark': config.accentDarkColor,
    };
    for (const [name, color] of Object.entries(colors)) {
        if (COLOR.test(color)) {
            document.documentElement.style.setProperty(name, color);
        }
    }
    applyInitials('light', config.accentColor, config.primaryColor);
    applyInitials('dark', config.accentDarkColor, config.primaryDarkColor);
    applyRing('light', config.accentColor);
    applyRing('dark', config.accentDarkColor);

    const favicon = config.icons.find((icon) => icon.size === 32);
    if (favicon) {
        const link = document.createElement('link');
        link.rel = 'icon';
        link.href = favicon.url;
        document.querySelector('link[rel="icon"]').replaceWith(link);
    }
}
