let texts = {};
let locale = 'nl';

/** Loads the texts of a language and names it on the page, where screen readers and hyphenation read it. */
export async function loadTexts(language) {
    locale = language === 'en' ? 'en' : 'nl';
    const response = await fetch(`i18n/${locale}.json`);
    if (!response.ok) {
        throw new Error(`The texts answered ${response.status}.`);
    }
    texts = await response.json();
    document.documentElement.lang = locale;
}

export function hasTexts() {
    return Object.keys(texts).length > 0;
}

export function language() {
    return locale;
}

/** The text of a key with its {parameters} filled in. A count picks the key ending in .one or .other. */
export function t(key, parameters = {}) {
    const text = texts[key] || texts[`${key}.${parameters.count === 1 ? 'one' : 'other'}`] || key;

    return text.replace(/\{(\w+)\}/g, (placeholder, name) => (name in parameters ? parameters[name] : placeholder));
}
