/** The first letters of the first and the last word of a name: "Mary V." is MV. */
export function initials(name) {
    const words = (name || '').trim().split(/\s+/);
    const letters = words.length > 1 ? [words[0], words[words.length - 1]] : words;

    return letters.map((word) => word.charAt(0).toUpperCase()).join('');
}
