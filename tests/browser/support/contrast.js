function luminance(color) {
    const [red, green, blue] = color.match(/[\d.]+/g).slice(0, 3).map((channel) => {
        const value = Number(channel) / 255;

        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * red + 0.7152 * green + 0.0722 * blue;
}

/** The contrast between two colours as getComputedStyle() gives them, by the WCAG formula. */
export function contrast(one, other) {
    const [first, second] = [luminance(one), luminance(other)];

    return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
}
