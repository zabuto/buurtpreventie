const COLOR = /^#[0-9a-f]{6}$/i;

/** The same colour at 60% brightness, for small text on a tint of it. */
function darker(color) {
    const channels = [1, 3, 5].map((start) => Math.round(parseInt(color.slice(start, start + 2), 16) * 0.6));

    return `#${channels.map((channel) => channel.toString(16).padStart(2, '0')).join('')}`;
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
    if (COLOR.test(config.primaryColor)) {
        document.documentElement.style.setProperty('--primary-strong-in-light', darker(config.primaryColor));
    }

    const favicon = config.icons.find((icon) => icon.size === 32);
    if (favicon) {
        const link = document.createElement('link');
        link.rel = 'icon';
        link.href = favicon.url;
        document.querySelector('link[rel="icon"]').replaceWith(link);
    }
}
