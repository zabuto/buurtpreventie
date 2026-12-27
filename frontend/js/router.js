const ACCOUNT = { href: '#/account', label: 'page.account' };
const DETAILS = { href: '#/account/details', label: 'page.details' };
const INTEGRATIONS = { href: '#/account/integrations', label: 'page.integrations' };

/**
 * The pages of the app. A page may have:
 * - `signedOut`: it is for a visitor; on any other page a visitor gets the login page.
 * - `tab`: the tab it belongs to; 'origin' keeps the tab the walker came from.
 * - `name`: the key of the page name.
 * - `titleInBar`: the top bar has that name as the heading, where other pages have the name of the association.
 * - `back`: a link to another page there, as the app on a home screen has no back button of a browser.
 * - `isModal`: that link is "Cancel", and there are no tabs.
 * - `confirmsFirst`: it is modal until the member is confirmed.
 * - `loginFrame`: it looks like the pages of the login, without tabs, to a member too.
 */
const ROUTES = [
    { pattern: '/', screen: 'start', tab: 'start' },
    { pattern: '/login', screen: 'login', signedOut: true },
    { pattern: '/login/code', screen: 'login-code', signedOut: true },
    { pattern: '/calendar', screen: 'under-construction', tab: 'calendar', name: 'page.calendar' },
    { pattern: '/my-rounds', screen: 'under-construction', tab: 'my-rounds', name: 'page.my_rounds' },
    { pattern: '/rounds/new', screen: 'under-construction', tab: 'origin', name: 'page.plan_round' },
    { pattern: '/rounds/:id', screen: 'under-construction', tab: 'origin', name: 'page.round' },
    { pattern: '/report/:id', screen: 'under-construction', tab: 'origin', name: 'page.report' },
    { pattern: '/account', screen: 'account', name: 'page.account', titleInBar: true },
    { pattern: '/account/details', screen: 'details', name: 'page.details', back: ACCOUNT },
    { pattern: '/account/details/password', screen: 'new-password', name: 'page.new_password', back: DETAILS, isModal: true },
    { pattern: '/account/details/download', screen: 'download', name: 'page.download', back: DETAILS },
    { pattern: '/account/notifications', screen: 'notifications', name: 'page.notifications', back: ACCOUNT },
    { pattern: '/account/display', screen: 'display', name: 'page.display', back: ACCOUNT },
    { pattern: '/account/language', screen: 'language', name: 'page.language', back: ACCOUNT },
    { pattern: '/account/integrations', screen: 'integrations', name: 'page.integrations', back: ACCOUNT },
    {
        pattern: '/account/integrations/new',
        screen: 'new-integration',
        name: 'page.new_integration',
        back: INTEGRATIONS,
        confirmsFirst: true,
    },
    {
        pattern: '/account/integrations/:id/revoke',
        screen: 'revoke-integration',
        name: 'page.revoke_integration',
        back: INTEGRATIONS,
        isModal: true,
    },
    { pattern: '/account/activity', screen: 'activity', name: 'page.activity', back: ACCOUNT },
    { pattern: '/account/install-app', screen: 'install-app', name: 'page.install_app', back: ACCOUNT },
    { pattern: '/help', screen: 'help', name: 'page.help', back: ACCOUNT },
    { pattern: '/handbook', screen: 'under-construction', name: 'page.handbook' },
    { pattern: '/welcome/:secret', screen: 'welcome', signedOut: true, loginFrame: true },
    { pattern: '/welcome', screen: 'set-password', loginFrame: true },
];

const UNKNOWN = { screen: 'page-not-found', tab: 'origin' };

function matches(pattern, path) {
    const expected = pattern.split('/');
    const actual = path.split('/');

    return expected.length === actual.length
        && expected.every((part, index) => (part.startsWith(':') ? actual[index] !== '' : part === actual[index]));
}

/** The part of the path that stands in the place of a ":name" in the pattern. */
function parameterOf(pattern, path) {
    const position = pattern.split('/').findIndex((part) => part.startsWith(':'));

    return position === -1 ? null : path.split('/')[position];
}

/** The route of a hash. A hash that is not a path of the app counts as Start, so no link leads out of the app. */
export function routeOf(hash) {
    const path = hash.startsWith('#/') ? hash.slice(1) : '/';

    const route = ROUTES.find(({ pattern }) => matches(pattern, path));

    return route ? { path, parameter: parameterOf(route.pattern, path), ...route } : { path, ...UNKNOWN };
}

// How many pages of this visit lie before the current one. It is kept with each page in the history of the browser, so
// it is also right after the back button.
let depth = history.state ? history.state.depth : 0;
let hash = location.hash;
history.replaceState({ depth }, '');

window.addEventListener('popstate', () => {
    if (history.state) {
        depth = history.state.depth;
    } else {
        // A new page; a link to the page itself takes the place of the current one.
        depth += location.hash === hash ? 0 : 1;
        history.replaceState({ depth }, '');
    }
    hash = location.hash;
});

/** Goes to a page in place of the current one, so the back button skips a page that has no more use. */
export function replacePage(path) {
    history.replaceState({ depth }, '', `#${path}`);
    hash = location.hash;
}

/** The previous page, or Start for a walker who opened the app on this page. */
export function goBack() {
    if (depth > 0) {
        history.back();
    } else {
        location.hash = '#/';
    }
}
