/**
 * The paragraphs of a text of the association, which GET /config gives in parts with a language each; an empty line
 * starts a paragraph.
 */
export function paragraphsOf(parts) {
    return parts.flatMap(({ language, text }) => text.split(/\n\s*\n/).map((paragraph) => ({ language, text: paragraph })));
}
