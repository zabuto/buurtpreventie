const COLOR = /^#[0-9a-f]{6}$/i;

/** The top bar in each mode and the strength of the tint on it, as in app.css. */
const SURFACE = { light: '#ffffff', dark: '#1c2026' };
const TINT = { light: 0.1, dark: 0.2 };

/** What WCAG asks of text. */
const READABLE = 4.5;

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

/** Whether text in the accent can be read on the tint of the primary colour. */
function isReadable(mode, accent, primary) {
    const strength = TINT[mode];
    const below = channels(SURFACE[mode]);
    const tint = luminance(channels(primary).map((channel, index) => channel * strength + below[index] * (1 - strength)));
    const text = luminance(channels(accent));

    return (Math.max(text, tint) + 0.05) / (Math.min(text, tint) + 0.05) >= READABLE;
}

/** The API asks 3:1 of an accent, enough for a focus ring and too little for the initials in the top bar. */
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

    const favicon = config.icons.find((icon) => icon.size === 32);
    if (favicon) {
        const link = document.createElement('link');
        link.rel = 'icon';
        link.href = favicon.url;
        document.querySelector('link[rel="icon"]').replaceWith(link);
    }
}
