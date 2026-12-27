import { listOf, t } from './i18n.js';

/** What an integration may do, in the order the app tells it. */
const SCOPES = { read: 'scope.read', write: 'scope.write', admin: 'scope.admin' };

/** "Alleen lezen", or "Lezen en wijzigen" */
export function describeScopes(scopes) {
    const words = Object.keys(SCOPES).filter((scope) => scopes.includes(scope)).map((scope) => t(SCOPES[scope]));
    const text = words.length === 1 ? t('scope.only', { scope: words[0] }) : listOf(words);

    return text.charAt(0).toUpperCase() + text.slice(1);
}
